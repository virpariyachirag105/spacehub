# SpaceHub – Room Booking Application

SpaceHub is an internal coworking meeting room booking system for **Mumbai (`Asia/Kolkata`, `INR`)** and **Singapore (`Asia/Singapore`, `SGD`)**, featuring a simple Laravel Blade UI and a versioned JSON REST API (`/api/v1`).

---

## Running the Application (Zero Manual Steps)

```bash
docker compose up --build
```

That single command starts:
- **Nginx + PHP 8.4-FPM + Laravel 13** at `http://localhost:8080`
- **MySQL 8.4** with automatic database creation (`spacehub` for dev, `spacehub_test` for isolated testing), migrations, and idempotent seeders (`APP_DEBUG=false` by default).

### Seeded Demo Accounts (Password: `password`)
| Role | Email | Location Scope |
| :--- | :--- | :--- |
| **Admin** | `admin@spacehub.test` | All locations, rooms, rates, FX rates, revenue reports |
| **Staff** | `mumbai.staff@spacehub.test` | Mumbai only (create/cancel bookings, search rooms) |
| **Staff** | `singapore.staff@spacehub.test` | Singapore only (create/cancel bookings, search rooms) |

### Running Tests Safely (Never Touches Dev DB)
PHPUnit is configured in `backend/phpunit.xml` to use the isolated `spacehub_test` MySQL database via `spacehub_test_user`, which only has privileges on `spacehub_test.*`.

```bash
docker compose exec app php artisan test
```

### Code Quality & Pre-Commit Hooks
`composer install` automatically sets `git config core.hooksPath .githooks` (no manual `git config` needed), running **Laravel Pint** and **Larastan (PHPStan level 6)** before every commit. GitHub Actions (`.github/workflows/ci.yml`) runs the same checks plus PHPUnit against a `mysql:8.4` service.

```bash
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse --no-progress
```

### API Documentation & Postman
- OpenAPI 3.0 specification: `backend/docs/openapi.yaml`
- Postman v2.1 collection: `backend/docs/spacehub.postman_collection.json` (run **Auth → Login (Admin)** first to populate `{{token}}` automatically).

---

## Tech Choices & Why
- **PHP 8.4 + Laravel 13**: Active LTS/security support, built-in `bcmath` and `intl`, clean Policy/FormRequest/Service separation, and Sanctum 4 for Bearer token authentication.
- **MySQL 8.4 LTS**: Reliable `InnoDB` row-level locking (`SELECT ... FOR UPDATE`), `CHECK` constraints, `DATETIME(6)` precision, and window/CTE support for `QUERIES.md`.
- **Laravel Blade UI**: Lightweight, zero-build-step UI sharing the exact same Services and Policies as the `/api/v1` API.
- **Laravel Pint + Larastan + PHPUnit 12**: Automated formatting, static analysis (level 6), and unit/feature tests.

---

## Money, Time & Concurrency Decisions
- **Money Storage**: All prices and room rates are stored as **unsigned integers in minor units** (`paise` / `cents`, `BIGINT UNSIGNED`)—never floats. Every monetary record carries its `CHAR(3)` currency code (`INR`, `SGD`, `USD`).
- **Rounding Rule**: Documented and enforced in one place (`App\Support\Money`) using **round-half-up** integer/BCMath arithmetic (`calculateHourlyTotal`, `convertMinor`).
- **Exchange Rates**: Stored in `currency_rates` as `DECIMAL(20,10)` with `effective_from` dates. Revenue reports resolve the rate effective on each booking's local date (`effective_from <= booking_local_date`), ensuring past reports never change when new rates are added.
- **UTC Storage & Local Boundaries**: `bookings.start_time` and `end_time` are stored in UTC (`DATETIME(6)`). Incoming times are parsed in the room's `location.timezone` for `08:00–20:00` opening hours, 4-hour max duration, and past-booking checks; day-views and revenue reports convert `[00:00, +24h)` local-day boundaries to UTC.
- **Double-Booking Prevention**: `BookingService::createBooking()` wraps creation in `DB::transaction()` and acquires a pessimistic lock on the parent `rooms` row (`lockForUpdate()`) before checking half-open overlaps (`start_time < end AND end_time > start` for `confirmed` bookings). Back-to-back slots (`10:00–11:00` and `11:00–12:00`) are allowed; overlaps return `409 Conflict`.

---

## Assumptions & Trade-Offs
- **Pessimistic Room Row Lock vs. Distributed Lock**: Locking the `rooms` row serializes concurrent bookings per room without requiring Redis. At 50+ locations with high contention, a Redis lock or queue-per-room could be introduced if needed.
- **Auth Trade-Offs**: Uses Sanctum personal access tokens without token expiration/refresh rotation or email-based password resets, which is appropriate for an internal reception/admin tool within this scope.
- **API Logging**: `ApiLogMiddleware` logs requests/responses via `defer()` into `api_logs`, redacting sensitive keys (`password`, `token`, `secret`) and catching DB errors so logging never breaks responses.
- **SQL Reporting (`QUERIES.md`)**: Uses MySQL `CONVERT_TZ()` with named IANA timezones (`Asia/Kolkata`, `Asia/Singapore`), assuming MySQL timezone tables are populated in the target MySQL instance.

---

## What I Would Improve With More Time
1. Support `Idempotency-Key` headers on `POST /api/v1/bookings` to make mobile/network retries idempotent.
2. Add CSV export for the revenue report and a room utilization dashboard.
3. Add per-location configurable opening hours in `locations` (currently configured globally in `config/spacehub.php`).
4. Add token expiration and automated `api_logs` retention pruning.

---

## AI Tools Used
- Used **Antigravity (AI coding assistant)** to review the initial Docker/CI setup, design the layered architecture and database schema, scaffold services/controllers/Blade views/tests, and draft `QUERIES.md` and `openapi.yaml`. Every file, migration, service, and test was reviewed, formatted with Pint, and verified with Larastan and PHPUnit.
