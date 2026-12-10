<?php

namespace Tests\Unit;

use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingWindowValidationTest extends TestCase
{
    private BookingService $bookingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bookingService = new BookingService(new PricingService);
    }

    public function test_allows_valid_four_hour_window_within_opening_hours(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 07:00:00', 'Asia/Singapore'));

        $start = CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Singapore');
        $end = CarbonImmutable::parse('2026-12-15 12:00:00', 'Asia/Singapore');

        $this->bookingService->validateLocalWindow($start, $end, 'Asia/Singapore');

        $this->assertTrue(true);
        CarbonImmutable::setTestNow();
    }

    public function test_rejects_singapore_booking_crossing_closing_hour(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Singapore'));

        $start = CarbonImmutable::parse('2026-12-15 19:30:00', 'Asia/Singapore');
        $end = CarbonImmutable::parse('2026-12-15 20:30:00', 'Asia/Singapore');

        $this->expectException(ValidationException::class);

        try {
            $this->bookingService->validateLocalWindow($start, $end, 'Asia/Singapore');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_rejects_mumbai_late_night_booking_outside_opening_hours(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Kolkata'));

        $start = CarbonImmutable::parse('2026-12-15 23:00:00', 'Asia/Kolkata');
        $end = CarbonImmutable::parse('2026-12-16 00:00:00', 'Asia/Kolkata');

        $this->expectException(ValidationException::class);

        try {
            $this->bookingService->validateLocalWindow($start, $end, 'Asia/Kolkata');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_rejects_duration_exceeding_four_hours(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 07:00:00', 'Asia/Kolkata'));

        $start = CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Kolkata');
        $end = CarbonImmutable::parse('2026-12-15 12:01:00', 'Asia/Kolkata');

        $this->expectException(ValidationException::class);

        try {
            $this->bookingService->validateLocalWindow($start, $end, 'Asia/Kolkata');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_rejects_past_bookings(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 12:00:00', 'Asia/Kolkata'));

        $start = CarbonImmutable::parse('2026-12-15 11:00:00', 'Asia/Kolkata');
        $end = CarbonImmutable::parse('2026-12-15 12:00:00', 'Asia/Kolkata');

        $this->expectException(ValidationException::class);

        try {
            $this->bookingService->validateLocalWindow($start, $end, 'Asia/Kolkata');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
