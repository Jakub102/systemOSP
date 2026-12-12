<?php

namespace Database\Factories;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Firehouse;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'firehouse_id' => Firehouse::factory(),
            'operational_number' => '339[G]'.fake()->unique()->numberBetween(10, 99),
            'type' => fake()->randomElement([VehicleType::GBA->value, VehicleType::GCBA->value, VehicleType::GBART->value]),
            'name' => 'MAN TGM 13.290 (GBA 3/16)',
            'registration_number' => strtoupper(fake()->unique()->bothify('GA #####')),
            'vin' => strtoupper(fake()->bothify('WMA##############')),
            'production_year' => fake()->numberBetween(2015, 2025),
            'water_capacity_liters' => 3000,
            'crew_capacity' => 6,
            'status' => VehicleStatus::OPERATIONAL->value,
            'inspection_expires_at' => now()->addMonths(8)->toDateString(),
            'insurance_expires_at' => now()->addMonths(10)->toDateString(),
            'insurance_policy_number' => fake()->bothify('PZU/OSP/2026/###'),
            'notes' => null,
        ];
    }

    public function expiredInspection(int $daysAgo = 6): static
    {
        return $this->state(fn () => [
            'inspection_expires_at' => now()->subDays($daysAgo)->toDateString(),
        ]);
    }

    public function expiringSoonInspection(int $daysLeft = 11): static
    {
        return $this->state(fn () => [
            'inspection_expires_at' => now()->addDays($daysLeft)->toDateString(),
        ]);
    }

    public function expiringSoonInsurance(int $daysLeft = 19): static
    {
        return $this->state(fn () => [
            'insurance_expires_at' => now()->addDays($daysLeft)->toDateString(),
        ]);
    }
}
