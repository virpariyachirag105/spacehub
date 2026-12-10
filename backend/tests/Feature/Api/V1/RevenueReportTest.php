<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\Currency;
use App\Models\Booking;
use App\Models\CurrencyRate;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomRate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RevenueReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_revenue_report_converts_historical_bookings_and_excludes_cancelled(): void
    {
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);

        $mumbaiRoom = Room::factory()->create(['location_id' => $mumbai->id]);
        $singaporeRoom = Room::factory()->create(['location_id' => $singapore->id]);

        $mumbaiRate = RoomRate::factory()->create(['room_id' => $mumbaiRoom->id, 'hourly_rate' => 100000, 'effective_from' => '2026-12-01']);
        $singaporeRate = RoomRate::factory()->create(['room_id' => $singaporeRoom->id, 'hourly_rate' => 10000, 'effective_from' => '2026-12-01']);

        CurrencyRate::factory()->create([
            'from_currency' => Currency::INR,
            'to_currency' => Currency::USD,
            'rate' => '0.0120000000',
            'effective_from' => '2026-12-01',
        ]);
        CurrencyRate::factory()->create([
            'from_currency' => Currency::SGD,
            'to_currency' => Currency::USD,
            'rate' => '0.7500000000',
            'effective_from' => '2026-12-01',
        ]);

        $admin = User::factory()->admin()->create();

        // Confirmed Mumbai booking on 2026-12-10 10:00-12:00 IST: 200000 paise -> 2400 cents USD
        Booking::factory()->create([
            'location_id' => $mumbai->id,
            'room_id' => $mumbaiRoom->id,
            'room_rate_id' => $mumbaiRate->id,
            'start_time' => CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Kolkata')->utc(),
            'end_time' => CarbonImmutable::parse('2026-12-10 12:00:00', 'Asia/Kolkata')->utc(),
            'duration_minutes' => 120,
            'hourly_rate_snapshot' => 100000,
            'total_price' => 200000,
            'currency' => Currency::INR,
            'status' => BookingStatus::Confirmed,
            'created_by' => $admin->id,
        ]);

        // Cancelled Mumbai booking on same day -> must be excluded
        Booking::factory()->create([
            'location_id' => $mumbai->id,
            'room_id' => $mumbaiRoom->id,
            'room_rate_id' => $mumbaiRate->id,
            'start_time' => CarbonImmutable::parse('2026-12-10 14:00:00', 'Asia/Kolkata')->utc(),
            'end_time' => CarbonImmutable::parse('2026-12-10 15:00:00', 'Asia/Kolkata')->utc(),
            'duration_minutes' => 60,
            'hourly_rate_snapshot' => 100000,
            'total_price' => 100000,
            'currency' => Currency::INR,
            'status' => BookingStatus::Cancelled,
            'created_by' => $admin->id,
            'cancelled_by' => $admin->id,
            'cancelled_at' => CarbonImmutable::now('UTC'),
        ]);

        // Confirmed Singapore booking on 2026-12-10 09:00-11:00 SGT: 20000 cents SGD -> 15000 cents USD
        Booking::factory()->create([
            'location_id' => $singapore->id,
            'room_id' => $singaporeRoom->id,
            'room_rate_id' => $singaporeRate->id,
            'start_time' => CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Singapore')->utc(),
            'end_time' => CarbonImmutable::parse('2026-12-10 11:00:00', 'Asia/Singapore')->utc(),
            'duration_minutes' => 120,
            'hourly_rate_snapshot' => 10000,
            'total_price' => 20000,
            'currency' => Currency::SGD,
            'status' => BookingStatus::Confirmed,
            'created_by' => $admin->id,
        ]);

        Sanctum::actingAs($admin);

        // 2400 + 15000 = 17400 cents USD
        $this->get('/api/v1/reports/revenue?from=2026-12-10&to=2026-12-10&currency=USD')
            ->assertOk()
            ->assertJsonPath('data.total_revenue', 17400)
            ->assertJsonPath('data.formatted_total', 'USD 174.00')
            ->assertJsonPath('data.total_bookings', 2);

        // Adding a new rate effective 2026-12-11 must NOT change the 2026-12-10 report
        $this->post('/api/v1/currency-rates', [
            'from_currency' => 'INR',
            'to_currency' => 'USD',
            'rate' => '0.0200000000',
            'effective_from' => '2026-12-11',
        ])->assertStatus(201);

        $this->get('/api/v1/reports/revenue?from=2026-12-10&to=2026-12-10&currency=USD')
            ->assertOk()
            ->assertJsonPath('data.total_revenue', 17400);
    }

    public function test_staff_cannot_access_revenue_report_or_currency_rates(): void
    {
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $staff = User::factory()->staff($mumbai)->create();

        Sanctum::actingAs($staff);

        $this->get('/api/v1/reports/revenue?from=2026-12-10&to=2026-12-10&currency=USD')
            ->assertStatus(403)
            ->assertJsonStructure(['message', 'errors']);

        $this->post('/api/v1/currency-rates', [
            'from_currency' => 'INR',
            'to_currency' => 'USD',
            'rate' => '0.0120000000',
            'effective_from' => '2026-12-12',
        ])->assertStatus(403);
    }
}
