<?php

namespace Database\Factories;

use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => Str::upper(Str::random(10)),
            'user_id' => User::factory()->player(),
            'status' => 'confirmed',
        ];
    }

    /** Book an existing slot (marks the slot as booked). */
    public function forSlot(TimeSlot $slot): static
    {
        $slot->update(['status' => TimeSlot::BOOKED]);

        return $this->state(fn () => [
            'arena_id' => $slot->arena_id,
            'time_slot_id' => $slot->id,
            'date' => $slot->date,
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'amount' => $slot->price,
        ]);
    }
}
