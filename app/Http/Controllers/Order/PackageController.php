<?php

declare(strict_types=1);

namespace App\Http\Controllers\Order;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Inventory\ProductCategory;
use App\Models\Inventory\ProductLocation;
use App\Models\Inventory\Supplier;
use App\Models\Shipping\Package;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\WarehouseAccessService;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackageController extends Controller
{
    public function __construct(
        private readonly WarehouseAccessService $warehouseAccess,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $organizationId = (int) $user->organization_id;

        $baseQuery = Package::query()
            ->where('organization_id', $organizationId);

        $this->applyWarehouseScope($baseQuery, $user);

        // Summary KPIs across accessible packages (before table filters)
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'in_warehouse' => (clone $baseQuery)->where('status', Package::STATUS_IN_WAREHOUSE)->count(),
            'handed_to_courier' => (clone $baseQuery)->where('status', Package::STATUS_HANDED_TO_COURIER)->count(),
            'delivered' => (clone $baseQuery)->where('status', Package::STATUS_DELIVERED)->count(),
        ];

        // PT Pengirim breakdown for Admin monitoring
        $companySummary = (clone $baseQuery)
            ->select([
                'sender_company',
                DB::raw('COUNT(*) as total_packages'),
                DB::raw("SUM(CASE WHEN status = 'in_warehouse' THEN 1 ELSE 0 END) as in_warehouse"),
                DB::raw("SUM(CASE WHEN status = 'handed_to_courier' THEN 1 ELSE 0 END) as handed_to_courier"),
                DB::raw("SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered"),
                DB::raw('MAX(received_at) as last_received_at'),
            ])
            ->groupBy('sender_company')
            ->orderByDesc('total_packages')
            ->limit(25)
            ->get();

        $senderCompanies = (clone $baseQuery)
            ->select('sender_company')
            ->distinct()
            ->orderBy('sender_company')
            ->pluck('sender_company');

        $filteredQuery = (clone $baseQuery)->with([
            'warehouse:id,name,code',
            'location:id,name,code',
            'supplier:id,name,code',
            'receivedByUser:id,name',
            'handedOverByUser:id,name',
            'deliveredByUser:id,name',
            'events.user:id,name',
        ]);

        $this->applyFilters($filteredQuery, $request);

        $packages = $filteredQuery
            ->orderByRaw("CASE status WHEN 'in_warehouse' THEN 0 WHEN 'handed_to_courier' THEN 1 WHEN 'delivered' THEN 2 ELSE 3 END")
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $warehousesQuery = Warehouse::query()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name');

        $accessibleIds = $this->warehouseAccess->accessibleWarehouseIds($user);
        if ($accessibleIds !== null) {
            $warehousesQuery->whereIn('id', $accessibleIds);
        }

        $warehouses = $warehousesQuery->get(['id', 'name', 'code', 'is_default']);

        $suppliers = Supplier::query()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $locations = ProductLocation::forOrganization($organizationId)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $categories = ProductCategory::forOrganization($organizationId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $isAdmin = $user->isAdmin() || $user->hasPermission(Permission::EDIT_ORDERS);

        return Inertia::render('Packages/Index', [
            'packages' => $packages,
            'stats' => $stats,
            'companySummary' => $companySummary,
            'senderCompanies' => $senderCompanies,
            'warehouses' => $warehouses,
            'locations' => $locations,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'sender_company' => $request->string('sender_company')->toString(),
                'warehouse_id' => $request->string('warehouse_id')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
            'can' => [
                'create' => true,
                'handover' => true,
                'deliver' => true,
                'edit' => $isAdmin,
                'delete' => $isAdmin,
                'export' => $isAdmin || $user->hasPermission(Permission::EXPORT_DATA),
            ],
            'isAdmin' => $isAdmin,
        ]);
    }

    /**
     * Fast lookup by Kode Paket (used by Staff & Quick Check bar).
     */
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $code = trim($validated['code']);
        $user = $request->user();
        $organizationId = (int) $user->organization_id;

        $query = Package::query()
            ->where('organization_id', $organizationId)
            ->whereRaw('LOWER(package_code) = LOWER(?)', [$code])
            ->with([
                'warehouse:id,name,code',
                'supplier:id,name,code',
                'receivedByUser:id,name',
                'handedOverByUser:id,name',
                'deliveredByUser:id,name',
                'events.user:id,name',
            ]);

        $this->applyWarehouseScope($query, $user);

        $package = $query->first();

        if (! $package) {
            return response()->json([
                'found' => false,
                'message' => 'Kode paket tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'found' => true,
            'package' => $package,
            'is_in_warehouse' => $package->isInWarehouse(),
            'is_sent' => $package->isSent(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $organizationId = (int) $user->organization_id;

        $validated = $request->validate([
            'package_code' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('packages', 'package_code')->where('organization_id', $organizationId),
            ],
            'sender_company' => ['required', 'string', 'max:255'],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('organization_id', $organizationId),
            ],
            'warehouse_id' => [
                'nullable',
                'integer',
                Rule::exists('warehouses', 'id')->where('organization_id', $organizationId),
            ],
            'location_id' => [
                'nullable',
                'integer',
                Rule::exists('product_locations', 'id')->where('organization_id', $organizationId),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('product_categories', 'id')->where('organization_id', $organizationId),
            ],
            'item_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'destination' => ['required', 'string', 'max:255'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:50'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! empty($validated['warehouse_id']) && ! $this->warehouseAccess->canAccessWarehouseId($user, (int) $validated['warehouse_id'])) {
            abort(403);
        }

        $packageCode = ! empty(trim((string) ($validated['package_code'] ?? '')))
            ? strtoupper(trim((string) $validated['package_code']))
            : Package::generateCode($organizationId);

        $package = Package::create([
            'organization_id' => $organizationId,
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'location_id' => $validated['location_id'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'supplier_id' => $validated['supplier_id'] ?? null,
            'package_code' => $packageCode,
            'sender_company' => trim($validated['sender_company']),
            'item_name' => trim($validated['item_name']),
            'quantity' => (int) $validated['quantity'],
            'weight_kg' => $validated['weight_kg'] ?? null,
            'destination' => trim($validated['destination']),
            'recipient_name' => $validated['recipient_name'] ? trim($validated['recipient_name']) : null,
            'recipient_phone' => $validated['recipient_phone'] ? trim($validated['recipient_phone']) : null,
            'status' => Package::STATUS_IN_WAREHOUSE,
            'received_by' => $user->id,
            'received_at' => $validated['received_at'] ?? now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        $package->recordEvent(
            'received',
            "Paket diterima di gudang dari {$package->sender_company}",
            $user,
            $package->notes,
            ['warehouse_id' => $package->warehouse_id],
        );

        return redirect()->back()->with('success', "Paket {$package->package_code} berhasil dicatat masuk gudang.");
    }

    public function handover(Request $request, Package $package): RedirectResponse|JsonResponse
    {
        $this->assertAccess($request, $package);

        if ($package->status !== Package::STATUS_IN_WAREHOUSE) {
            $message = 'Paket ini sudah diserahkan ke kurir atau tidak berada di gudang.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $validated = $request->validate([
            'courier_name' => ['required', 'string', 'max:120'],
            'courier_service' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();

        $package->update([
            'status' => Package::STATUS_HANDED_TO_COURIER,
            'courier_name' => trim($validated['courier_name']),
            'courier_service' => ! empty($validated['courier_service']) ? trim($validated['courier_service']) : null,
            'tracking_number' => ! empty($validated['tracking_number']) ? trim($validated['tracking_number']) : null,
            'handed_over_by' => $user->id,
            'handed_over_at' => now(),
        ]);

        $serviceSuffix = $package->courier_service ? " ({$package->courier_service})" : '';
        $package->recordEvent(
            'handed_to_courier',
            "Diserahkan ke kurir {$package->courier_name}{$serviceSuffix}",
            $user,
            $validated['notes'] ?? null,
            [
                'courier_name' => $package->courier_name,
                'courier_service' => $package->courier_service,
                'tracking_number' => $package->tracking_number,
            ],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Paket {$package->package_code} diserahkan ke kurir.",
                'package' => $package->fresh(['warehouse', 'supplier', 'receivedByUser', 'handedOverByUser', 'deliveredByUser', 'events.user']),
            ]);
        }

        return redirect()->back()->with('success', "Paket {$package->package_code} berhasil diserahkan ke kurir {$package->courier_name}.");
    }

    public function deliver(Request $request, Package $package): RedirectResponse|JsonResponse
    {
        $this->assertAccess($request, $package);

        if (! in_array($package->status, [Package::STATUS_IN_WAREHOUSE, Package::STATUS_HANDED_TO_COURIER], true)) {
            $message = 'Status paket tidak dapat ditandai sampai tujuan.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();

        $package->update([
            'status' => Package::STATUS_DELIVERED,
            'delivered_by' => $user->id,
            'delivered_at' => now(),
        ]);

        $package->recordEvent(
            'delivered',
            "Paket telah sampai di tujuan ({$package->destination})",
            $user,
            $validated['notes'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Paket {$package->package_code} ditandai sampai tujuan.",
                'package' => $package->fresh(['warehouse', 'supplier', 'receivedByUser', 'handedOverByUser', 'deliveredByUser', 'events.user']),
            ]);
        }

        return redirect()->back()->with('success', "Paket {$package->package_code} ditandai sudah sampai tujuan.");
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $this->assertAccess($request, $package);
        $this->assertAdminOrEditor($request->user());

        $organizationId = (int) $request->user()->organization_id;

        $validated = $request->validate([
            'package_code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('packages', 'package_code')
                    ->where('organization_id', $organizationId)
                    ->ignore($package->id),
            ],
            'sender_company' => ['required', 'string', 'max:255'],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('organization_id', $organizationId),
            ],
            'warehouse_id' => [
                'nullable',
                'integer',
                Rule::exists('warehouses', 'id')->where('organization_id', $organizationId),
            ],
            'location_id' => [
                'nullable',
                'integer',
                Rule::exists('product_locations', 'id')->where('organization_id', $organizationId),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('product_categories', 'id')->where('organization_id', $organizationId),
            ],
            'item_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'destination' => ['required', 'string', 'max:255'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $package->update([
            'package_code' => strtoupper(trim($validated['package_code'])),
            'sender_company' => trim($validated['sender_company']),
            'supplier_id' => $validated['supplier_id'] ?? null,
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'item_name' => trim($validated['item_name']),
            'quantity' => (int) $validated['quantity'],
            'weight_kg' => $validated['weight_kg'] ?? null,
            'destination' => trim($validated['destination']),
            'recipient_name' => $validated['recipient_name'] ? trim($validated['recipient_name']) : null,
            'recipient_phone' => $validated['recipient_phone'] ? trim($validated['recipient_phone']) : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $package->recordEvent('updated', 'Data paket diperbarui', $request->user());

        return redirect()->back()->with('success', "Data paket {$package->package_code} diperbarui.");
    }

    public function destroy(Request $request, Package $package): RedirectResponse
    {
        $this->assertAccess($request, $package);
        $this->assertAdminOrEditor($request->user());

        $code = $package->package_code;
        $package->delete();

        return redirect()->back()->with('success', "Paket {$code} dihapus.");
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ! $user->hasPermission(Permission::EDIT_ORDERS) && ! $user->hasPermission(Permission::EXPORT_DATA)) {
            abort(403);
        }

        $query = Package::query()
            ->where('organization_id', (int) $user->organization_id)
            ->with(['warehouse:id,name', 'receivedByUser:id,name', 'handedOverByUser:id,name']);

        $this->applyWarehouseScope($query, $user);
        $this->applyFilters($query, $request);

        $rows = $query->orderByDesc('received_at')->orderByDesc('id')->get();

        $filename = 'laporan-paket-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Kode Paket',
                'PT Pengirim',
                'Nama Barang',
                'Jumlah',
                'Berat (kg)',
                'Gudang',
                'Tujuan',
                'Penerima',
                'Telepon Penerima',
                'Status',
                'Nama Kurir',
                'Ekspedisi',
                'No. Resi',
                'Diterima Oleh',
                'Tanggal Masuk',
                'Diserahkan Oleh',
                'Tanggal Serah Terima',
                'Tanggal Sampai',
            ]);

            foreach ($rows as $pkg) {
                fputcsv($out, [
                    $pkg->package_code,
                    $pkg->sender_company,
                    $pkg->item_name,
                    $pkg->quantity,
                    $pkg->weight_kg ?? '',
                    $pkg->warehouse?->name ?? '',
                    $pkg->destination,
                    $pkg->recipient_name ?? '',
                    $pkg->recipient_phone ?? '',
                    $pkg->status,
                    $pkg->courier_name ?? '',
                    $pkg->courier_service ?? '',
                    $pkg->tracking_number ?? '',
                    $pkg->receivedByUser?->name ?? '',
                    $pkg->received_at?->format('Y-m-d H:i') ?? '',
                    $pkg->handedOverByUser?->name ?? '',
                    $pkg->handed_over_at?->format('Y-m-d H:i') ?? '',
                    $pkg->delivered_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function label(Request $request, Package $package): HttpResponse
    {
        $this->assertAccess($request, $package);
        $package->load(['warehouse:id,name,code', 'receivedByUser:id,name']);

        $statusLabel = match ($package->status) {
            Package::STATUS_IN_WAREHOUSE => 'MASIH DI GUDANG',
            Package::STATUS_HANDED_TO_COURIER => 'DISERAHKAN KE KURIR',
            Package::STATUS_DELIVERED => 'SAMPAI TUJUAN',
            default => strtoupper($package->status),
        };

        $escape = fn (?string $v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Kode Paket - {$escape($package->package_code)}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 24px; color: #111827; }
        .slip { max-width: 480px; border: 2px solid #111827; border-radius: 8px; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #9ca3af; padding-bottom: 12px; margin-bottom: 14px; }
        .brand { font-weight: 700; font-size: 14px; letter-spacing: 0.04em; text-transform: uppercase; }
        .badge { font-size: 11px; font-weight: 700; padding: 4px 8px; border: 1px solid #111827; border-radius: 4px; }
        .code-box { background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 6px; padding: 14px; text-align: center; margin-bottom: 16px; }
        .code-label { font-size: 11px; text-transform: uppercase; color: #6b7280; letter-spacing: 0.08em; }
        .code-value { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 26px; font-weight: 800; letter-spacing: 0.06em; margin-top: 4px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; font-size: 13px; }
        .field-label { font-size: 11px; color: #6b7280; text-transform: uppercase; }
        .field-value { font-weight: 600; margin-top: 2px; }
        .full { grid-column: 1 / -1; }
        .actions { margin-top: 16px; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="slip">
        <div class="header">
            <span class="brand">StockFlow &middot; Slip Paket</span>
            <span class="badge">{$escape($statusLabel)}</span>
        </div>
        <div class="code-box">
            <div class="code-label">Kode Paket</div>
            <div class="code-value">{$escape($package->package_code)}</div>
        </div>
        <div class="grid">
            <div class="full">
                <div class="field-label">Asal PT / Pengirim</div>
                <div class="field-value">{$escape($package->sender_company)}</div>
            </div>
            <div>
                <div class="field-label">Barang</div>
                <div class="field-value">{$escape($package->item_name)} ({$package->quantity} pcs)</div>
            </div>
            <div>
                <div class="field-label">Gudang</div>
                <div class="field-value">{$escape($package->warehouse?->name ?? '-')}</div>
            </div>
            <div class="full">
                <div class="field-label">Tujuan Pengiriman</div>
                <div class="field-value">{$escape($package->destination)}</div>
            </div>
            <div>
                <div class="field-label">Penerima</div>
                <div class="field-value">{$escape($package->recipient_name ?? '-')}</div>
            </div>
            <div>
                <div class="field-label">Tanggal Masuk</div>
                <div class="field-value">{$escape($package->received_at?->format('d/m/Y H:i') ?? '-')}</div>
            </div>
        </div>
    </div>
    <div class="actions">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: 600; cursor: pointer;">Cetak Slip</button>
    </div>
</body>
</html>
HTML;

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        if ($search = trim($request->string('search')->toString())) {
            $query->where(function (Builder $q) use ($search): void {
                Search::apply($q, [
                    'package_code',
                    'sender_company',
                    'item_name',
                    'destination',
                    'recipient_name',
                    'courier_name',
                    'tracking_number',
                ], $search);
            });
        }

        if ($status = trim($request->string('status')->toString())) {
            if (in_array($status, Package::STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        if ($senderCompany = trim($request->string('sender_company')->toString())) {
            $query->where('sender_company', $senderCompany);
        }

        if ($warehouseId = $request->integer('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }

        if ($dateFrom = trim($request->string('date_from')->toString())) {
            $query->whereDate('received_at', '>=', $dateFrom);
        }

        if ($dateTo = trim($request->string('date_to')->toString())) {
            $query->whereDate('received_at', '<=', $dateTo);
        }
    }

    private function applyWarehouseScope(Builder $query, User $user): void
    {
        $accessibleIds = $this->warehouseAccess->accessibleWarehouseIds($user);
        if ($accessibleIds === null) {
            return;
        }

        $query->where(function (Builder $q) use ($accessibleIds): void {
            $q->whereIn('warehouse_id', $accessibleIds)
                ->orWhereNull('warehouse_id');
        });
    }

    private function assertAccess(Request $request, Package $package): void
    {
        $user = $request->user();
        if ((int) $package->organization_id !== (int) $user->organization_id) {
            abort(403);
        }

        if ($package->warehouse_id !== null && ! $this->warehouseAccess->canAccessWarehouseId($user, (int) $package->warehouse_id)) {
            abort(403);
        }
    }

    private function assertAdminOrEditor(User $user): void
    {
        if (! $user->isAdmin() && ! $user->hasPermission(Permission::EDIT_ORDERS)) {
            abort(403);
        }
    }
}
