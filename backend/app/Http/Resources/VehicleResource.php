<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'operational_number' => $this->operational_number,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'name' => $this->name,
            'registration_number' => $this->registration_number,
            'vin' => $this->vin,
            'production_year' => $this->production_year,
            'water_capacity_liters' => $this->water_capacity_liters,
            'crew_capacity' => $this->crew_capacity,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'inspection' => [
                'expires_at' => $this->inspection_expires_at?->toDateString(),
                'status' => $this->inspectionStatus(),
                'days_remaining' => $this->inspectionDaysRemaining(),
            ],
            'insurance' => [
                'expires_at' => $this->insurance_expires_at?->toDateString(),
                'policy_number' => $this->insurance_policy_number,
                'status' => $this->insuranceStatus(),
                'days_remaining' => $this->insuranceDaysRemaining(),
            ],
            'has_alerts' => $this->hasDocumentAlerts(),
            'notes' => $this->notes,
        ];
    }
}
