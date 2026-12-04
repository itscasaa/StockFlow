<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Auth\Organization;
use App\Models\Inventory\Supplier;
use App\Models\Shipping\Package;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::first();
        if (! $organization) {
            return;
        }

        $orgId = $organization->id;
        $admin = User::where('organization_id', $orgId)->orderBy('id')->first();
        $staff = User::where('organization_id', $orgId)->where('email', 'staff@stockflow.local')->first() ?? $admin;
        $warehouses = Warehouse::where('organization_id', $orgId)->orderByDesc('is_default')->get();
        $suppliers = Supplier::where('organization_id', $orgId)->get();

        $whMain = $warehouses->first();
        $whSecond = $warehouses->skip(1)->first() ?? $whMain;

        $samples = [
            [
                'package_code' => 'PKT-20261204-A101',
                'sender_company' => 'PT Sinar Logistik Nusantara',
                'item_name' => 'Monitor LED 24 Inch & Kabel DisplayPort',
                'quantity' => 5,
                'weight_kg' => 18.5,
                'destination' => 'Kantor Cabang Bandung - Jl. Asia Afrika No. 112',
                'recipient_name' => 'Andi Wijaya',
                'recipient_phone' => '0812-3456-7890',
                'status' => Package::STATUS_IN_WAREHOUSE,
                'warehouse_id' => $whMain?->id,
                'received_at' => now()->subHours(4),
                'notes' => 'Paket fragile, simpan di rak elektronik.',
            ],
            [
                'package_code' => 'PKT-20261204-B204',
                'sender_company' => 'PT Maju Jaya Elektronik',
                'item_name' => 'Router Enterprise Dual-Band & Switch 24 Port',
                'quantity' => 3,
                'weight_kg' => 7.2,
                'destination' => 'Gudang Hub Surabaya - Jl. Rungkut Industri No. 45',
                'recipient_name' => 'Rina Kusuma',
                'recipient_phone' => '0813-9876-5432',
                'status' => Package::STATUS_IN_WAREHOUSE,
                'warehouse_id' => $whMain?->id,
                'received_at' => now()->subHours(2),
                'notes' => 'Siap diserahkan ke kurir sore ini.',
            ],
            [
                'package_code' => 'PKT-20261203-C309',
                'sender_company' => 'PT Prima Karya Mandiri',
                'item_name' => 'Kertas A4 80gr (10 Rim) & Tinta Printer',
                'quantity' => 12,
                'weight_kg' => 26.0,
                'destination' => 'Divisi Operasional Jakarta Pusat',
                'recipient_name' => 'Dewi Lestari',
                'recipient_phone' => '0856-1122-3344',
                'status' => Package::STATUS_HANDED_TO_COURIER,
                'warehouse_id' => $whMain?->id,
                'courier_name' => 'Budi Hermawan',
                'courier_service' => 'JNE Trucking',
                'tracking_number' => 'JNE-TRK-9928172',
                'received_at' => now()->subDays(1)->subHours(3),
                'handed_over_at' => now()->subHours(6),
                'notes' => 'Sudah dibawa kurir JNE Trucking.',
            ],
            [
                'package_code' => 'PKT-20261202-D412',
                'sender_company' => 'PT Sinar Logistik Nusantara',
                'item_name' => 'Kursi Kerja Ergonomis Mesh Hitam',
                'quantity' => 4,
                'weight_kg' => 44.0,
                'destination' => 'PT Mitra Sejahtera - Kawasan Industri Cikarang',
                'recipient_name' => 'Hendra Gunawan',
                'recipient_phone' => '0811-2233-4455',
                'status' => Package::STATUS_DELIVERED,
                'warehouse_id' => $whSecond?->id,
                'courier_name' => 'Agus Setiawan',
                'courier_service' => 'Kurir Internal',
                'tracking_number' => 'INT-20261202-04',
                'received_at' => now()->subDays(2)->subHours(5),
                'handed_over_at' => now()->subDays(2),
                'delivered_at' => now()->subDays(1),
                'notes' => 'Diterima langsung oleh bagian penerimaan PT Mitra Sejahtera.',
            ],
            [
                'package_code' => 'PKT-20261204-E515',
                'sender_company' => 'PT Karya Abadi Sentosa',
                'item_name' => 'Kardus Packing & Bubble Wrap Roll',
                'quantity' => 20,
                'weight_kg' => 14.0,
                'destination' => 'Gudang Distribusi Bekasi',
                'recipient_name' => 'Siti Rahma',
                'recipient_phone' => '0819-8877-6655',
                'status' => Package::STATUS_IN_WAREHOUSE,
                'warehouse_id' => $whMain?->id,
                'received_at' => now()->subMinutes(45),
                'notes' => 'Baru tiba dari PT Karya Abadi Sentosa.',
            ],
        ];

        foreach ($samples as $sample) {
            $supplier = $suppliers->first(fn ($s) => strcasecmp($s->name, $sample['sender_company']) === 0);

            $package = Package::updateOrCreate(
                [
                    'organization_id' => $orgId,
                    'package_code' => $sample['package_code'],
                ],
                [
                    'warehouse_id' => $sample['warehouse_id'],
                    'supplier_id' => $supplier?->id,
                    'sender_company' => $sample['sender_company'],
                    'item_name' => $sample['item_name'],
                    'quantity' => $sample['quantity'],
                    'weight_kg' => $sample['weight_kg'],
                    'destination' => $sample['destination'],
                    'recipient_name' => $sample['recipient_name'],
                    'recipient_phone' => $sample['recipient_phone'],
                    'status' => $sample['status'],
                    'courier_name' => $sample['courier_name'] ?? null,
                    'courier_service' => $sample['courier_service'] ?? null,
                    'tracking_number' => $sample['tracking_number'] ?? null,
                    'received_by' => $admin?->id,
                    'received_at' => $sample['received_at'],
                    'handed_over_by' => isset($sample['handed_over_at']) ? $staff?->id : null,
                    'handed_over_at' => $sample['handed_over_at'] ?? null,
                    'delivered_by' => isset($sample['delivered_at']) ? $staff?->id : null,
                    'delivered_at' => $sample['delivered_at'] ?? null,
                    'notes' => $sample['notes'],
                ]
            );

            if ($package->events()->count() === 0) {
                $package->events()->create([
                    'organization_id' => $orgId,
                    'user_id' => $admin?->id,
                    'event_type' => 'received',
                    'title' => "Paket diterima di gudang dari {$package->sender_company}",
                    'notes' => $package->notes,
                    'created_at' => $sample['received_at'],
                ]);

                if (isset($sample['handed_over_at'])) {
                    $package->events()->create([
                        'organization_id' => $orgId,
                        'user_id' => $staff?->id,
                        'event_type' => 'handed_to_courier',
                        'title' => "Diserahkan ke kurir {$package->courier_name} ({$package->courier_service})",
                        'created_at' => $sample['handed_over_at'],
                    ]);
                }

                if (isset($sample['delivered_at'])) {
                    $package->events()->create([
                        'organization_id' => $orgId,
                        'user_id' => $staff?->id,
                        'event_type' => 'delivered',
                        'title' => "Paket telah sampai di tujuan ({$package->destination})",
                        'created_at' => $sample['delivered_at'],
                    ]);
                }
            }
        }
    }
}
