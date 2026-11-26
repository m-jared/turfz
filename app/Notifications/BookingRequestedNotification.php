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
 * FR-08 / IR-02: booking confirmation email to the player ("booker") or the
 * turf owner ("owner"). Sent through the queue; a failed message is retried
 * three times at increasing intervals and then written to failed_jobs,
 * without affecting the booking itself.
 */
class BookingRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Arena $arena, public Booking $booking, public string $senderType)
    {
        $this->afterCommit();
    }

    /** @return array<int, int> seconds to wait before each retry */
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

        if ($this->senderType === 'booker') {
            $heading = 'Booking Confirmed';
            $textMessage = "Your booking at {$this->arena->name} is confirmed. Your booking reference is {$booking->reference}.";
            $userName = $userPhone = $userEmail = null;
            $buttonText = 'View My Bookings';
            $buttonUrl = route('viewUserBookings');
        } else {
            $heading = 'New Booking Received';
            $textMessage = "A player has booked {$this->arena->name}. Reference: {$booking->reference}.";
            $userName = $booking->user->name ?? 'N/A';
            $userPhone = $booking->user->phone ?? 'N/A';
            $userEmail = $booking->user->email ?? 'N/A';
            $buttonText = 'View Bookings';
            $buttonUrl = route('showAdminBookings');
        }

        return (new MailMessage())
            ->subject($heading.' – '.$this->arena->name)
            ->view('emails.booking-request', [
                'logoUrl' => asset('images/fav.png'),
                'heading' => $heading,
                'textMessage' => $textMessage,
                'arena' => $this->arena->name,
                'date' => Carbon::parse($booking->date)->format('l, d M Y'),
                'time' => $booking->timeLabel(),
                'amount' => 'KES '.number_format((float) $booking->amount),
                'userName' => $userName,
                'userPhone' => $userPhone,
                'userEmail' => $userEmail,
                'buttonText' => $buttonText,
                'buttonUrl' => $buttonUrl,
            ]);
    }
}
