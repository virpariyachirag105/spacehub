<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_fetch_profile_and_logout(): void
    {
        $location = Location::factory()->create(['name' => 'Mumbai']);
        $staff = User::factory()->staff($location)->create([
            'email' => 'mumbai.staff@spacehub.test',
        ]);

        $loginResponse = $this->post('/api/v1/auth/login', [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        $loginResponse->assertOk()
            ->assertJsonStructure([
                'token_type',
                'token',
                'user' => ['id', 'name', 'email', 'role', 'location_id', 'location'],
            ])
            ->assertJsonPath('user.role', UserRole::Staff->value)
            ->assertJsonPath('user.location_id', $location->id);

        $token = $loginResponse->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $staff->email);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->post('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_api_returns_json_errors_without_accept_header(): void
    {
        $this->get('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message', 'errors']);

        $this->get('/api/v1/non-existent-endpoint')
            ->assertStatus(404)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message', 'errors']);

        $this->post('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message', 'errors' => ['email', 'password']]);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'admin@spacehub.test',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->post('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_admin_and_staff_revenue_report_gate(): void
    {
        $location = Location::factory()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff($location)->create();

        $this->assertTrue(Gate::forUser($admin)->allows('view-revenue-report'));
        $this->assertFalse(Gate::forUser($staff)->allows('view-revenue-report'));
    }
}
