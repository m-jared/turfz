# Changes made to match the project documentation

## How to upgrade your copy
1. Back up your database (phpMyAdmin → Export).
2. Replace the project folder with this one (your `.env` is included, with `FILESYSTEM_DISK` fixed and the chatbot settings added).
3. Run `php artisan migrate`, then `composer dev` (or `php artisan serve` + `php artisan queue:work` + `npm run dev`).
4. Optional demo data: `php artisan db:seed --class=DemoSeeder` (logins `owner@turfz.test` / `player@turfz.test`, password `password`).

Existing data is kept: `client` users become `player`, `admin` users become `owner`, and old `pending`/`approved` bookings become `confirmed`.

## Bugs fixed in the original code
- Registration always failed: the terms checkbox was inside an HTML comment, but the server still required it.
- "Has lights? → No" submitted `yes`.
- Sidebar "Logout" links sent GET requests to a POST-only route.
- Any user who added an arena was silently promoted to admin. Roles are now chosen at registration (FR-01).
- Booked periods query used `orWhere` without grouping, so it showed pending bookings from every arena.
- Admin pages for bookings, users, reports and settings showed hard-coded sample data. They now show real data.
- `FILESYSTEM_DISK=database` in `.env` (not a valid disk).

## Where the code differs from the document (update the report or keep as is)
| Document | Code | Suggested action |
| --- | --- | --- |
| Class `TurfFacility`, table `turf_facilities` | `Arena` / `arenas` (kept so your existing data still works) | Mention it in 5.3.1 or rename in the diagrams |
| Table `bookings.player_id` | `bookings.user_id` | Same as above |
| Laravel 13.x (Table 5.2) | Laravel 12.x (your `composer.json`) | Update Table 5.2 |
| 5.3.4: "each player's most recent booking was held out" | Held-out item = most recent booking at a turf that was **new** to the player (the engine only recommends unbooked turfs, so a repeat booking could never be a hit) | Update the sentence in 5.3.4 / 5.4.3 |
| Forecaster evaluated with MAE | MAE **and RMSE**. On a single pitch each hour is 0 or 1, and for such data MAE cannot separate a smoothed forecast from "same as last week" | Report both in Table 5.7 |
| Cancelled booking keeps its slot link | `time_slot_id` is cleared on cancellation so the unique key still allows rebooking; date/time stay on the row | Mention in 4.4.4 / 5.3.1 |
| Suggestions for every flagged cell | Heat map shows every flagged cell; the suggestion list keeps the strongest 5 high-demand and 3 low-demand per turf | Optional note in 5.3.4 |

## Producing the Chapter 5 numbers
- Table 5.7: `php artisan turfz:recommendations --evaluate`, `php artisan turfz:forecast-demand --evaluate`, `php artisan turfz:evaluate-chatbot` (and `--keywords` for the baseline), and `classifier/model/test_report.json` after training.
- TC-10: `php artisan turfz:concurrency-test --runs=50` (MySQL/MariaDB).
- TC-18: `k6 run tests/load/search_and_booking.js`.
- Run these on your **pilot** data. The demo seeder's data is synthetic and must not be reported as results.
