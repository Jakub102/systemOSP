<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\Firehouse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'firehouse_id' => Firehouse::factory(),
            'author_user_id' => User::factory(),
            'title' => fake()->sentence(5),
            'content' => fake()->paragraph(2),
            'is_pinned' => false,
        ];
    }

    public function pinned(): static
    {
        return $this->state(fn () => ['is_pinned' => true]);
    }
}
