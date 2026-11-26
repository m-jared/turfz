<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class CompleteBookings extends Command
{
    protected $signature = 'turfz:complete-bookings';

    protected $description = 'Mark confirmed bookings whose slot has ended as completed';

    public function handle(BookingService $bookings): int
    {
        $this->info('Bookings marked completed: '.$bookings->markCompleted());

        return self::SUCCESS;
    }
}
