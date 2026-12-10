<?php

namespace Tests\Unit;

use App\Enums\Currency;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_calculates_hourly_total_with_round_half_up(): void
    {
        // 1000.00 INR/hr for 90 minutes = 1500.00 INR
        $this->assertSame(150000, Money::calculateHourlyTotal(100000, 90));

        // 1001 minor units/hr for 30 minutes = 500.5 -> rounds half-up to 501
        $this->assertSame(501, Money::calculateHourlyTotal(1001, 30));

        // 1000 minor units/hr for 20 minutes = 333.33 -> rounds half-up to 333
        $this->assertSame(333, Money::calculateHourlyTotal(1000, 20));
    }

    public function test_converts_currency_without_floats_using_round_half_up(): void
    {
        // 150000 paise (1500.00 INR) * 0.012 = 1800 cents (18.00 USD)
        $this->assertSame(1800, Money::convertMinor(150000, '0.0120000000'));

        // 100 paise * 0.015 = 1.5 -> rounds half-up to 2
        $this->assertSame(2, Money::convertMinor(100, '0.0150000000'));

        // 100 paise * 0.014 = 1.4 -> rounds half-up to 1
        $this->assertSame(1, Money::convertMinor(100, '0.0140000000'));
    }

    public function test_formats_minor_units_with_currency_code(): void
    {
        $this->assertSame('INR 1500.00', Money::format(150000, Currency::INR));
        $this->assertSame('SGD 75.05', Money::format(7505, Currency::SGD));
    }
}
