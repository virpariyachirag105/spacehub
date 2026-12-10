# SpaceHub – SQL Reporting Queries (`QUERIES.md`)

All queries target **MySQL 8.4** against the SpaceHub schema (`locations`, `rooms`, `room_rates`, `bookings`, `currency_rates`, `users`). All monetary columns (`hourly_rate`, `hourly_rate_snapshot`, `total_price`) are stored in **integer minor units** (paise/cents), and all timestamps (`start_time`, `end_time`, `cancelled_at`) are stored in **UTC**.

> **MySQL Timezone Note**: Named timezones (`Asia/Kolkata`, `Asia/Singapore`) in `CONVERT_TZ()` require MySQL's timezone tables (`mysql_tzinfo_to_sql`), which are loaded in standard MySQL 8.4 Docker/Linux setups (or can use fixed offsets `+05:30` / `+08:00` if timezone tables are absent).

---

### 1. Revenue per location for yesterday (local day), in USD

```sql
SELECT
    l.id AS location_id,
    l.name AS location_name,
    COALESCE(
        ROUND(
            SUM(
                b.total_price * COALESCE(
                    (
                        SELECT cr.rate
                        FROM currency_rates cr
                        WHERE cr.from_currency = b.currency
                          AND cr.to_currency = 'USD'
                          AND cr.effective_from <= DATE(CONVERT_TZ(b.start_time, 'UTC', l.timezone))
                        ORDER BY cr.effective_from DESC
                        LIMIT 1
                    ),
                    IF(b.currency = 'USD', 1, 0)
                )
            ) / 100,
            2
        ),
        0.00
    ) AS revenue_usd
FROM locations l
LEFT JOIN bookings b
    ON b.location_id = l.id
    AND b.status = 'confirmed'
    AND b.start_time >= CONVERT_TZ(
        TIMESTAMP(DATE_SUB(DATE(CONVERT_TZ(UTC_TIMESTAMP(), 'UTC', l.timezone)), INTERVAL 1 DAY), '00:00:00'),
        l.timezone,
        'UTC'
    )
    AND b.start_time < CONVERT_TZ(
        TIMESTAMP(DATE(CONVERT_TZ(UTC_TIMESTAMP(), 'UTC', l.timezone)), '00:00:00'),
        l.timezone,
        'UTC'
    )
GROUP BY l.id, l.name
ORDER BY l.name;
```

**Explanation**: Converts each location's yesterday local-day boundaries `[00:00, +24h)` to UTC so the `bookings` range scan stays sargable, then multiplies each confirmed booking's snapshot price by the latest `USD` exchange rate effective on that booking's local date.

---

### 2. The 3 most-used rooms this week, with total booked hours

```sql
SELECT
    r.id AS room_id,
    r.name AS room_name,
    l.name AS location_name,
    ROUND(SUM(b.duration_minutes) / 60.0, 2) AS total_booked_hours,
    COUNT(b.id) AS booking_count
FROM bookings b
INNER JOIN rooms r ON r.id = b.room_id
INNER JOIN locations l ON l.id = b.location_id
WHERE b.status = 'confirmed'
  AND YEARWEEK(CONVERT_TZ(b.start_time, 'UTC', l.timezone), 1) = YEARWEEK(CONVERT_TZ(UTC_TIMESTAMP(), 'UTC', l.timezone), 1)
GROUP BY r.id, r.name, l.name
ORDER BY total_booked_hours DESC, booking_count DESC
LIMIT 3;
```

**Explanation**: Sums `duration_minutes` across confirmed bookings occurring in the current ISO week (in each location's local timezone) and returns the top 3 rooms by total booked hours.

---

### 3. Bookings that overlap in the same room (double-booking audit)

```sql
SELECT
    b1.room_id,
    r.name AS room_name,
    b1.id AS first_booking_id,
    b2.id AS second_booking_id,
    b1.start_time AS first_start_utc,
    b1.end_time AS first_end_utc,
    b2.start_time AS second_start_utc,
    b2.end_time AS second_end_utc
FROM bookings b1
INNER JOIN bookings b2
    ON b1.room_id = b2.room_id
    AND b1.id < b2.id
    AND b1.status = 'confirmed'
    AND b2.status = 'confirmed'
    AND b1.start_time < b2.end_time
    AND b1.end_time > b2.start_time
INNER JOIN rooms r ON r.id = b1.room_id
ORDER BY b1.room_id, b1.start_time;
```

**Explanation**: Self-joins confirmed bookings on the same room using strict half-open interval inequalities (`start_time < other.end_time AND end_time > other.start_time`), which detects true overlaps while ignoring valid back-to-back slots.

---

### 4. Number of bookings per location for each day in the last 7 days (including zero-booking days)

```sql
WITH RECURSIVE last_seven_days AS (
    SELECT 0 AS day_offset
    UNION ALL
    SELECT day_offset + 1
    FROM last_seven_days
    WHERE day_offset < 6
)
SELECT
    DATE_SUB(DATE(CONVERT_TZ(UTC_TIMESTAMP(), 'UTC', l.timezone)), INTERVAL d.day_offset DAY) AS local_date,
    l.id AS location_id,
    l.name AS location_name,
    COUNT(b.id) AS booking_count
FROM last_seven_days d
CROSS JOIN locations l
LEFT JOIN bookings b
    ON b.location_id = l.id
    AND b.status = 'confirmed'
    AND b.start_time >= CONVERT_TZ(
        TIMESTAMP(DATE_SUB(DATE(CONVERT_TZ(UTC_TIMESTAMP(), 'UTC', l.timezone)), INTERVAL d.day_offset DAY), '00:00:00'),
        l.timezone,
        'UTC'
    )
    AND b.start_time < CONVERT_TZ(
        TIMESTAMP(DATE_ADD(DATE_SUB(DATE(CONVERT_TZ(UTC_TIMESTAMP(), 'UTC', l.timezone)), INTERVAL d.day_offset DAY), INTERVAL 1 DAY), '00:00:00'),
        l.timezone,
        'UTC'
    )
GROUP BY local_date, l.id, l.name
ORDER BY local_date DESC, l.name;
```

**Explanation**: Uses a recursive CTE to generate the last 7 calendar offsets, cross-joins with `locations`, and left-joins confirmed bookings within each location's local-day UTC window so days with zero bookings still appear with `0`.

---

### 5. Full cost & audit breakdown for one booking ("why does this cost this much?")

```sql
SELECT
    b.id AS booking_id,
    b.title,
    l.name AS location_name,
    r.name AS room_name,
    b.status,
    ROUND(b.hourly_rate_snapshot / 100, 2) AS hourly_rate_used,
    rr.effective_from AS rate_effective_from,
    ROUND(b.duration_minutes / 60.0, 2) AS hours,
    ROUND(b.total_price / 100, 2) AS total_price_local,
    b.currency,
    COALESCE(
        (
            SELECT cr.rate
            FROM currency_rates cr
            WHERE cr.from_currency = b.currency
              AND cr.to_currency = 'USD'
              AND cr.effective_from <= DATE(CONVERT_TZ(b.start_time, 'UTC', l.timezone))
            ORDER BY cr.effective_from DESC
            LIMIT 1
        ),
        IF(b.currency = 'USD', 1.0000000000, NULL)
    ) AS exchange_rate_to_usd,
    creator.name AS booked_by_staff,
    b.created_at AS booked_at_utc,
    canceller.name AS cancelled_by_staff,
    b.cancelled_at AS cancelled_at_utc
FROM bookings b
INNER JOIN locations l ON l.id = b.location_id
INNER JOIN rooms r ON r.id = b.room_id
INNER JOIN room_rates rr ON rr.id = b.room_rate_id
INNER JOIN users creator ON creator.id = b.created_by
LEFT JOIN users canceller ON canceller.id = b.cancelled_by
WHERE b.id = 1;
```

**Explanation**: Joins a single booking to its location, room, exact `room_rates` snapshot, creator/canceller audit users, and the `USD` exchange rate effective on its local booking date to explain every factor behind the final price and audit trail.

---

### Required Indexes and Why

To keep these reporting queries and overlap checks fast as bookings grow, the schema defines four targeted composite indexes:
1. **`bookings_room_status_window_idx` on `bookings (room_id, status, start_time, end_time)`**: Serves both the application's pessimistic overlap check (`WHERE room_id = ? AND status = 'confirmed' AND start_time < ? AND end_time > ?`) and Query #3's self-join as a covering index without scanning unrelated rooms or cancelled rows.
2. **`bookings_location_start_status_idx` on `bookings (location_id, start_time, status)`**: Speeds up Queries #1 and #4 when filtering confirmed bookings by `location_id` and UTC `start_time` range boundaries.
3. **`bookings_room_rate_idx` on `bookings (room_rate_id)`**: Supports Query #5's join and foreign-key integrity checks against `room_rates`.
4. **`currency_rates_pair_effective_unique` on `currency_rates (from_currency, to_currency, effective_from)`**: Allows the correlated exchange-rate lookups in Queries #1 and #5 (`WHERE from_currency = ? AND to_currency = ? AND effective_from <= ? ORDER BY effective_from DESC LIMIT 1`) to resolve in a single B-tree range scan while guaranteeing no duplicate rate per currency pair and date.
