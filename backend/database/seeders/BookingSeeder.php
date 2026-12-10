<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        if (Booking::query()->exists()) {
            return;
        }

        $mumbaiStaff = User::query()->where('email', 'mumbai.staff@spacehub.test')->firstOrFail();
        $singaporeStaff = User::query()->where('email', 'singapore.staff@spacehub.test')->firstOrFail();

        $gateway = Room::query()->where('name', 'Gateway Boardroom')->with(['location', 'rates'])->firstOrFail();
        $bandra = Room::query()->where('name', 'Bandra Pod')->with(['location', 'rates'])->firstOrFail();
        $marina = Room::query()->where('name', 'Marina Suite')->with(['location', 'rates'])->firstOrFail();
        $raffles = Room::query()->where('name', 'Raffles Room')->with(['location', 'rates'])->firstOrFail();

        $samples = [
            [
                'room' => $gateway,
                'title' => 'Product Sprint Planning',
                'booked_by_name' => 'Aarav Mehta',
                'day_offset' => -1,
                'start_hour' => 10,
                'duration_hours' => 2,
                'status' => BookingStatus::Confirmed,
                'created_by' => $mumbaiStaff->id,
                'cancelled_by' => null,
            ],
            [
                'room' => $bandra,
                'title' => 'Client Design Review',
                'booked_by_name' => 'Priya Nair',
                'day_offset' => -1,
                'start_hour' => 14,
                'duration_hours' => 1,
                'status' => BookingStatus::Cancelled,
                'created_by' => $mumbaiStaff->id,
                'cancelled_by' => $mumbaiStaff->id,
            ],
            [
                'room' => $marina,
                'title' => 'APAC Leadership Sync',
                'booked_by_name' => 'Wei Lin Tan',
                'day_offset' => -1,
                'start_hour' => 9,
                'duration_hours' => 3,
                'status' => BookingStatus::Confirmed,
                'created_by' => $singaporeStaff->id,
                'cancelled_by' => null,
            ],
            [
                'room' => $raffles,
                'title' => 'Partner Onboarding',
                'booked_by_name' => 'Daniel Lim',
                'day_offset' => 1,
                'start_hour' => 11,
                'duration_hours' => 2,
                'status' => BookingStatus::Confirmed,
                'created_by' => $singaporeStaff->id,
                'cancelled_by' => null,
            ],
        ];

        foreach ($samples as $sample) {
            $room = $sample['room'];
            $location = $room->location;
            $localStart = CarbonImmutable::now($location->timezone)
                ->addDays($sample['day_offset'])
                ->setTime($sample['start_hour'], 0, 0);
            $localEnd = $localStart->addHours($sample['duration_hours']);

            $rate = $room->rates
                ->whereNull('effective_to')
                ->sortByDesc('effective_from')
                ->first() ?? $room->rates->firstOrFail();

            $durationMinutes = $sample['duration_hours'] * 60;
            $totalPrice = $rate->hourly_rate * $sample['duration_hours'];

            Booking::query()->create([
                'location_id' => $location->id,
                'room_id' => $room->id,
                'room_rate_id' => $rate->id,
                'title' => $sample['title'],
                'booked_by_name' => $sample['booked_by_name'],
                'start_time' => $localStart->utc(),
                'end_time' => $localEnd->utc(),
                'duration_minutes' => $durationMinutes,
                'hourly_rate_snapshot' => $rate->hourly_rate,
                'total_price' => $totalPrice,
                'currency' => $location->currency,
                'status' => $sample['status'],
                'created_by' => $sample['created_by'],
                'cancelled_by' => $sample['cancelled_by'],
                'cancelled_at' => $sample['cancelled_by'] !== null ? CarbonImmutable::now('UTC') : null,
            ]);
        }
    }
}
