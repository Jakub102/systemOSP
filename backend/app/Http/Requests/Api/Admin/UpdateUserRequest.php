<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Admin;

use App\Enums\ReadinessStatus;
use App\Http\Requests\Api\Concerns\ValidatesAddressFields;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    use ValidatesAddressFields;

    public function authorize(): bool
    {
        return (bool) $this->user()?->user?->firehouse_id;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => Str::lower(trim($this->input('email'))),
            ]);
        }

        $this->normalizeAddressInputs();
    }

    public function rules(): array
    {
        /** @var User|null $targetUser */
        $targetUser = $this->route('user');
        $actor = $this->user()?->user;
        $isAdmin = $actor?->hasRole('admin') ?? false;

        // Rola 'system' nigdy nie może być nadawana z panelu; 'admin' wyłącznie przez administratora.
        $forbiddenRoles = $isAdmin ? ['system'] : ['system', 'admin'];

        return [
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('accounts', 'email')->ignore($targetUser?->account_id),
            ],
            'first_name' => ['sometimes', 'required', 'string', 'max:30'],
            'last_name' => ['sometimes', 'required', 'string', 'max:30'],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:15'],
            ...$this->addressRules(),
            'readiness_status' => ['sometimes', 'required', 'string', Rule::in(ReadinessStatus::values())],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'role_ids' => ['sometimes', 'required', 'array', 'min:1'],
            'role_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('roles', 'id')->where(function ($query) use ($forbiddenRoles) {
                    $query->whereNotIn('name', $forbiddenRoles);
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => __('invitation.email_unique'),
            'role_ids.min' => 'Użytkownik musi posiadać co najmniej jedną rolę.',
            'role_ids.*.exists' => 'Wybrana rola jest nieprawidłowa lub nie posiadasz uprawnień do jej nadania.',
            ...$this->addressMessages(),
        ];
    }
}
