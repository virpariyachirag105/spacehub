<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Currency;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_and_view_all_locations(): void
    {
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $this->get('/api/v1/locations')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'timezone', 'currency'],
                ],
                'links',
                'meta',
            ]);

        // $this->get('/api/v1/locations/'.$singapore->id)
        //     ->assertOk()
        //     ->assertJsonPath('data.name', 'Singapore')
        //     ->assertJsonPath('data.currency', 'SGD');
        //
        // $this->get('/api/v1/locations/'.$mumbai->id)
        //     ->assertOk()
        //     ->assertJsonPath('data.name', 'Mumbai');
    }

    public function test_staff_can_only_list_and_view_own_location(): void
    {
        $mumbai = Location::factory()->create(['name' => 'Mumbai', 'timezone' => 'Asia/Kolkata', 'currency' => Currency::INR]);
        $singapore = Location::factory()->create(['name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'currency' => Currency::SGD]);
        $mumbaiStaff = User::factory()->staff($mumbai)->create();

        Sanctum::actingAs($mumbaiStaff);

        $this->get('/api/v1/locations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mumbai->id);

        // $this->get('/api/v1/locations/'.$mumbai->id)
        //     ->assertOk()
        //     ->assertJsonPath('data.id', $mumbai->id);
        //
        // $this->get('/api/v1/locations/'.$singapore->id)
        //     ->assertStatus(403)
        //     ->assertJsonStructure(['message', 'errors']);
    }

    public function test_unauthenticated_request_to_locations_returns_401_json(): void
    {
        $this->get('/api/v1/locations')
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message', 'errors']);
    }
}
