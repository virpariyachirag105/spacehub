<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\CurrencyRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CurrencyRate>
 */
class CurrencyRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_currency' => Currency::INR,
            'to_currency' => Currency::USD,
            'rate' => '0.0120000000',
            'effective_from' => '2026-01-01',
        ];
    }
}
