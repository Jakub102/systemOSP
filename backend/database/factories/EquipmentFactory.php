<?php

namespace Database\Factories;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\Firehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'firehouse_id' => Firehouse::factory(),
            'vehicle_id' => null,
            'category' => fake()->randomElement(EquipmentCategory::values()),
            'name' => 'Aparat ODO Dräger PSS 4000',
            'inventory_number' => fake()->unique()->bothify('INW-####'),
            'serial_number' => strtoupper(fake()->bothify('SN-########')),
            'quantity' => 2,
            'min_quantity' => 2,
            'unit' => 'szt.',
            'location' => 'Magazyn główny',
            'status' => EquipmentStatus::OPERATIONAL->value,
            'last_inspection_at' => now()->subMonths(6)->toDateString(),
            'inspection_expires_at' => now()->addMonths(6)->toDateString(),
            'notes' => null,
        ];
    }

    public function expiredInspection(int $daysAgo = 10): static
    {
        return $this->state(fn () => [
            'last_inspection_at' => now()->subYear()->subDays($daysAgo)->toDateString(),
            'inspection_expires_at' => now()->subDays($daysAgo)->toDateString(),
        ]);
    }

    public function expiringSoonInspection(int $daysLeft = 12): static
    {
        return $this->state(fn () => [
            'last_inspection_at' => now()->subYear()->addDays($daysLeft)->toDateString(),
            'inspection_expires_at' => now()->addDays($daysLeft)->toDateString(),
        ]);
    }

    public function lowStock(int $quantity = 1, int $minQuantity = 5): static
    {
        return $this->state(fn () => [
            'quantity' => $quantity,
            'min_quantity' => $minQuantity,
        ]);
    }
}
