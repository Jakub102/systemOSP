<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Admin;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->user?->firehouse_id;
    }

    protected function prepareForValidation(): void
    {
        foreach (['operational_number', 'name', 'insurance_policy_number', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }

        foreach (['registration_number', 'vin'] as $upperField) {
            if (is_string($this->input($upperField))) {
                $trimmed = strtoupper(trim($this->input($upperField)));
                $this->merge([$upperField => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    public function rules(): array
    {
        $firehouseId = $this->user()?->user?->firehouse_id;

        return [
            'operational_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('vehicles', 'operational_number')->where('firehouse_id', $firehouseId),
            ],
            'type' => ['required', 'string', Rule::in(VehicleType::values())],
            'name' => ['required', 'string', 'max:120'],
            'registration_number' => ['required', 'string', 'max:20', 'unique:vehicles,registration_number'],
            'vin' => ['nullable', 'string', 'max:30'],
            'production_year' => ['nullable', 'integer', 'between:1950,'.(now()->year + 1)],
            'water_capacity_liters' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'crew_capacity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'status' => ['sometimes', 'string', Rule::in(VehicleStatus::values())],
            'inspection_expires_at' => ['nullable', 'date'],
            'insurance_expires_at' => ['nullable', 'date'],
            'insurance_policy_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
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
