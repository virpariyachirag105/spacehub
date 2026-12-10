<?php

namespace App\Support;

use App\Enums\Currency;
use InvalidArgumentException;

final class Money
{
    /**
     * Calculate booking total in minor units using round-half-up arithmetic.
     *
     * Formula: round_half_up((hourlyRateMinor * durationMinutes) / 60).
     */
    public static function calculateHourlyTotal(int $hourlyRateMinor, int $durationMinutes): int
    {
        if ($hourlyRateMinor < 0 || $durationMinutes < 0) {
            throw new InvalidArgumentException('Money amounts and duration must be non-negative.');
        }

        $numerator = ($hourlyRateMinor * $durationMinutes) + 30;

        return intdiv($numerator, 60);
    }

    /**
     * Convert minor units using a decimal exchange rate string with round-half-up.
     *
     * Never uses floating-point arithmetic.
     */
    public static function convertMinor(int $amountMinor, string $rate): int
    {
        if ($amountMinor < 0) {
            throw new InvalidArgumentException('Amount must be non-negative.');
        }

        $scaled = bcmul((string) $amountMinor, $rate, 10);
        $rounded = bcadd($scaled, '0.5', 0);

        return (int) $rounded;
    }

    /**
     * Format minor units with explicit currency code (e.g. "INR 1500.00").
     */
    public static function format(int $amountMinor, Currency $currency): string
    {
        $factor = $currency->minorUnitFactor();
        $major = intdiv($amountMinor, $factor);
        $minor = abs($amountMinor % $factor);

        return sprintf('%s %d.%02d', $currency->value, $major, $minor);
    }
}
