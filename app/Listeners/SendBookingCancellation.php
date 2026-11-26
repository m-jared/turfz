<?php

namespace App\Listeners;

use App\Events\BookingCancelled;
use App\Notifications\BookingCancelledNotification;

/**
 * FR-08: cancellation email to the Player and the Turf Owner.
 */
class SendBookingCancellation
{
    public function handle(BookingCancelled $event): void
    {
        $booking = $event->booking->loadMissing('arena.user', 'user');
        $byOwner = $event->cancelledBy && $event->cancelledBy->id === $booking->arena->user_id;

        $booking->user?->notify(new BookingCancelledNotification($booking->arena, $booking, 'booker', $byOwner));
        $booking->arena->user?->notify(new BookingCancelledNotification($booking->arena, $booking, 'owner', $byOwner));
    }
}
