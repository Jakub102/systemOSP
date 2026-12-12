<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'category_label' => $this->categoryLabel(),
            'name' => $this->name,
            'inventory_number' => $this->inventory_number,
            'serial_number' => $this->serial_number,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'location' => $this->location,
            'vehicle' => $this->whenLoaded('vehicle', fn () => $this->vehicle ? [
                'id' => $this->vehicle->id,
                'operational_number' => $this->vehicle->operational_number,
                'type' => $this->vehicle->type,
                'name' => $this->vehicle->name,
            ] : null),
            'stock' => [
                'quantity' => $this->quantity,
                'min_quantity' => $this->min_quantity,
                'unit' => $this->unit,
                'is_low_stock' => $this->isLowStock(),
            ],
            'inspection' => [
                'last_at' => $this->last_inspection_at?->toDateString(),
                'expires_at' => $this->inspection_expires_at?->toDateString(),
                'status' => $this->inspectionStatus(),
                'days_remaining' => $this->inspectionDaysRemaining(),
            ],
            'has_alerts' => $this->hasAlerts(),
            'notes' => $this->notes,
        ];
    }
}
