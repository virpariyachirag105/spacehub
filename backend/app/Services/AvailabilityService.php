<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AvailabilityService
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PricingService $pricingService,
    ) {}

    /**
     * Find active rooms that fit capacity and are free for the given local date and time range.
     *
     * @return Collection<int, array{room: Room, hourly_rate: int, total_price: int, currency: string, duration_minutes: int}>
     */
    public function findAvailableRooms(
        User $user,
        string $date,
        string $startTime,
        string $endTime,
        int $capacity,
        ?int $locationId = null,
    ): Collection {
        // Validate timezone-independent slot rules (order, 08:00-20:00, max 4h) up front.
        $this->bookingService->validateLocalWindow(
            CarbonImmutable::parse("{$date} {$startTime}", 'UTC'),
            CarbonImmutable::parse("{$date} {$endTime}", 'UTC'),
            'UTC',
            rejectPast: false,
        );

        $roomsQuery = Room::query()
            ->active()
            ->with('location')
            ->where('capacity', '>=', $capacity)
            ->orderBy('location_id')
            ->orderBy('capacity')
            ->orderBy('name');

        if ($user->isStaff()) {
            $roomsQuery->where('location_id', $user->location_id);
        } elseif ($locationId !== null) {
            $roomsQuery->where('location_id', $locationId);
        }

        $rooms = $roomsQuery->get();
        $results = collect();
        $hasFutureLocation = false;

        foreach ($rooms as $room) {
            $timezone = $room->location->timezone;
            $startLocal = CarbonImmutable::parse("{$date} {$startTime}", $timezone);
            $endLocal = CarbonImmutable::parse("{$date} {$endTime}", $timezone);

            if ($startLocal->lessThanOrEqualTo(CarbonImmutable::now($timezone))) {
                continue;
            }

            $hasFutureLocation = true;

            $isBooked = Booking::query()
                ->where('room_id', $room->id)
                ->overlapping($startLocal->utc(), $endLocal->utc())
                ->exists();

            if ($isBooked) {
                continue;
            }

            $rate = $this->pricingService->resolveRateForDate($room, $startLocal);
            $durationMinutes = (int) $startLocal->diffInMinutes($endLocal);

            $results->push([
                'room' => $room,
                'hourly_rate' => $rate->hourly_rate,
                'total_price' => Money::calculateHourlyTotal($rate->hourly_rate, $durationMinutes),
                'currency' => $room->location->currency->value,
                'duration_minutes' => $durationMinutes,
            ]);
        }

        if ($rooms->isNotEmpty() && ! $hasFutureLocation) {
            throw ValidationException::withMessages([
                'start_time' => ['Bookings cannot be created in the past.'],
            ]);
        }

        return $results;
    }
}
