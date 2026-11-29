<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Admin;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->user?->firehouse_id;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'inventory_number', 'serial_number', 'unit', 'location', 'notes'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    public function rules(): array
    {
        /** @var Equipment|null $equipment */
        $equipment = $this->route('equipment');
        $firehouseId = $this->user()?->user?->firehouse_id;

        return [
            'vehicle_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->where('firehouse_id', $firehouseId),
            ],
            'category' => ['sometimes', 'required', 'string', Rule::in(EquipmentCategory::values())],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'inventory_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('equipment', 'inventory_number')
                    ->where('firehouse_id', $firehouseId)
                    ->ignore($equipment?->id),
            ],
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:80'],
            'quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000'],
            'min_quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000'],
            'unit' => ['sometimes', 'required', 'string', 'max:20'],
            'location' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'required', 'string', Rule::in(EquipmentStatus::values())],
            'last_inspection_at' => ['sometimes', 'nullable', 'date'],
            'inspection_expires_at' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Equipment|null $equipment */
            $equipment = $this->route('equipment');

            $lastAt = $this->has('last_inspection_at')
                ? $this->input('last_inspection_at')
                : $equipment?->last_inspection_at?->toDateString();

            $expiresAt = $this->has('inspection_expires_at')
                ? $this->input('inspection_expires_at')
                : $equipment?->inspection_expires_at?->toDateString();

            if ($lastAt && $expiresAt && strtotime((string) $expiresAt) < strtotime((string) $lastAt)) {
                $validator->errors()->add(
                    'inspection_expires_at',
                    'Data kolejnego przeglądu nie może być wcześniejsza niż data ostatniego przeglądu.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'vehicle_id.exists' => 'Wybrany pojazd nie istnieje lub nie należy do tej jednostki.',
            'inventory_number.unique' => 'Sprzęt o tym numerze inwentarzowym już istnieje w jednostce.',
        ];
    }
}
