<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Incident;

use Illuminate\Foundation\Http\FormRequest;

class MarkDepartedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
