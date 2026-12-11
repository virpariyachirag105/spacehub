<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Currency;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomRate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_create_update_and_add_effective_dated_rates(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Kolkata'));
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $createResponse = $this->post('/api/v1/rooms', [
            'location_id' => $mumbai->id,
            'name' => 'Gateway Boardroom',
            'floor' => '4',
            'capacity' => 12,
            'hourly_rate' => 120000,
            'effective_from' => '2026-12-01',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.name', 'Gateway Boardroom')
            ->assertJsonPath('data.currency', 'INR')
            ->assertJsonPath('data.rates.0.hourly_rate', 120000);

        $roomId = $createResponse->json('data.id');

        $this->put('/api/v1/rooms/'.$roomId, [
            'capacity' => 14,
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.capacity', 14);

        $this->post('/api/v1/rooms/'.$roomId.'/rates', [
            'hourly_rate' => 150000,
            'effective_from' => '2026-12-15',
        ])->assertStatus(201)
            ->assertJsonPath('data.hourly_rate', 150000)
            ->assertJsonPath('data.effective_from', '2026-12-15');

        $oldRate = RoomRate::query()
            ->where('room_id', $roomId)
            ->whereDate('effective_from', '2026-12-01')
            ->firstOrFail();

        $this->assertSame('2026-12-15', $oldRate->effective_to?->toDateString());
    }

    public function test_duplicate_room_name_in_same_location_is_rejected(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Kolkata'));
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);
        Room::factory()->create(['location_id' => $mumbai->id, 'name' => 'Alpha Room']);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->post('/api/v1/rooms', [
            'location_id' => $mumbai->id,
            'name' => 'Alpha Room',
            'floor' => '1',
            'capacity' => 6,
            'hourly_rate' => 50000,
            'effective_from' => '2026-12-01',
        ])->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['name']]);

        // Same room name in a different location is allowed.
        $this->post('/api/v1/rooms', [
            'location_id' => $singapore->id,
            'name' => 'Alpha Room',
            'floor' => '1',
            'capacity' => 6,
            'hourly_rate' => 7000,
            'effective_from' => '2026-12-01',
        ])->assertStatus(201);
    }

    public function test_staff_can_view_own_location_rooms_but_cannot_manage_or_cross_locations(): void
    {
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);

        $mumbaiRoom = Room::factory()->create(['location_id' => $mumbai->id, 'name' => 'Mumbai Room']);
        $singaporeRoom = Room::factory()->create(['location_id' => $singapore->id, 'name' => 'Singapore Room']);

        $mumbaiStaff = User::factory()->staff($mumbai)->create();
        Sanctum::actingAs($mumbaiStaff);

        $this->get('/api/v1/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mumbaiRoom->id);

        // $this->get('/api/v1/rooms/'.$mumbaiRoom->id)->assertOk();
        //
        // $this->get('/api/v1/rooms/'.$singaporeRoom->id)
        //     ->assertStatus(403)
        //     ->assertJsonStructure(['message', 'errors']);

        $this->post('/api/v1/rooms', [
            'location_id' => $mumbai->id,
            'name' => 'Unauthorized Room',
            'floor' => '2',
            'capacity' => 4,
            'hourly_rate' => 50000,
            'effective_from' => '2026-12-01',
        ])->assertStatus(403);

        $this->post('/api/v1/rooms/'.$mumbaiRoom->id.'/rates', [
            'hourly_rate' => 90000,
            'effective_from' => '2026-12-20',
        ])->assertStatus(403);
    }

    public function test_create_room_rejects_past_effective_from_date(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-11 09:00:00', 'Asia/Kolkata'));

        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->post('/api/v1/rooms', [
            'location_id' => $mumbai->id,
            'name' => 'Past Rate Room',
            'floor' => '1',
            'capacity' => 6,
            'hourly_rate' => 50000,
            'effective_from' => '2026-12-10',
        ])->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['effective_from']]);
    }
}
