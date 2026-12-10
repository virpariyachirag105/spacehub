<?php

namespace App\Services;

use App\Enums\Currency;
use App\Models\Booking;
use App\Models\Location;
use App\Support\Money;
use Carbon\CarbonImmutable;

class RevenueReportService
{
    public function __construct(private readonly ExchangeRateService $exchangeRateService) {}

    /**
     * Generate a revenue report over local-day boundaries in the target reporting currency.
     *
     * @return array{
     *     from: string,
     *     to: string,
     *     currency: string,
     *     total_revenue: int,
     *     formatted_total: string,
     *     total_bookings: int,
     *     locations: list<array{
     *         location_id: int,
     *         location_name: string,
     *         local_currency: string,
     *         local_total: int,
     *         converted_total: int,
     *         booking_count: int
     *     }>
     * }
     */
    public function generate(string $fromDate, string $toDate, Currency $targetCurrency, ?int $locationId = null): array
    {
        $locationsQuery = Location::query()->orderBy('name');

        if ($locationId !== null) {
            $locationsQuery->whereKey($locationId);
        }

        $locations = $locationsQuery->get();
        $locationSummaries = [];
        $grandTotal = 0;
        $totalBookings = 0;

        foreach ($locations as $location) {
            $rangeStartUtc = CarbonImmutable::parse($fromDate.' 00:00:00', $location->timezone)->utc();
            $rangeEndUtc = CarbonImmutable::parse($toDate.' 00:00:00', $location->timezone)->addDay()->utc();

            $bookings = Booking::query()
                ->confirmed()
                ->where('location_id', $location->id)
                ->where('start_time', '>=', $rangeStartUtc->toDateTimeString())
                ->where('start_time', '<', $rangeEndUtc->toDateTimeString())
                ->get();

            $localTotal = 0;
            $convertedTotal = 0;

            foreach ($bookings as $booking) {
                $localTotal += $booking->total_price;

                $bookingLocalDate = $booking->start_time->setTimezone($location->timezone);
                $rate = $this->exchangeRateService->resolveRate(
                    $booking->currency,
                    $targetCurrency,
                    $bookingLocalDate,
                );

                $convertedTotal += Money::convertMinor($booking->total_price, $rate);
            }

            $count = $bookings->count();
            $grandTotal += $convertedTotal;
            $totalBookings += $count;

            $locationSummaries[] = [
                'location_id' => $location->id,
                'location_name' => $location->name,
                'local_currency' => $location->currency->value,
                'local_total' => $localTotal,
                'converted_total' => $convertedTotal,
                'booking_count' => $count,
            ];
        }

        return [
            'from' => $fromDate,
            'to' => $toDate,
            'currency' => $targetCurrency->value,
            'total_revenue' => $grandTotal,
            'formatted_total' => Money::format($grandTotal, $targetCurrency),
            'total_bookings' => $totalBookings,
            'locations' => $locationSummaries,
        ];
    }
}
