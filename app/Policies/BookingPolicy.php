<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /** The player who made the booking, or the owner of the turf, may cancel it. */
    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id
            || ($user->isOwner() && $booking->arena->user_id === $user->id);
    }

    public function view(User $user, Booking $booking): bool
    {
        return $this->cancel($user, $booking);
    }
}
