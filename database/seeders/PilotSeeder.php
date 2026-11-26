<?php

namespace Database\Seeders;

/**
 * A modest, realistic data set for demonstrating the system:
 * 3 owners, 6 turfs (west, east and south Nairobi), 24 players,
 * 6 weeks of past bookings and 2 weeks of upcoming ones, reviews,
 * recommendations and demand forecasts.
 *
 *   php artisan db:seed --class=PilotSeeder
 *
 * It only adds data (existing users, turfs and bookings are left alone)
 * and running it twice does not duplicate bookings.
 * Logins: owner@turfz.test / player@turfz.test, password "password".
 */
class PilotSeeder extends DemoSeeder
{
    protected int $turfCount = 6;

    protected int $playerCount = 24;

    protected int $weeksBack = 6;

    protected int $weeksAhead = 2;
}
