<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\Currency;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomRate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_prevents_overlapping_bookings_and_allows_back_to_back(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Kolkata'));

        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $room = Room::factory()->create(['location_id' => $mumbai->id, 'capacity' => 8]);
        RoomRate::factory()->create(['room_id' => $room->id, 'hourly_rate' => 100000, 'effective_from' => '2026-12-01']);
        $staff = User::factory()->staff($mumbai)->create();

        Sanctum::actingAs($staff);

        $this->post('/api/v1/bookings', [
            'room_id' => $room->id,
            'title' => 'Morning Sync',
            'booked_by_name' => 'Aarav',
            'start_time' => '2026-12-15 10:00',
            'end_time' => '2026-12-15 11:00',
        ])->assertStatus(201)
            ->assertJsonPath('data.total_price', 100000)
            ->assertJsonPath('data.currency', 'INR')
            ->assertJsonPath('data.status', BookingStatus::Confirmed->value);

        // Overlapping slot -> 409 Conflict
        $this->post('/api/v1/bookings', [
            'room_id' => $room->id,
            'title' => 'Conflicting Meeting',
            'booked_by_name' => 'Priya',
            'start_time' => '2026-12-15 10:30',
            'end_time' => '2026-12-15 11:30',
        ])->assertStatus(409)
            ->assertJsonStructure(['message', 'errors' => ['start_time']]);

        // Back-to-back slot -> 201 Created
        $this->post('/api/v1/bookings', [
            'room_id' => $room->id,
            'title' => 'Follow-up Sync',
            'booked_by_name' => 'Rohan',
            'start_time' => '2026-12-15 11:00',
            'end_time' => '2026-12-15 12:00',
        ])->assertStatus(201);
    }

    public function test_price_snapshot_remains_unchanged_after_later_rate_change(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Kolkata'));

        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $room = Room::factory()->create(['location_id' => $mumbai->id]);
        RoomRate::factory()->create(['room_id' => $room->id, 'hourly_rate' => 100000, 'effective_from' => '2026-12-01']);
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $bookingResponse = $this->post('/api/v1/bookings', [
            'room_id' => $room->id,
            'title' => 'Locked Price Meeting',
            'booked_by_name' => 'Aarav',
            'start_time' => '2026-12-15 10:00',
            'end_time' => '2026-12-15 12:00',
        ])->assertStatus(201);

        $bookingId = $bookingResponse->json('data.id');

        // Admin adds a higher rate effective from 2026-12-16
        $this->post('/api/v1/rooms/'.$room->id.'/rates', [
            'hourly_rate' => 200000,
            'effective_from' => '2026-12-16',
        ])->assertStatus(201);

        $booking = Booking::query()->findOrFail($bookingId);
        $this->assertSame(100000, $booking->hourly_rate_snapshot);
        $this->assertSame(200000, $booking->total_price);
    }

    public function test_cancelling_booking_preserves_record_and_frees_slot(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Singapore'));

        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);
        $room = Room::factory()->create(['location_id' => $singapore->id]);
        RoomRate::factory()->create(['room_id' => $room->id, 'hourly_rate' => 10000, 'effective_from' => '2026-12-01']);
        $staff = User::factory()->staff($singapore)->create();

        Sanctum::actingAs($staff);

        $created = $this->post('/api/v1/bookings', [
            'room_id' => $room->id,
            'title' => 'Temporary Hold',
            'booked_by_name' => 'Wei Lin',
            'start_time' => '2026-12-15 14:00',
            'end_time' => '2026-12-15 15:00',
        ])->assertStatus(201);

        $bookingId = $created->json('data.id');

        $this->post('/api/v1/bookings/'.$bookingId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Cancelled->value)
            ->assertJsonPath('data.cancelled_by.id', $staff->id);

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => BookingStatus::Cancelled->value,
            'cancelled_by' => $staff->id,
        ]);

        // Slot is now free for a new booking
        $this->post('/api/v1/bookings', [
            'room_id' => $room->id,
            'title' => 'Rebooked Slot',
            'booked_by_name' => 'Daniel',
            'start_time' => '2026-12-15 14:00',
            'end_time' => '2026-12-15 15:00',
        ])->assertStatus(201);
    }

    public function test_staff_cannot_book_or_cancel_in_another_location(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Kolkata'));

        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);

        $singaporeRoom = Room::factory()->create(['location_id' => $singapore->id]);
        $singaporeRate = RoomRate::factory()->create(['room_id' => $singaporeRoom->id, 'hourly_rate' => 10000, 'effective_from' => '2026-12-01']);

        $mumbaiStaff = User::factory()->staff($mumbai)->create();
        $singaporeStaff = User::factory()->staff($singapore)->create();

        $singaporeBooking = Booking::factory()->create([
            'location_id' => $singapore->id,
            'room_id' => $singaporeRoom->id,
            'room_rate_id' => $singaporeRate->id,
            'created_by' => $singaporeStaff->id,
        ]);

        Sanctum::actingAs($mumbaiStaff);

        $this->post('/api/v1/bookings', [
            'room_id' => $singaporeRoom->id,
            'title' => 'Cross Location Attempt',
            'booked_by_name' => 'Aarav',
            'start_time' => '2026-12-15 11:00',
            'end_time' => '2026-12-15 12:00',
        ])->assertStatus(403);

        $this->post('/api/v1/bookings/'.$singaporeBooking->id.'/cancel')
            ->assertStatus(403);
    }

    public function test_available_rooms_search_excludes_booked_and_undersized_rooms(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Kolkata'));

        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $smallRoom = Room::factory()->create(['location_id' => $mumbai->id, 'name' => 'Small Pod', 'capacity' => 4]);
        $bookedRoom = Room::factory()->create(['location_id' => $mumbai->id, 'name' => 'Booked Suite', 'capacity' => 10]);
        $freeRoom = Room::factory()->create(['location_id' => $mumbai->id, 'name' => 'Free Boardroom', 'capacity' => 12]);

        RoomRate::factory()->create(['room_id' => $smallRoom->id, 'hourly_rate' => 50000, 'effective_from' => '2026-12-01']);
        RoomRate::factory()->create(['room_id' => $bookedRoom->id, 'hourly_rate' => 100000, 'effective_from' => '2026-12-01']);
        RoomRate::factory()->create(['room_id' => $freeRoom->id, 'hourly_rate' => 120000, 'effective_from' => '2026-12-01']);

        $staff = User::factory()->staff($mumbai)->create();
        Sanctum::actingAs($staff);

        $this->post('/api/v1/bookings', [
            'room_id' => $bookedRoom->id,
            'title' => 'Occupied',
            'booked_by_name' => 'Aarav',
            'start_time' => '2026-12-15 10:00',
            'end_time' => '2026-12-15 12:00',
        ])->assertStatus(201);

        $this->get('/api/v1/rooms/available?date=2026-12-15&start_time=10:00&end_time=12:00&capacity=8')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $freeRoom->id)
            ->assertJsonPath('data.0.total_price', 240000)
            ->assertJsonPath('data.0.currency', 'INR');
    }

    public function test_available_rooms_across_all_locations_skips_locations_where_slot_is_past(): void
    {
        // 16:00 IST in Mumbai = 18:30 SGT in Singapore
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 16:00:00', 'Asia/Kolkata'));

        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);

        $mumbaiRoom = Room::factory()->create(['location_id' => $mumbai->id, 'name' => 'Mumbai Room', 'capacity' => 6]);
        $singaporeRoom = Room::factory()->create(['location_id' => $singapore->id, 'name' => 'Singapore Room', 'capacity' => 6]);

        RoomRate::factory()->create(['room_id' => $mumbaiRoom->id, 'hourly_rate' => 100000, 'effective_from' => '2026-12-01']);
        RoomRate::factory()->create(['room_id' => $singaporeRoom->id, 'hourly_rate' => 10000, 'effective_from' => '2026-12-01']);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        // 17:00-18:00 is future in Mumbai (16:00 IST) but past in Singapore (18:30 SGT)
        $this->get('/api/v1/rooms/available?date=2026-12-15&start_time=17:00&end_time=18:00&capacity=4')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mumbaiRoom->id);

        // 10:00-11:00 is past in both locations -> 422
        $this->get('/api/v1/rooms/available?date=2026-12-15&start_time=10:00&end_time=11:00&capacity=4')
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['start_time']]);
    }
}
