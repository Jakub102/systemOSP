<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\AttendanceStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pivot = $this->users->first()?->pivot;

        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'main_category' => $this->main_category,
            'category_name' => $this->categoryLabel(),
            'sub_category' => $this->sub_category,
            'description' => $this->description,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'incident_time' => $this->incident_time?->toIso8601String(),
            'departed_at' => $this->departed_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'status' => $this->status,
            'my_attendance_status' => $pivot?->attendance_status ?? AttendanceStatus::PENDING->value,
            'confirmed_at' => $pivot?->confirmed_at?->toIso8601String(),
        ];
    }
}
