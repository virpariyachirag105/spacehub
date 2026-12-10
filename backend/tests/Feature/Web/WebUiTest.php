<?php

namespace Tests\Feature\Web;

use App\Enums\Currency;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_login_and_is_redirected_from_protected_pages(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('SpaceHub Sign In');
        $this->get('/bookings')->assertRedirect('/login');
    }

    public function test_staff_can_sign_in_and_view_bookings_but_cannot_open_admin_pages(): void
    {
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $room = Room::factory()->create(['location_id' => $mumbai->id, 'name' => 'Gateway Boardroom']);
        RoomRate::factory()->create(['room_id' => $room->id, 'hourly_rate' => 100000, 'effective_from' => '2026-01-01']);
        $staff = User::factory()->staff($mumbai)->create();

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect('/bookings');

        $this->get('/bookings')->assertOk()->assertSee('Day-Wise Bookings');
        $this->get('/rooms/available')->assertOk()->assertSee('Find Available Rooms');
        $this->get('/admin/rooms')->assertStatus(403);
        $this->get('/admin/reports/revenue')->assertStatus(403);
    }

    public function test_admin_can_access_admin_rooms_and_revenue_pages(): void
    {
        Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/rooms')
            ->assertOk()
            ->assertSee('Create New Room');

        $this->actingAs($admin)
            ->get('/admin/reports/revenue')
            ->assertOk()
            ->assertSee('Revenue Report');
    }
}
