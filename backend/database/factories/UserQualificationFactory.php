<?php

namespace Database\Factories;

use App\Enums\QualificationType;
use App\Models\User;
use App\Models\UserQualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserQualification>
 */
class UserQualificationFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(QualificationType::cases());

        return [
            'user_id' => User::factory(),
            'type' => $type->value,
            'name' => $type === QualificationType::OTHER_COURSE
                ? 'Kurs podstawowy strażaków ratowników OSP'
                : $type->label(),
            'certificate_number' => fake()->bothify('OSP-####/2025'),
            'issued_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->addYear()->toDateString(),
            'notes' => null,
        ];
    }

    public function expired(int $daysAgo = 10): static
    {
        return $this->state(fn () => [
            'issued_at' => now()->subYears(2)->toDateString(),
            'expires_at' => now()->subDays($daysAgo)->toDateString(),
        ]);
    }

    public function expiringSoon(int $daysLeft = 14): static
    {
        return $this->state(fn () => [
            'issued_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->addDays($daysLeft)->toDateString(),
        ]);
    }

    public function permanent(): static
    {
        return $this->state(fn () => [
            'expires_at' => null,
        ]);
    }
}
