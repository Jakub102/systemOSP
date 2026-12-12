<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Admin;

use App\Enums\QualificationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQualificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->user?->firehouse_id;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'certificate_number', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    public function rules(): array
    {
        $expiresRules = ['nullable', 'date'];
        if ($this->filled('issued_at')) {
            $expiresRules[] = 'after_or_equal:issued_at';
        }

        return [
            'type' => ['required', 'string', Rule::in(QualificationType::values())],
            'name' => ['required_if:type,'.QualificationType::OTHER_COURSE->value, 'nullable', 'string', 'max:150'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => $expiresRules,
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required_if' => 'Dla kursu innego typu należy podać jego nazwę.',
            'expires_at.after_or_equal' => 'Data ważności nie może być wcześniejsza niż data wystawienia.',
        ];
    }
}
