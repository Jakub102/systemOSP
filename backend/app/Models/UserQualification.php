<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QualificationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserQualification extends Model
{
    use HasFactory;

    public const DEFAULT_EXPIRING_SOON_DAYS = 30;

    protected $fillable = [
        'user_id',
        'type',
        'name',
        'certificate_number',
        'issued_at',
        'expires_at',
        'notes',
    ];

    protected $casts = [
        'issued_at' => 'date',
        'expires_at' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return QualificationType::tryFrom((string) $this->type)?->label() ?? (string) $this->type;
    }

    /**
     * Liczba dni do wygaśnięcia (ujemna = przeterminowane, null = uprawnienie bezterminowe).
     */
    public function daysRemaining(): ?int
    {
        if (! $this->expires_at) {
            return null;
        }

        return (int) today()->diffInDays($this->expires_at->copy()->startOfDay(), false);
    }

    /**
     * Wylicza aktualny status ważności: permanent | expired | expiring_soon | valid.
     */
    public function validityStatus(int $soonDays = self::DEFAULT_EXPIRING_SOON_DAYS): string
    {
        $days = $this->daysRemaining();

        if ($days === null) {
            return 'permanent';
        }

        if ($days < 0) {
            return 'expired';
        }

        if ($days <= $soonDays) {
            return 'expiring_soon';
        }

        return 'valid';
    }

    /**
     * Uprawnienia wygasające w ciągu N dni (opcjonalnie z już przeterminowanymi).
     */
    public function scopeExpiringWithinDays(Builder $query, int $days = self::DEFAULT_EXPIRING_SOON_DAYS, bool $includeExpired = false): Builder
    {
        $endDate = today()->addDays($days)->toDateString();

        if ($includeExpired) {
            return $query
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<=', $endDate);
        }

        return $query
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', today()->toDateString())
            ->whereDate('expires_at', '<=', $endDate);
    }

    /**
     * Uprawnienia już przeterminowane.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', today()->toDateString());
    }

    /**
     * Sortowanie od najpilniejszych terminów (przeterminowane i wygasające na górze, bezterminowe na końcu).
     */
    public function scopeOrderByUrgency(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expires_at')
            ->orderBy('name');
    }
}
