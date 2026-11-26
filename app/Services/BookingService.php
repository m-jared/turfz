<?php

namespace App\Services;

use App\Events\BookingCancelled;
use App\Events\BookingConfirmed;
use App\Exceptions\BookingNotCancellableException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Arena;
use App\Models\Booking;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * FR-07 / NFR-03: books one open slot, guaranteeing that no slot ever holds
 * more than one confirmed booking, even under concurrent requests.
 */
class BookingService
{
    public function createBooking(User $player, int $slotId): Booking
    {
        try {
            return DB::transaction(function () use ($player, $slotId) {
                // SELECT … FOR UPDATE: a second request for the same slot waits here.
                $slot = TimeSlot::whereKey($slotId)->lockForUpdate()->firstOrFail();

                if ($slot->status === TimeSlot::BLOCKED) {
                    throw new SlotUnavailableException($slot, 'blocked');
                }
                if ($slot->status !== TimeSlot::OPEN) {
                    throw new SlotUnavailableException($slot, 'taken');
                }
                if ($slot->startsAt()->isPast()) {
                    throw new SlotUnavailableException($slot, 'past');
                }

                $booking = Booking::create([
                    'reference' => $this->newReference(),
                    'arena_id' => $slot->arena_id,
                    'user_id' => $player->id,
                    'time_slot_id' => $slot->id,
                    'date' => $slot->getRawOriginal('date'),
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'amount' => $slot->price,
                    'status' => Booking::CONFIRMED,
                ]);

                $slot->update(['status' => TimeSlot::BOOKED]);

                BookingConfirmed::dispatch($booking); // queued, sent after commit

                return $booking;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Last line of defence: the unique key on bookings.time_slot_id.
            throw new SlotUnavailableException(TimeSlot::findOrFail($slotId), 'taken');
        }
    }

    /**
     * FR-09: cancel and release the slot. Players must cancel at least
     * N hours before kick-off; owners may cancel any upcoming booking.
     */
    public function cancelBooking(Booking $booking, User $by): Booking
    {
        $byOwner = $by->isOwner() && $booking->arena->user_id === $by->id;

        return DB::transaction(function () use ($booking, $by, $byOwner) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $booking->isActive()) {
                throw new BookingNotCancellableException('This booking is no longer active.');
            }
            if ($booking->startsAt()->isPast()) {
                throw new BookingNotCancellableException('This booking has already started.');
            }
            if (! $byOwner && ! $booking->canBeCancelled()) {
                $hours = config('turfz.cancellation_cutoff_hours');
                throw new BookingNotCancellableException(
                    "Bookings can only be cancelled up to {$hours} hours before kick-off. Please contact the turf directly."
                );
            }

            if ($booking->time_slot_id) {
                TimeSlot::whereKey($booking->time_slot_id)->lockForUpdate()->update(['status' => TimeSlot::OPEN]);
            }

            // Clearing time_slot_id frees the unique key so the slot can be booked again;
            // arena, date and time stay on the row for history.
            $booking->update([
                'status' => Booking::CANCELLED,
                'cancelled_at' => now(),
                'time_slot_id' => null,
            ]);

            BookingCancelled::dispatch($booking, $by);

            return $booking;
        });
    }

    /**
     * Nearest open alternatives to a slot that was lost: other times at the same
     * turf on that day first, then the same time at the closest other turfs.
     *
     * @return Collection<int, TimeSlot>
     */
    public function alternativesFor(TimeSlot $slot, int $limit = 5): Collection
    {
        $slot->loadMissing('arena');
        $date = $slot->getRawOriginal('date');

        $sameTurf = TimeSlot::with('arena')
            ->where('arena_id', $slot->arena_id)
            ->where('date', $date)
            ->open()->upcoming()
            ->get()
            ->sortBy(fn (TimeSlot $s) => abs(strtotime($s->start_time) - strtotime($slot->start_time)))
            ->take($limit);

        if ($sameTurf->count() >= $limit) {
            return $sameTurf->values();
        }

        $otherTurfs = TimeSlot::with('arena')
            ->where('arena_id', '!=', $slot->arena_id)
            ->whereHas('arena', fn ($q) => $q->active())
            ->where('date', $date)
            ->where('start_time', $slot->start_time)
            ->open()->upcoming()
            ->get()
            ->sortBy(function (TimeSlot $s) use ($slot) {
                $a = $slot->arena;
                $b = $s->arena;

                return ($a->hasCoordinates() && $b->hasCoordinates())
                    ? Geo::haversine($a->latitude, $a->longitude, $b->latitude, $b->longitude)
                    : PHP_INT_MAX;
            });

        return $sameTurf->concat($otherTurfs)->take($limit)->values();
    }

    /** Marks confirmed bookings whose slot has ended as completed. */
    public function markCompleted(): int
    {
        $now = now();

        return Booking::where('status', Booking::CONFIRMED)
            ->where(function ($q) use ($now) {
                $q->where('date', '<', $now->toDateString())
                    ->orWhere(fn ($q) => $q->where('date', $now->toDateString())->where('end_time', '<=', $now->format('H:i:s')));
            })
            ->update(['status' => Booking::COMPLETED]);
    }

    public function hasCompletedBookingAt(User $player, Arena $arena): bool
    {
        return Booking::where('user_id', $player->id)
            ->where('arena_id', $arena->id)
            ->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])
            ->get()
            ->contains(fn (Booking $b) => $b->hasBeenPlayed());
    }

    private function newReference(): string
    {
        do {
            $reference = Str::upper(Str::random(10));
        } while (Booking::where('reference', $reference)->exists());

        return $reference;
    }
}
