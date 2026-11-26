<?php

namespace App\Notifications;

use App\Models\Arena;
use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * FR-08 / IR-02: cancellation notice to the player ("booker") or owner ("owner").
 */
class BookingCancelledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public Arena $arena,
        public Booking $booking,
        public string $role,
        public bool $cancelledByOwner = false,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing('user');
        $isOwner = $this->role === 'owner';

        $textMessage = match (true) {
            $isOwner && $this->cancelledByOwner => 'You cancelled a booking at your turf. The player has been notified and the slot is open again.',
            $isOwner => 'A player cancelled their booking at your turf. The slot is open again.',
            $this->cancelledByOwner => 'The turf owner has cancelled your booking. Sorry for the inconvenience. Please pick another slot.',
            default => 'You have successfully cancelled your booking.',
        };

        return (new MailMessage())
            ->subject($isOwner ? 'Booking Cancelled at '.$this->arena->name : 'Your Turfz Booking Was Cancelled')
            ->view('emails.booking-cancellation', [
                'logoUrl' => asset('images/fav.png'),
                'heading' => 'Booking Cancelled',
                'textMessage' => $textMessage,
                'arena' => $this->arena->name ?? 'N/A',
                'date' => Carbon::parse($booking->date)->format('l, d M Y'),
                'time' => $booking->timeLabel(),
                'reference' => $booking->reference,
                // Booker contact details go to the owner only.
                'userName' => $isOwner ? ($booking->user->name ?? null) : null,
                'userPhone' => $isOwner ? ($booking->user->phone ?? null) : null,
                'userEmail' => $isOwner ? ($booking->user->email ?? null) : null,
                'buttonUrl' => $isOwner ? route('showAdminBookings') : route('viewUserBookings'),
                'buttonText' => 'View Bookings',
            ]);
    }
}
