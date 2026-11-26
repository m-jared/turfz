<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled jobs (Section 5.2.3)
|--------------------------------------------------------------------------
| A single cron entry calls `php artisan schedule:run` every minute
| (locally: `php artisan schedule:work`). The scheduler then starts the
| nightly recommendation and forecasting jobs.
*/

Schedule::command('turfz:complete-bookings')->hourly();
Schedule::command('turfz:recommendations')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('turfz:forecast-demand')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('turfz:backup-database')->dailyAt('03:00')->environments(['production']);
