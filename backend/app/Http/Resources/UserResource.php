<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => "{$this->first_name} {$this->last_name}",
            'phone_number' => $this->phone_number,
            'address' => new AddressResource($this->resource),
            'readiness_status' => $this->readiness_status,
            'firehouse' => $this->whenLoaded('firehouse', fn () => $this->firehouse ? [
                'id' => $this->firehouse->id,
                'name' => $this->firehouse->name,
                'latitude' => $this->firehouse->latitude,
                'longitude' => $this->firehouse->longitude,
            ] : null),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('display_name')->values(), []),
            'role_names' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values(), []),
        ];
    }
}
