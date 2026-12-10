<?php

namespace Database\Seeders;

use App\Enums\Currency;
use App\Models\CurrencyRate;
use Illuminate\Database\Seeder;

class CurrencyRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            // Historical rates (Jan 2026)
            ['from' => Currency::INR, 'to' => Currency::USD, 'rate' => '0.0118000000', 'effective_from' => '2026-01-01'],
            ['from' => Currency::INR, 'to' => Currency::SGD, 'rate' => '0.0158000000', 'effective_from' => '2026-01-01'],
            ['from' => Currency::SGD, 'to' => Currency::USD, 'rate' => '0.7450000000', 'effective_from' => '2026-01-01'],
            ['from' => Currency::SGD, 'to' => Currency::INR, 'rate' => '63.2900000000', 'effective_from' => '2026-01-01'],
            ['from' => Currency::USD, 'to' => Currency::INR, 'rate' => '84.7500000000', 'effective_from' => '2026-01-01'],
            ['from' => Currency::USD, 'to' => Currency::SGD, 'rate' => '1.3420000000', 'effective_from' => '2026-01-01'],

            // Current rates (Dec 2026)
            ['from' => Currency::INR, 'to' => Currency::USD, 'rate' => '0.0120000000', 'effective_from' => '2026-12-01'],
            ['from' => Currency::INR, 'to' => Currency::SGD, 'rate' => '0.0160000000', 'effective_from' => '2026-12-01'],
            ['from' => Currency::SGD, 'to' => Currency::USD, 'rate' => '0.7500000000', 'effective_from' => '2026-12-01'],
            ['from' => Currency::SGD, 'to' => Currency::INR, 'rate' => '62.5000000000', 'effective_from' => '2026-12-01'],
            ['from' => Currency::USD, 'to' => Currency::INR, 'rate' => '83.3300000000', 'effective_from' => '2026-12-01'],
            ['from' => Currency::USD, 'to' => Currency::SGD, 'rate' => '1.3333000000', 'effective_from' => '2026-12-01'],
        ];

        foreach ($rates as $item) {
            CurrencyRate::query()->updateOrCreate(
                [
                    'from_currency' => $item['from'],
                    'to_currency' => $item['to'],
                    'effective_from' => $item['effective_from'],
                ],
                [
                    'rate' => $item['rate'],
                ],
            );
        }
    }
}
