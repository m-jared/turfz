# Turfz Kenya – AI-Powered Turf Booking Platform

[![CI/CD](https://github.com/m-jared/turfz/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/m-jared/turfz/actions/workflows/ci-cd.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Python](https://img.shields.io/badge/Python-3.11-3776AB?logo=python&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

Laravel web platform that connects football turf owners and players in Nairobi:
real-time slot availability, conflict-free booking, owner analytics, and three AI
features (recommendations, a chatbot and a scheduling assistant).

## What's in the box

| Module | Requirements | Where |
| --- | --- | --- |
| Authentication & roles (Player / Turf Owner, email verification, +254 phones) | FR-01, FR-02, DR-02, DR-03 | `app/Actions/Fortify`, `app/Http/Middleware/EnsureRole.php`, `app/Policies` |
| Turf management (facility, map coordinates, up to 10 photos, slot generation, block/edit/delete) | FR-03, FR-04 | `ArenaController`, `SlotController`, `SlotGenerator` |
| Booking & discovery (search by area/date/time/price, Haversine distance, slot calendar, booking with row locking, 2-hour cancellation, reviews) | FR-05 – FR-10, NFR-03 | `ArenaSearch`, `BookingService`, `BookingController`, `ReviewController` |
| Emails (queued, 3 retries, never block a booking) | FR-08, IR-02 | `app/Events`, `app/Listeners`, `app/Notifications` |
| Owner dashboard (bookings, utilisation, revenue, rating, demand heat map, suggestions) | FR-11, FR-14, NFR-08 | `OwnerController`, `resources/views/admin` |
| Recommendation engine (user-based collaborative filtering, cold-start fallback) | FR-12 | `app/Services/RecommendationEngine.php` |
| Chatbot (DistilBERT intent classifier + live data, keyword fallback, Swahili/Sheng) | FR-13, IR-03 | `app/Services/ChatbotService.php`, `classifier/` |
| Scheduling assistant (7 × 24 weekday-hour grid, exponential smoothing α = 0.3) | FR-14, NFR-08 | `app/Services/SchedulingAssistant.php` |

## Tech stack

- **Backend:** Laravel 12 (PHP 8.2+), Jetstream + Livewire 3, Fortify, Sanctum
- **Frontend:** Blade, Tailwind CSS, Vite
- **Database:** MySQL 8 / MariaDB 10.6+ (InnoDB row locking for bookings)
- **AI:** collaborative-filtering recommender and exponential-smoothing forecaster (PHP); DistilBERT intent classifier served with FastAPI (Python)
- **CI/CD:** GitHub Actions (Pint, PHPUnit, concurrency test, SSH deploy)

## Local setup (Windows / XAMPP / Laragon / macOS / Linux)

Requirements: PHP 8.2+, Composer, Node 20+, MySQL 8 or MariaDB 10.6+.

```bash
composer install
npm install
cp .env.example .env          # Windows PowerShell: copy .env.example .env
php artisan key:generate
# create an empty database called "turfz", then:
php artisan migrate
php artisan storage:link
php artisan db:seed --class=DemoSeeder   # optional: demo turfs, players and 13 weeks of bookings
```

Run everything (web server, queue worker for emails, logs and Vite) with:

```bash
composer dev
```

…or in separate terminals:

```bash
php artisan serve        # http://127.0.0.1:8000
php artisan queue:work   # sends booking emails
php artisan schedule:work  # nightly recommendation + forecast jobs
npm run dev
```

Demo logins (after seeding): `owner@turfz.test` and `player@turfz.test`, password `password`.

> **Upgrading an existing database:** the new migrations only add tables and columns.
> Old roles are converted (`client` → `player`, `admin` → `owner`) and old
> `pending`/`approved` bookings become `confirmed`. Back up first, then run `php artisan migrate`.

## Chatbot intent classifier (Python)

```bash
cd classifier
python -m venv .venv && .venv\Scripts\activate      # macOS/Linux: source .venv/bin/activate
pip install -r requirements.txt
python train.py                                     # fine-tunes distilbert-base-uncased, saves ./model (weights are not committed)
uvicorn serve:app --host 127.0.0.1 --port 8001
```

Training uses `data/intents.csv` (labelled examples in English, Swahili and Sheng). `prepare_data.py`
makes a 70/15/15 split stratified by intent, with paraphrases kept in the same split. The test report is
saved to `model/test_report.json`. If the service is not running, or doesn't answer within 3 seconds, the
chatbot uses keyword matching instead.

## Scheduled jobs

| Command | When | Purpose |
| --- | --- | --- |
| `turfz:complete-bookings` | hourly | Mark finished bookings as completed |
| `turfz:recommendations` | 02:00 | Rebuild personalised recommendations (FR-12) |
| `turfz:forecast-demand` | 02:30 | Update demand forecasts and owner suggestions (FR-14) |
| `turfz:backup-database` | 03:00 (production) | Gzipped dump, 14 days kept (NFR-06, DR-06) |

Production cron entry: `* * * * * cd /var/www/turfz && php artisan schedule:run >> /dev/null 2>&1`

## Testing and evaluation

```bash
php artisan test                                  # unit + feature tests (TC-01 … TC-17)
php vendor/bin/pint --test                        # PSR-12 code style
php artisan turfz:concurrency-test --runs=50      # TC-10: two processes book the same slot at once
k6 run -e BASE_URL=http://127.0.0.1:8000 tests/load/search_and_booking.js   # TC-18 load test

# Table 5.7 – AI evaluation on held-out data
php artisan turfz:recommendations --evaluate      # Precision@5 / Recall@5 vs popularity baseline
php artisan turfz:evaluate-chatbot                # accuracy / macro-F1 (classifier if running)
php artisan turfz:evaluate-chatbot --keywords     # keyword-matcher baseline
php artisan turfz:forecast-demand --evaluate      # MAE / RMSE vs last-week baseline
php artisan turfz:export-chat-messages            # anonymised fallback messages for relabelling
```

CI/CD (`.github/workflows/ci-cd.yml`) runs Pint, the test suite and the concurrency test against MySQL
on every push and pull request, and deploys `main` over SSH after CI passes. Set the repository secrets
`DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_PATH` and `APP_URL`.

## API

| Method | Endpoint | Notes |
| --- | --- | --- |
| GET | `/api/arenas?area=&date=&time=&max_price=&lat=&lng=` | Search (JSON) |
| GET | `/api/arenas/{id}/slots?date=YYYY-MM-DD` | Slot calendar |
| POST | `/api/bookings` `{time_slot_id}` | Sanctum token, player only. `201` + reference, or `409` + alternatives |

## Roadmap

Progress is tracked with [GitHub milestones](https://github.com/m-jared/turfz/milestones) and [issues](https://github.com/m-jared/turfz/issues).

| Milestone | Scope | Status |
| --- | --- | --- |
| v0.1 Foundation | Accounts, roles, turf management, slot generation | ✅ Done |
| v0.2 Booking & Discovery | Search, slot calendar, conflict-free booking, cancellation, reviews, emails | ✅ Done |
| v0.3 Owner Dashboard | Analytics, revenue, utilisation, demand heat map | ✅ Done |
| v0.4 AI Features | Recommendations, chatbot, scheduling assistant | ✅ Done |
| v1.0 Production Release | Classifier accuracy, pilot evaluation, deployment, hardening | 🚧 In progress |
| v1.1 Enhancements | Payments, SMS, mobile experience | 📋 Planned |

## License

Released under the [MIT License](LICENSE).
