<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Concerns;

trait ValidatesAddressFields
{
    protected function normalizeAddressInputs(): void
    {
        // Wsparcie zarówno dla pól płaskich (postal_code, city, ...), jak i zagnieżdżonego obiektu address: { ... }
        $nested = $this->input('address');
        $merged = [];

        foreach (['postal_code', 'city', 'street', 'house_number', 'apartment_number'] as $field) {
            $hasFlat = $this->has($field);
            $hasNested = is_array($nested) && array_key_exists($field, $nested);

            if (! $hasFlat && ! $hasNested) {
                continue;
            }

            $raw = $hasFlat ? $this->input($field) : $nested[$field];

            if (is_string($raw)) {
                $trimmed = trim($raw);
                $merged[$field] = $trimmed === '' ? null : $trimmed;
            } else {
                $merged[$field] = $raw;
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    protected function addressRules(): array
    {
        return [
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^\d{2}-\d{3}$/'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'street' => ['sometimes', 'nullable', 'string', 'max:120'],
            'house_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'apartment_number' => ['sometimes', 'nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function addressMessages(): array
    {
        return [
            'postal_code.regex' => 'Kod pocztowy musi mieć format XX-XXX (np. 81-222).',
        ];
    }
}
