<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $mumbai = Location::query()->where('name', 'Mumbai')->firstOrFail();
        $singapore = Location::query()->where('name', 'Singapore')->firstOrFail();

        $users = [
            [
                'email' => 'admin@spacehub.test',
                'name' => 'SpaceHub Admin',
                'role' => UserRole::Admin,
                'location_id' => null,
            ],
            [
                'email' => 'mumbai.staff@spacehub.test',
                'name' => 'Mumbai Reception',
                'role' => UserRole::Staff,
                'location_id' => $mumbai->id,
            ],
            [
                'email' => 'singapore.staff@spacehub.test',
                'name' => 'Singapore Reception',
                'role' => UserRole::Staff,
                'location_id' => $singapore->id,
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'location_id' => $user['location_id'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
