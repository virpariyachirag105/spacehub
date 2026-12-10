<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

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

        foreach ($rooms as $room) {
            $timezone = $room->location->timezone;
            $startLocal = CarbonImmutable::parse("{$date} {$startTime}", $timezone);
            $endLocal = CarbonImmutable::parse("{$date} {$endTime}", $timezone);

            $this->bookingService->validateLocalWindow($startLocal, $endLocal, $timezone);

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

        return $results;
    }
}
