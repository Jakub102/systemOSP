<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReadinessStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'account_id',
        'invitation_id',
        'firehouse_id',
        'first_name',
        'last_name',
        'phone_number',
        'postal_code',
        'city',
        'street',
        'house_number',
        'apartment_number',
        'is_active',
        'readiness_status',
        'last_login',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_login' => 'datetime',
    ];

    /**
     * Aktywni strażacy gotowi do wyjazdu (bez konta technicznego 'system').
     * Jedno źródło prawdy używane przy tworzeniu alarmu i wysyłce FCM.
     */
    public function scopeReadyFirefighters(Builder $query, ?int $firehouseId = null): Builder
    {
        return $query
            ->when($firehouseId, fn (Builder $q) => $q->where('firehouse_id', $firehouseId))
            ->where('is_active', true)
            ->where('readiness_status', ReadinessStatus::ACTIVE->value)
            ->whereDoesntHave('roles', fn (Builder $q) => $q->where('name', 'system'));
    }

    public function hasRole(string $roleName): bool
    {
        return $this->roles()->where('name', $roleName)->exists();
    }

    /**
     * @param  list<string>  $roleNames
     */
    public function hasAnyRole(array $roleNames): bool
    {
        return $this->roles()->whereIn('name', $roleNames)->exists();
    }

    /**
     * Natychmiast wylogowuje użytkownika ze wszystkich urządzeń (Sanctum + powiadomienia FCM).
     */
    public function revokeAllTokens(): void
    {
        $this->account?->tokens()->delete();
        $this->fcmTokens()->delete();
    }

    /**
     * Formatuje pełny adres zamieszkania w standardzie polskim, np. "ul. Morska 12/4, 81-222 Gdynia".
     */
    public function formattedAddress(): ?string
    {
        $number = $this->house_number;
        if ($number !== null && $number !== '' && $this->apartment_number !== null && $this->apartment_number !== '') {
            $number .= '/'.$this->apartment_number;
        }

        $streetLine = null;
        if ($this->street !== null && $this->street !== '') {
            $streetLine = trim('ul. '.$this->street.' '.($number ?? ''));
        } elseif ($number !== null && $number !== '') {
            $streetLine = trim(($this->city ?? '').' '.$number);
        }

        $cityLine = trim(($this->postal_code ?? '').' '.($this->city ?? ''));

        $parts = array_values(array_filter(
            [$streetLine, $cityLine],
            static fn (?string $part): bool => $part !== null && $part !== ''
        ));

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class)
            ->using(IncidentUser::class)
            ->withPivot([
                'attendance_status',
                'confirmed_latitude',
                'confirmed_longitude',
                'confirmed_at',
            ])
            ->withTimestamps();
    }

    public function firehouse(): BelongsTo
    {
        return $this->belongsTo(Firehouse::class);
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(FcmToken::class);
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(UserQualification::class)->orderByUrgency();
    }
}
