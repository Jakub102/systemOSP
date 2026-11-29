<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Admin;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->user?->firehouse_id;
    }

    protected function prepareForValidation(): void
    {
        foreach (['operational_number', 'name', 'insurance_policy_number', 'notes'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }

        foreach (['registration_number', 'vin'] as $upperField) {
            if ($this->has($upperField) && is_string($this->input($upperField))) {
                $trimmed = strtoupper(trim($this->input($upperField)));
                $this->merge([$upperField => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    public function rules(): array
    {
        /** @var Vehicle|null $vehicle */
        $vehicle = $this->route('vehicle');
        $firehouseId = $this->user()?->user?->firehouse_id;

        return [
            'operational_number' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('vehicles', 'operational_number')
                    ->where('firehouse_id', $firehouseId)
                    ->ignore($vehicle?->id),
            ],
            'type' => ['sometimes', 'required', 'string', Rule::in(VehicleType::values())],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'registration_number' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('vehicles', 'registration_number')->ignore($vehicle?->id),
            ],
            'vin' => ['sometimes', 'nullable', 'string', 'max:30'],
            'production_year' => ['sometimes', 'nullable', 'integer', 'between:1950,'.(now()->year + 1)],
            'water_capacity_liters' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:50000'],
            'crew_capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
            'status' => ['sometimes', 'required', 'string', Rule::in(VehicleStatus::values())],
            'inspection_expires_at' => ['sometimes', 'nullable', 'date'],
            'insurance_expires_at' => ['sometimes', 'nullable', 'date'],
            'insurance_policy_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'operational_number.unique' => 'Pojazd o tym numerze operacyjnym już istnieje w jednostce.',
            'registration_number.unique' => 'Pojazd o tym numerze rejestracyjnym już istnieje w bazie.',
        ];
    }
}
