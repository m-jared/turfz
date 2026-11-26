<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Arena>
 */
class ArenaFactory extends Factory
{
    public function definition(): array
    {
        $areas = config('turfz.areas');
        $area = fake()->randomElement(array_keys($areas));

        return [
            'user_id' => User::factory()->owner(),
            'name' => $area.' '.fake()->randomElement(['Arena', 'Turf', 'Sports Park', 'Football Hub']).' '.fake()->unique()->numberBetween(1, 9999),
            'phone' => '+2547'.fake()->numerify('########'),
            'email' => fake()->safeEmail(),
            'description' => fake()->sentence(12),
            'location' => $area.', Nairobi',
            'latitude' => $areas[$area][0],
            'longitude' => $areas[$area][1],
            'capacity' => 14,
            'price_per_hour' => fake()->randomElement([2000, 2500, 3000, 3500, 4000, 5000]),
            'opens_at' => '06:00:00',
            'closes_at' => '23:00:00',
            'headlights' => 'yes',
            'is_active' => true,
        ];
    }

    public function at(string $area): static
    {
        $coords = config("turfz.areas.$area");

        return $this->state(fn () => ['location' => $area.', Nairobi', 'latitude' => $coords[0], 'longitude' => $coords[1]]);
    }
}
