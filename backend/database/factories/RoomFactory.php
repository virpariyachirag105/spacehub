<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'name' => 'Room '.fake()->unique()->bothify('??-###'),
            'floor' => (string) fake()->numberBetween(1, 10),
            'capacity' => fake()->numberBetween(4, 20),
            'is_active' => true,
        ];
    }
}
