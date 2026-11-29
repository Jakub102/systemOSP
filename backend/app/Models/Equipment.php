<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Equipment extends Model
{
    use HasFactory;

    public const DEFAULT_EXPIRING_SOON_DAYS = 30;

    protected $table = 'equipment';

    protected $fillable = [
        'firehouse_id',
        'vehicle_id',
        'category',
        'name',
        'inventory_number',
        'serial_number',
        'quantity',
        'min_quantity',
        'unit',
        'location',
        'status',
        'last_inspection_at',
        'inspection_expires_at',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'min_quantity' => 'integer',
        'last_inspection_at' => 'date',
        'inspection_expires_at' => 'date',
    ];

    public function firehouse(): BelongsTo
    {
        return $this->belongsTo(Firehouse::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function categoryLabel(): string
    {
        return EquipmentCategory::tryFrom((string) $this->category)?->label() ?? (string) $this->category;
    }

    public function statusLabel(): string
    {
        return EquipmentStatus::tryFrom((string) $this->status)?->label() ?? (string) $this->status;
    }

    public function inspectionDaysRemaining(): ?int
    {
        if (! $this->inspection_expires_at) {
            return null;
        }

        return (int) today()->diffInDays($this->inspection_expires_at->copy()->startOfDay(), false);
    }

    /**
     * Status przeglądu sprzętu: not_required | expired | expiring_soon | valid.
     */
    public function inspectionStatus(int $soonDays = self::DEFAULT_EXPIRING_SOON_DAYS): string
    {
        $days = $this->inspectionDaysRemaining();

        if ($days === null) {
            return 'not_required';
        }

        if ($days < 0) {
            return 'expired';
        }

        if ($days <= $soonDays) {
            return 'expiring_soon';
        }

        return 'valid';
    }

    public function isLowStock(): bool
    {
        return $this->quantity < $this->min_quantity;
    }

    public function hasAlerts(int $soonDays = self::DEFAULT_EXPIRING_SOON_DAYS): bool
    {
        return in_array($this->inspectionStatus($soonDays), ['expired', 'expiring_soon'], true)
            || $this->isLowStock()
            || $this->status === EquipmentStatus::DAMAGED->value;
    }

    public function scopeExpiringWithinDays(Builder $query, int $days = self::DEFAULT_EXPIRING_SOON_DAYS, bool $includeExpired = false): Builder
    {
        $endDate = today()->addDays($days)->toDateString();

        if ($includeExpired) {
            return $query
                ->whereNotNull('inspection_expires_at')
                ->whereDate('inspection_expires_at', '<=', $endDate);
        }

        return $query
            ->whereNotNull('inspection_expires_at')
            ->whereDate('inspection_expires_at', '>=', today()->toDateString())
            ->whereDate('inspection_expires_at', '<=', $endDate);
    }

    public function scopeWithExpiredInspection(Builder $query): Builder
    {
        return $query
            ->whereNotNull('inspection_expires_at')
            ->whereDate('inspection_expires_at', '<', today()->toDateString());
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<', 'min_quantity');
    }

    public function scopeOrderByUrgency(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN inspection_expires_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('inspection_expires_at')
            ->orderBy('name');
    }
}
