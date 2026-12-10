<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\Currency;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomRate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = CarbonImmutable::now('UTC')->addDay()->setTime(6, 0, 0);
        $end = $start->addHours(2);

        return [
            'location_id' => Location::factory(),
            'room_id' => Room::factory(),
            'room_rate_id' => RoomRate::factory(),
            'title' => fake()->sentence(3),
            'booked_by_name' => fake()->name(),
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => 120,
            'hourly_rate_snapshot' => 100000,
            'total_price' => 200000,
            'currency' => Currency::INR,
            'status' => BookingStatus::Confirmed,
            'created_by' => User::factory(),
            'cancelled_by' => null,
            'cancelled_at' => null,
        ];
    }
}
