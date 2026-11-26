<?php

namespace Database\Factories;

use App\Models\Arena;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\TimeSlot>
 */
class TimeSlotFactory extends Factory
{
    public function definition(): array
    {
        $hour = fake()->unique()->numberBetween(6, 22);

        return [
            'arena_id' => Arena::factory(),
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => sprintf('%02d:00:00', $hour),
            'end_time' => sprintf('%02d:00:00', $hour + 1),
            'price' => 3000,
            'status' => 'open',
        ];
    }

    public function at(string $date, int $hour): static
    {
        return $this->state(fn () => [
            'date' => $date,
            'start_time' => sprintf('%02d:00:00', $hour),
            'end_time' => sprintf('%02d:00:00', $hour + 1),
        ]);
    }
}
