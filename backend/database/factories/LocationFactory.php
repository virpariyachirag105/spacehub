<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'timezone' => 'Asia/Kolkata',
            'currency' => Currency::INR,
        ];
    }
}
