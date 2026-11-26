<?php

namespace App\Listeners;

use App\Events\BookingConfirmed;
use App\Notifications\BookingRequestedNotification;

/**
 * FR-08: confirmation email to the Player and the Turf Owner.
 * The notifications themselves are queued (IR-02).
 */
class SendBookingConfirmation
{
    public function handle(BookingConfirmed $event): void
    {
        $booking = $event->booking->loadMissing('arena.user', 'user');

        $booking->user?->notify(new BookingRequestedNotification($booking->arena, $booking, 'booker'));
        $booking->arena->user?->notify(new BookingRequestedNotification($booking->arena, $booking, 'owner'));
    }
}
