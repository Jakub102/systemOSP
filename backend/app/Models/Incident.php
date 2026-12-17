<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IncidentCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Incident extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_id',
        'main_category',
        'sub_category',
        'description',
        'incident_time',
        'departed_at',
        'ended_at',
        'address',
        'latitude',
        'longitude',
        'status',
        'raw_payload',
        'fcm_message_id',
        'fcm_sent_count',
        'fcm_dispatched_at',
    ];

    protected $casts = [
        'incident_time' => 'datetime',
        'departed_at' => 'datetime',
        'ended_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'raw_payload' => 'array',
        'fcm_sent_count' => 'integer',
        'fcm_dispatched_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Incident $incident): void {
            if (empty($incident->external_id)) {
                $incident->external_id = static::generateNextExternalId($incident->main_category);
            }
        });
    }

    /**
     * Generuje kolejny unikalny external_id w formacie INC-ROK-KATEGORIA-NUMER (np. INC-2026-F-1).
     */
    public static function generateNextExternalId(string $mainCategory): string
    {
        $categoryCode = strtoupper(trim($mainCategory));
        $year = now()->format('Y');
        $prefix = "INC-{$year}-{$categoryCode}-";

        $existingIds = static::query()
            ->where('main_category', $categoryCode)
            ->whereYear('created_at', $year)
            ->where('external_id', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('external_id');

        $maxNumber = 0;
        foreach ($existingIds as $existingId) {
            if (is_string($existingId) && preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $existingId, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return $prefix.($maxNumber + 1);
    }

    public function categoryLabel(): string
    {
        return IncidentCategory::tryFrom((string) $this->main_category)?->label() ?? (string) $this->main_category;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(IncidentUser::class)
            ->withPivot([
                'attendance_status',
                'confirmed_latitude',
                'confirmed_longitude',
                'confirmed_at',
            ])
            ->withTimestamps();
    }
}
