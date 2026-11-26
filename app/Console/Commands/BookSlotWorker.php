<?php

namespace App\Console\Commands;

use App\Events\BookingConfirmed;
use App\Exceptions\SlotUnavailableException;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Event;

/** Helper process for turfz:concurrency-test. */
class BookSlotWorker extends Command
{
    protected $signature = 'turfz:book-slot {user} {slot} {startAt}';

    protected $description = 'Internal: book one slot at a given instant';

    protected $hidden = true;

    public function handle(BookingService $bookings): int
    {
        Event::fake([BookingConfirmed::class]); // no emails for test bookings
        $user = User::findOrFail($this->argument('user'));

        $wait = (float) $this->argument('startAt') - microtime(true);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }

        try {
            $booking = $bookings->createBooking($user, (int) $this->argument('slot'));
            $this->line('OK '.$booking->reference);
        } catch (SlotUnavailableException $e) {
            $this->line('CONFLICT');
        }

        return self::SUCCESS;
    }
}
