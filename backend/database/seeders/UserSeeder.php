<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Platform;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->updateOrCreate(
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

        if (app()->environment('local') && config('platform.host') === 'panel.localhost') {
            $this->seedLocalPlatform($owner);
        }
    }

    private function seedLocalPlatform(User $owner): void
    {
        $file = config('database.connections.platform.database');
        if ($file !== ':memory:' && ! file_exists($file)) {
            touch($file);
        }
        $registry = DB::connection('platform');
        if (! $registry->getSchemaBuilder()->hasTable('operators')) {
            if (Artisan::call('migrate', ['--database' => 'platform', '--path' => 'database/platform', '--force' => true]) !== 0) {
                throw new \RuntimeException('Could not initialize the local platform registry.');
            }
        }

        $registry->transaction(function () use ($owner) {
            Platform::table('operators')->insertOrIgnore([
                'email' => 'superadmin@aqar.test',
                'password' => Hash::make('password'),
            ]);

            if (! Platform::table('agencies')->exists()) {
                Platform::table('agencies')->insert([
                    'domain' => 'localhost',
                    'email' => $owner->email,
                    'name' => $owner->name,
                    'database_name' => $owner->getConnection()->getDatabaseName(),
                    'legacy' => true,
                    'state' => 'active',
                    'plan' => 'legacy',
                ]);
            }
        });
    }
}
