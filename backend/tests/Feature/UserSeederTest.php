<?php

namespace Tests\Feature;

use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    public function test_super_admin_is_local_only_and_reseeding_preserves_credentials(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'platform.host' => 'panel.localhost', 'database.connections.platform.database' => ':memory:']);
        DB::purge('sqlite');
        DB::purge('platform');
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $registry = DB::connection('platform');
        $this->seed(UserSeeder::class);
        $this->assertFalse($registry->getSchemaBuilder()->hasTable('operators'));

        $this->app->instance('env', 'local');
        $this->seed(UserSeeder::class);
        $operator = $registry->table('operators')->sole();
        $this->assertSame('superadmin@aqar.test', $operator->email);
        $this->assertTrue(Hash::check('password', $operator->password));
        $changed = Hash::make('custom-password');
        $registry->table('operators')->update(['password' => $changed]);
        $this->seed(UserSeeder::class);
        $this->assertSame($changed, $registry->table('operators')->sole()->password);
        $this->assertSame('localhost', $registry->table('agencies')->sole()->domain);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseMissing('users', ['email' => $operator->email]);
    }
}
