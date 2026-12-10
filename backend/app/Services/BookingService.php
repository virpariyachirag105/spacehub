<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingOverlapException;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly PricingService $pricingService) {}

    /**
     * List bookings with optional local-date, location, room, and status filters.
     *
     * @param  array{date?: string, location_id?: int, room_id?: int, status?: string}  $filters
     * @return LengthAwarePaginator<int, Booking>
     */
    public function listForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Booking::query()
            ->with(['location', 'room', 'creator', 'canceller'])
            ->orderBy('start_time');

        if ($user->isStaff()) {
            $query->where('location_id', $user->location_id);
        } elseif (isset($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (isset($filters['room_id'])) {
            $query->where('room_id', $filters['room_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date'])) {
            $this->applyLocalDateFilter($query, $filters['date'], $user, $filters['location_id'] ?? null, $filters['room_id'] ?? null);
        }

        return $query->paginate($perPage);
    }

    /**
     * Create a booking with pessimistic room locking, local-timezone validation, and price snapshot.
     *
     * @param  array{room_id: int, title: string, booked_by_name: string, start_time: string, end_time: string}  $data
     */
    public function createBooking(User $actor, array $data): Booking
    {
        return DB::transaction(function () use ($actor, $data): Booking {
            /** @var Room $room */
            $room = Room::query()
                ->with('location')
                ->whereKey($data['room_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $room->is_active) {
                throw ValidationException::withMessages([
                    'room_id' => ['Selected room is currently inactive.'],
                ]);
            }

            $timezone = $room->location->timezone;
            $startLocal = CarbonImmutable::parse($data['start_time'], $timezone);
            $endLocal = CarbonImmutable::parse($data['end_time'], $timezone);

            $this->validateLocalWindow($startLocal, $endLocal, $timezone);

            $startUtc = $startLocal->utc();
            $endUtc = $endLocal->utc();

            $hasOverlap = Booking::query()
                ->where('room_id', $room->id)
                ->overlapping($startUtc, $endUtc)
                ->exists();

            if ($hasOverlap) {
                throw new BookingOverlapException;
            }

            $rate = $this->pricingService->resolveRateForDate($room, $startLocal);
            $durationMinutes = (int) $startLocal->diffInMinutes($endLocal);
            $totalPrice = Money::calculateHourlyTotal($rate->hourly_rate, $durationMinutes);

            $booking = Booking::query()->create([
                'location_id' => $room->location_id,
                'room_id' => $room->id,
                'room_rate_id' => $rate->id,
                'title' => $data['title'],
                'booked_by_name' => $data['booked_by_name'],
                'start_time' => $startUtc,
                'end_time' => $endUtc,
                'duration_minutes' => $durationMinutes,
                'hourly_rate_snapshot' => $rate->hourly_rate,
                'total_price' => $totalPrice,
                'currency' => $room->location->currency,
                'status' => BookingStatus::Confirmed,
                'created_by' => $actor->id,
            ]);

            return $booking->load(['location', 'room', 'creator', 'canceller']);
        });
    }

    /**
     * Soft-cancel a booking without deleting the record.
     */
    public function cancelBooking(User $actor, Booking $booking): Booking
    {
        return DB::transaction(function () use ($actor, $booking): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === BookingStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => ['Booking is already cancelled.'],
                ]);
            }

            $locked->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_by' => $actor->id,
                'cancelled_at' => CarbonImmutable::now('UTC'),
            ]);

            return $locked->load(['location', 'room', 'creator', 'canceller']);
        });
    }

    /**
     * Validate booking window rules in the room's local timezone.
     */
    public function validateLocalWindow(
        CarbonImmutable $startLocal,
        CarbonImmutable $endLocal,
        string $timezone,
        bool $rejectPast = true,
    ): void {
        if ($endLocal->lessThanOrEqualTo($startLocal)) {
            throw ValidationException::withMessages([
                'end_time' => ['End time must be after start time.'],
            ]);
        }

        if ($rejectPast && $startLocal->lessThanOrEqualTo(CarbonImmutable::now($timezone))) {
            throw ValidationException::withMessages([
                'start_time' => ['Bookings cannot be created in the past.'],
            ]);
        }

        if (! $startLocal->isSameDay($endLocal)) {
            throw ValidationException::withMessages([
                'end_time' => ['Bookings must start and end on the same local day.'],
            ]);
        }

        $openingTime = (string) config('spacehub.booking.opening_time', '08:00');
        $closingTime = (string) config('spacehub.booking.closing_time', '20:00');
        $maxDuration = (int) config('spacehub.booking.max_duration_minutes', 240);

        $dayOpen = CarbonImmutable::parse($startLocal->toDateString().' '.$openingTime, $timezone);
        $dayClose = CarbonImmutable::parse($startLocal->toDateString().' '.$closingTime, $timezone);

        if ($startLocal->lessThan($dayOpen) || $endLocal->greaterThan($dayClose)) {
            throw ValidationException::withMessages([
                'start_time' => ["Bookings are only allowed between {$openingTime} and {$closingTime} local time."],
            ]);
        }

        if ($startLocal->diffInMinutes($endLocal) > $maxDuration) {
            throw ValidationException::withMessages([
                'end_time' => ["Maximum booking duration is {$maxDuration} minutes (4 hours)."],
            ]);
        }
    }

    /**
     * @param  Builder<Booking>  $query
     */
    private function applyLocalDateFilter(
        Builder $query,
        string $date,
        User $user,
        ?int $locationId,
        ?int $roomId,
    ): void {
        $resolvedLocationId = $user->isStaff() ? $user->location_id : $locationId;

        if ($resolvedLocationId === null && $roomId !== null) {
            $resolvedLocationId = Room::query()->whereKey($roomId)->value('location_id');
        }

        if ($resolvedLocationId !== null) {
            /** @var Location|null $location */
            $location = Location::query()->find($resolvedLocationId);

            if ($location !== null) {
                $dayStartUtc = CarbonImmutable::parse($date.' 00:00:00', $location->timezone)->utc();
                $dayEndUtc = $dayStartUtc->addDay();

                $query->where('start_time', '>=', $dayStartUtc->toDateTimeString())
                    ->where('start_time', '<', $dayEndUtc->toDateTimeString());
            }

            return;
        }

        // Admin filtering by date across all locations: evaluate each location's own local day boundary.
        $locations = Location::query()->get();

        $query->where(function ($subQuery) use ($locations, $date): void {
            foreach ($locations as $location) {
                $dayStartUtc = CarbonImmutable::parse($date.' 00:00:00', $location->timezone)->utc();
                $dayEndUtc = $dayStartUtc->addDay();

                $subQuery->orWhere(function ($locQuery) use ($location, $dayStartUtc, $dayEndUtc): void {
                    $locQuery->where('location_id', $location->id)
                        ->where('start_time', '>=', $dayStartUtc->toDateTimeString())
                        ->where('start_time', '<', $dayEndUtc->toDateTimeString());
                });
            }
        });
    }
}
