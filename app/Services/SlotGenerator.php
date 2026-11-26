<?php

namespace App\Services;

use App\Models\Arena;
use App\Models\TimeSlot;
use Illuminate\Support\Carbon;

/**
 * FR-04: generates slots in bulk from a turf's opening hours, e.g. one-hour
 * slots from 06:00 to 23:00 for the next four weeks. Existing slots are left
 * untouched thanks to the composite unique key (arena_id, date, start_time).
 */
class SlotGenerator
{
    /**
     * @param  array<int>|null  $weekdays  Carbon dayOfWeek values (0 = Sunday) to include; null = every day.
     * @return int number of slots created
     */
    public function generate(
        Arena $arena,
        Carbon $from,
        Carbon $to,
        int $minutes,
        ?float $price = null,
        ?array $weekdays = null,
        ?string $opensAt = null,
        ?string $closesAt = null,
    ): int {
        $price ??= (float) $arena->price_per_hour * $minutes / 60;
        $opens = substr($opensAt ?? $arena->opens_at, 0, 5);
        $closes = substr($closesAt ?? $arena->closes_at, 0, 5);
        $closesMinutes = $closes === '00:00' ? 24 * 60 : $this->toMinutes($closes);

        $rows = [];
        $now = now();

        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            if ($weekdays !== null && ! in_array($day->dayOfWeek, $weekdays, true)) {
                continue;
            }

            for ($start = $this->toMinutes($opens); $start + $minutes <= $closesMinutes; $start += $minutes) {
                $startsAt = $day->copy()->addMinutes($start);
                if ($startsAt->lte($now)) {
                    continue;
                }

                $rows[] = [
                    'arena_id' => $arena->id,
                    'date' => $day->toDateString(),
                    'start_time' => $this->toTime($start),
                    'end_time' => $this->toTime(min($start + $minutes, 24 * 60 - 1)),
                    'price' => round($price, 2),
                    'status' => TimeSlot::OPEN,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $created = 0;
        foreach (array_chunk($rows, 500) as $chunk) {
            $created += TimeSlot::insertOrIgnore($chunk);
        }

        return $created;
    }

    public function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    public function toTime(int $minutes): string
    {
        if ($minutes >= 24 * 60) {
            return '23:59:00';
        }

        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }
}
