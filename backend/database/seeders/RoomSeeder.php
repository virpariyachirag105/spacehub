<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Room;
use App\Models\RoomRate;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $mumbai = Location::query()->where('name', 'Mumbai')->firstOrFail();
        $singapore = Location::query()->where('name', 'Singapore')->firstOrFail();

        $rooms = [
            [
                'location_id' => $mumbai->id,
                'name' => 'Gateway Boardroom',
                'floor' => '4',
                'capacity' => 12,
                'rates' => [
                    ['hourly_rate' => 120000, 'effective_from' => '2026-01-01', 'effective_to' => '2026-12-01'],
                    ['hourly_rate' => 150000, 'effective_from' => '2026-12-01', 'effective_to' => null],
                ],
            ],
            [
                'location_id' => $mumbai->id,
                'name' => 'Bandra Pod',
                'floor' => '2',
                'capacity' => 6,
                'rates' => [
                    ['hourly_rate' => 80000, 'effective_from' => '2026-01-01', 'effective_to' => null],
                ],
            ],
            [
                'location_id' => $mumbai->id,
                'name' => 'Colaba Studio',
                'floor' => '3',
                'capacity' => 8,
                'rates' => [
                    ['hourly_rate' => 100000, 'effective_from' => '2026-01-01', 'effective_to' => null],
                ],
            ],
            [
                'location_id' => $singapore->id,
                'name' => 'Marina Suite',
                'floor' => '10',
                'capacity' => 14,
                'rates' => [
                    ['hourly_rate' => 10000, 'effective_from' => '2026-01-01', 'effective_to' => '2026-12-01'],
                    ['hourly_rate' => 12000, 'effective_from' => '2026-12-01', 'effective_to' => null],
                ],
            ],
            [
                'location_id' => $singapore->id,
                'name' => 'Raffles Room',
                'floor' => '7',
                'capacity' => 6,
                'rates' => [
                    ['hourly_rate' => 7500, 'effective_from' => '2026-01-01', 'effective_to' => null],
                ],
            ],
            [
                'location_id' => $singapore->id,
                'name' => 'Orchard Lab',
                'floor' => '5',
                'capacity' => 10,
                'rates' => [
                    ['hourly_rate' => 9500, 'effective_from' => '2026-01-01', 'effective_to' => null],
                ],
            ],
        ];

        foreach ($rooms as $roomData) {
            $room = Room::query()->updateOrCreate(
                [
                    'location_id' => $roomData['location_id'],
                    'name' => $roomData['name'],
                ],
                [
                    'floor' => $roomData['floor'],
                    'capacity' => $roomData['capacity'],
                    'is_active' => true,
                ],
            );

            foreach ($roomData['rates'] as $rate) {
                RoomRate::query()->updateOrCreate(
                    [
                        'room_id' => $room->id,
                        'effective_from' => $rate['effective_from'],
                    ],
                    [
                        'hourly_rate' => $rate['hourly_rate'],
                        'effective_to' => $rate['effective_to'],
                    ],
                );
            }
        }
    }
}
