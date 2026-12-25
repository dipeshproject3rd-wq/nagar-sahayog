<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DevelopmentUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Admin User', 'admin@nagar.test', UserRole::Admin],
            ['Field Staff', 'staff@nagar.test', UserRole::Staff],
            ['Test Citizen', 'citizen@nagar.test', UserRole::Citizen],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            User::query()->firstOrNew(['email' => $email])->forceFill([
                'name' => $name,
                'phone' => '9800000000',
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
