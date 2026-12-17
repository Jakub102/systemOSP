<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QualificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'name' => $this->name,
            'certificate_number' => $this->certificate_number,
            'issued_at' => $this->issued_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'status' => $this->validityStatus(),
            'days_remaining' => $this->daysRemaining(),
            'notes' => $this->notes,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'full_name' => "{$this->user->first_name} {$this->user->last_name}",
                'phone_number' => $this->user->phone_number,
                'is_active' => (bool) $this->user->is_active,
                'roles' => $this->user->relationLoaded('roles')
                    ? $this->user->roles->pluck('display_name')->values()
                    : [],
            ] : null),
        ];
    }
}
