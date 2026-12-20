<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@aqar.test'],
            [
                'name' => 'مدير المكتب',
                'phone' => '0933123456',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'agent@aqar.test'],
            [
                'name' => 'سارة الحلبي',
                'phone' => '0933987654',
                'password' => Hash::make('password'),
                'role' => UserRole::Agent,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
