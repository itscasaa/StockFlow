<?php

declare(strict_types=1);

namespace App\Models\Shipping;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Inventory\ProductCategory;
use App\Models\Inventory\ProductLocation;
use App\Models\Inventory\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Inbound & outbound warehouse package tracked by package code (Kode Paket).
 *
 * @property int $id
 * @property int $organization_id
 * @property int|null $warehouse_id
 * @property int|null $supplier_id
 * @property string $package_code
 * @property string $sender_company
 * @property string $item_name
 * @property int $quantity
 * @property string|null $weight_kg
 * @property string $destination
 * @property string|null $recipient_name
 * @property string|null $recipient_phone
 * @property string $status
 * @property string|null $courier_name
 * @property string|null $courier_service
 * @property string|null $tracking_number
 * @property int|null $received_by
 * @property Carbon|null $received_at
 * @property int|null $handed_over_by
 * @property Carbon|null $handed_over_at
 * @property int|null $delivered_by
 * @property Carbon|null $delivered_at
 * @property string|null $notes
 */
class Package extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    public const STATUS_IN_WAREHOUSE = 'in_warehouse';
    public const STATUS_HANDED_TO_COURIER = 'handed_to_courier';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_IN_WAREHOUSE,
        self::STATUS_HANDED_TO_COURIER,
        self::STATUS_DELIVERED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'organization_id',
        'warehouse_id',
        'location_id',
        'category_id',
        'supplier_id',
        'package_code',
        'sender_company',
        'item_name',
        'quantity',
        'weight_kg',
        'destination',
        'recipient_name',
        'recipient_phone',
        'status',
        'courier_name',
        'courier_service',
        'tracking_number',
        'received_by',
        'received_at',
        'handed_over_by',
        'handed_over_at',
        'delivered_by',
        'delivered_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'weight_kg' => 'decimal:2',
            'received_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(ProductLocation::class, 'location_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function receivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function handedOverByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function deliveredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PackageEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function scopeInWarehouse(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_IN_WAREHOUSE);
    }

    public function isInWarehouse(): bool
    {
        return $this->status === self::STATUS_IN_WAREHOUSE;
    }

    public function isSent(): bool
    {
        return in_array($this->status, [self::STATUS_HANDED_TO_COURIER, self::STATUS_DELIVERED], true);
    }

    /**
     * Generate a unique human-readable package code for an organization.
     */
    public static function generateCode(int $organizationId): string
    {
        $prefix = 'PKT-' . now()->format('Ymd') . '-';

        for ($i = 0; $i < 10; $i++) {
            $candidate = $prefix . Str::upper(Str::random(4));
            $exists = static::withTrashed()
                ->where('organization_id', $organizationId)
                ->where('package_code', $candidate)
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }

        return $prefix . Str::upper(Str::random(6));
    }

    public function recordEvent(
        string $eventType,
        string $title,
        ?User $actor = null,
        ?string $notes = null,
        ?array $metadata = null,
    ): PackageEvent {
        return $this->events()->create([
            'organization_id' => $this->organization_id,
            'user_id' => $actor?->id,
            'event_type' => $eventType,
            'title' => $title,
            'notes' => $notes,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
