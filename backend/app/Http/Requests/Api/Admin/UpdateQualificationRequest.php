<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Admin;

use App\Enums\QualificationType;
use App\Models\UserQualification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateQualificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->user?->firehouse_id;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'certificate_number', 'notes'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'required', 'string', Rule::in(QualificationType::values())],
            'name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'certificate_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'issued_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var UserQualification|null $qualification */
            $qualification = $this->route('qualification');

            $effectiveType = $this->input('type', $qualification?->type);
            $effectiveName = $this->has('name') ? $this->input('name') : $qualification?->name;

            if ($effectiveType === QualificationType::OTHER_COURSE->value && empty($effectiveName)) {
                $validator->errors()->add('name', 'Dla kursu innego typu należy podać jego nazwę.');
            }

            $issuedAt = $this->has('issued_at') ? $this->input('issued_at') : $qualification?->issued_at?->toDateString();
            $expiresAt = $this->has('expires_at') ? $this->input('expires_at') : $qualification?->expires_at?->toDateString();

            if ($issuedAt && $expiresAt && strtotime((string) $expiresAt) < strtotime((string) $issuedAt)) {
                $validator->errors()->add('expires_at', 'Data ważności nie może być wcześniejsza niż data wystawienia.');
            }
        });
    }
}
