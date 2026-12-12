<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account_id' => $this->account_id,
            'email' => $this->whenLoaded('account', fn () => $this->account?->email),
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => "{$this->first_name} {$this->last_name}",
            'phone_number' => $this->phone_number,
            'address' => new AddressResource($this->resource),
            'is_active' => (bool) $this->is_active,
            'readiness_status' => $this->readiness_status,
            'last_login' => $this->last_login?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'firehouse' => $this->whenLoaded('firehouse', fn () => $this->firehouse ? [
                'id' => $this->firehouse->id,
                'name' => $this->firehouse->name,
            ] : null),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'display_name' => $role->display_name,
            ])->values(), []),
            'role_names' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values(), []),
            'qualifications' => QualificationResource::collection($this->whenLoaded('qualifications')),
            'qualifications_summary' => $this->whenLoaded('qualifications', fn () => [
                'total' => $this->qualifications->count(),
                'expired_count' => $this->qualifications->filter(fn ($q) => $q->validityStatus() === 'expired')->count(),
                'expiring_soon_count' => $this->qualifications->filter(fn ($q) => $q->validityStatus() === 'expiring_soon')->count(),
            ]),
        ];
    }
}
