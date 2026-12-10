<?php

namespace Database\Seeders;

use App\Enums\Currency;
use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Mumbai',
                'timezone' => 'Asia/Kolkata',
                'currency' => Currency::INR,
            ],
            [
                'name' => 'Singapore',
                'timezone' => 'Asia/Singapore',
                'currency' => Currency::SGD,
            ],
        ];

        foreach ($locations as $location) {
            Location::query()->updateOrCreate(
                ['name' => $location['name']],
                [
                    'timezone' => $location['timezone'],
                    'currency' => $location['currency'],
                ],
            );
        }
    }
}
