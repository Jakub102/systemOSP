<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvitationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'role_id' => $this->role_id,
            'role_name' => $this->whenLoaded('role', fn () => $this->role?->display_name),
            'role' => $this->whenLoaded('role', fn () => $this->role?->display_name),
            'firehouse' => $this->whenLoaded('firehouse', fn () => $this->firehouse?->name),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
