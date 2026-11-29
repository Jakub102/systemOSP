<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Admin;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->user?->firehouse_id;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'inventory_number', 'serial_number', 'unit', 'location', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    public function rules(): array
    {
        $firehouseId = $this->user()?->user?->firehouse_id;

        $expiresRules = ['nullable', 'date'];
        if ($this->filled('last_inspection_at')) {
            $expiresRules[] = 'after_or_equal:last_inspection_at';
        }

        return [
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->where('firehouse_id', $firehouseId),
            ],
            'category' => ['required', 'string', Rule::in(EquipmentCategory::values())],
            'name' => ['required', 'string', 'max:150'],
            'inventory_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('equipment', 'inventory_number')->where('firehouse_id', $firehouseId),
            ],
            'serial_number' => ['nullable', 'string', 'max:80'],
            'quantity' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'min_quantity' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'unit' => ['sometimes', 'nullable', 'string', 'max:20'],
            'location' => ['nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'string', Rule::in(EquipmentStatus::values())],
            'last_inspection_at' => ['nullable', 'date'],
            'inspection_expires_at' => $expiresRules,
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.exists' => 'Wybrany pojazd nie istnieje lub nie należy do tej jednostki.',
            'inventory_number.unique' => 'Sprzęt o tym numerze inwentarzowym już istnieje w jednostce.',
            'inspection_expires_at.after_or_equal' => 'Data kolejnego przeglądu nie może być wcześniejsza niż data ostatniego przeglądu.',
        ];
    }
}
