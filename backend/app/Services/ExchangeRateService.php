<?php

namespace App\Services;

use App\Enums\Currency;
use App\Models\CurrencyRate;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ExchangeRateService
{
    /**
     * @return LengthAwarePaginator<int, CurrencyRate>
     */
    public function listRates(int $perPage = 15): LengthAwarePaginator
    {
        return CurrencyRate::query()
            ->orderByDesc('effective_from')
            ->orderBy('from_currency')
            ->orderBy('to_currency')
            ->paginate($perPage);
    }

    public function createRate(Currency $from, Currency $to, string $rate, string $effectiveFrom): CurrencyRate
    {
        if ($from === $to) {
            throw ValidationException::withMessages([
                'to_currency' => ['Source and target currencies must be different.'],
            ]);
        }

        $exists = CurrencyRate::query()
            ->where('from_currency', $from->value)
            ->where('to_currency', $to->value)
            ->whereDate('effective_from', $effectiveFrom)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'effective_from' => ['An exchange rate for this currency pair and effective date already exists.'],
            ]);
        }

        return CurrencyRate::query()->create([
            'from_currency' => $from,
            'to_currency' => $to,
            'rate' => $rate,
            'effective_from' => $effectiveFrom,
        ]);
    }

    /**
     * Resolve the exchange rate effective on or before the given local date.
     */
    public function resolveRate(Currency $from, Currency $to, CarbonInterface $localDate): string
    {
        if ($from === $to) {
            return '1.0000000000';
        }

        $date = $localDate->toDateString();

        /** @var CurrencyRate|null $currencyRate */
        $currencyRate = CurrencyRate::query()
            ->where('from_currency', $from->value)
            ->where('to_currency', $to->value)
            ->where('effective_from', '<=', $date)
            ->orderByDesc('effective_from')
            ->first();

        if (! $currencyRate) {
            throw ValidationException::withMessages([
                'currency' => ["No exchange rate found from {$from->value} to {$to->value} on or before {$date}."],
            ]);
        }

        return (string) $currencyRate->rate;
    }
}
