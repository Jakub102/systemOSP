<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    public const DEFAULT_EXPIRING_SOON_DAYS = 30;

    protected $fillable = [
        'firehouse_id',
        'operational_number',
        'type',
        'name',
        'registration_number',
        'vin',
        'production_year',
        'water_capacity_liters',
        'crew_capacity',
        'status',
        'inspection_expires_at',
        'insurance_expires_at',
        'insurance_policy_number',
        'notes',
    ];

    protected $casts = [
        'production_year' => 'integer',
        'water_capacity_liters' => 'integer',
        'crew_capacity' => 'integer',
        'inspection_expires_at' => 'date',
        'insurance_expires_at' => 'date',
    ];

    public function firehouse(): BelongsTo
    {
        return $this->belongsTo(Firehouse::class);
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function typeLabel(): string
    {
        return VehicleType::tryFrom((string) $this->type)?->label() ?? (string) $this->type;
    }

    public function statusLabel(): string
    {
        return VehicleStatus::tryFrom((string) $this->status)?->label() ?? (string) $this->status;
    }

    public function inspectionDaysRemaining(): ?int
    {
        return $this->daysRemainingFor($this->inspection_expires_at);
    }

    public function insuranceDaysRemaining(): ?int
    {
        return $this->daysRemainingFor($this->insurance_expires_at);
    }

    public function inspectionStatus(int $soonDays = self::DEFAULT_EXPIRING_SOON_DAYS): string
    {
        return $this->validityStatusFor($this->inspection_expires_at, $soonDays);
    }

    public function insuranceStatus(int $soonDays = self::DEFAULT_EXPIRING_SOON_DAYS): string
    {
        return $this->validityStatusFor($this->insurance_expires_at, $soonDays);
    }

    public function hasDocumentAlerts(int $soonDays = self::DEFAULT_EXPIRING_SOON_DAYS): bool
    {
        $alertStatuses = ['expired', 'expiring_soon'];

        return in_array($this->inspectionStatus($soonDays), $alertStatuses, true)
            || in_array($this->insuranceStatus($soonDays), $alertStatuses, true);
    }

    /**
     * Pojazdy, którym kończy się przegląd LUB ubezpieczenie w ciągu N dni (opcjonalnie z przeterminowanymi).
     */
    public function scopeExpiringWithinDays(Builder $query, int $days = self::DEFAULT_EXPIRING_SOON_DAYS, bool $includeExpired = false): Builder
    {
        $today = today()->toDateString();
        $endDate = today()->addDays($days)->toDateString();

        return $query->where(function (Builder $q) use ($today, $endDate, $includeExpired) {
            foreach (['inspection_expires_at', 'insurance_expires_at'] as $column) {
                $q->orWhere(function (Builder $sub) use ($column, $today, $endDate, $includeExpired) {
                    $sub->whereNotNull($column)->whereDate($column, '<=', $endDate);
                    if (! $includeExpired) {
                        $sub->whereDate($column, '>=', $today);
                    }
                });
            }
        });
    }

    /**
     * Pojazdy z przeterminowanym przeglądem LUB ubezpieczeniem.
     */
    public function scopeWithExpiredDocuments(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query->where(function (Builder $q) use ($today) {
            $q->where(fn (Builder $sub) => $sub->whereNotNull('inspection_expires_at')->whereDate('inspection_expires_at', '<', $today))
                ->orWhere(fn (Builder $sub) => $sub->whereNotNull('insurance_expires_at')->whereDate('insurance_expires_at', '<', $today));
        });
    }

    private function daysRemainingFor(?CarbonInterface $date): ?int
    {
        if (! $date) {
            return null;
        }

        return (int) today()->diffInDays($date->copy()->startOfDay(), false);
    }

    private function validityStatusFor(?CarbonInterface $date, int $soonDays): string
    {
        $days = $this->daysRemainingFor($date);

        if ($days === null) {
            return 'unknown';
        }

        if ($days < 0) {
            return 'expired';
        }

        if ($days <= $soonDays) {
            return 'expiring_soon';
        }

        return 'valid';
    }
}
