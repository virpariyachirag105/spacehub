<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\RoomRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomRate>
 */
class RoomRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'hourly_rate' => 100000,
            'effective_from' => '2026-01-01',
            'effective_to' => null,
        ];
    }
}
