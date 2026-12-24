<?php

namespace App\Support;

use App\Models\User;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PropertyTypeSeeder;
use Database\Seeders\VehicleBrandSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class Platform
{
    public static function frontendUrl(bool $public = true): string
    {
        $agency = request()->attributes->get('agency');
        if (app()->environment('local') && in_array(request()->getHost(), ['localhost', '127.0.0.1'], true)) {
            $port = parse_url(config('platform.frontend'), PHP_URL_PORT) ?: 3000;

            return request()->getScheme().'://'.request()->getHost().':'.$port;
        }
        if (! $agency) {
            return rtrim(config('platform.frontend'), '/');
        }
        if ($public && $agency->mount !== null) {
            return 'https://'.config('platform.main').'/'.$agency->mount;
        }

        return 'https://'.$agency->domain;
    }

    public static function table(string $name)
    {
        return DB::connection('platform')->table($name);
    }

    public static function connect(object $agency): void
    {
        $base = config('database.connections.mysql');
        config(['database.connections.agency' => array_replace($base, [
            'url' => null, 'database' => $agency->database_name,
        ])]);
        DB::purge('agency');
        DB::setDefaultConnection('agency');
        config(['cache.default' => 'database', 'cache.stores.database.connection' => 'agency',
            'cache.stores.database.lock_connection' => 'agency',
            'session.driver' => 'database', 'session.connection' => 'agency',
            'filesystems.disks.local.root' => storage_path('app/private/agencies/'.$agency->id),
            'filesystems.disks.public.url' => '/storage',
            'filesystems.disks.public.root' => $agency->legacy ? storage_path('app/public') : storage_path('app/agencies/'.$agency->id),
        ]);
        app('cache')->forgetDriver('database');
        app('filesystem')->forgetDisk(['public', 'local']);
        Settings::resetLoaded();
    }

    public static function provision(object $agency, string $password): void
    {
        $name = $agency->database_name;
        $calls = [
            'create_database' => ['name' => $name],
            'set_privileges_on_database' => ['database' => $name, 'user' => config('database.connections.mysql.username'), 'privileges' => 'ALL PRIVILEGES'],
        ];
        foreach ($calls as $method => $params) {
            $result = Http::withoutRedirecting()->timeout(25)
                ->withHeaders(['Authorization' => 'cpanel '.config('platform.user').':'.config('platform.token')])
                ->get('https://'.config('platform.cpanel').':2083/execute/Mysql/'.$method, $params);
            if (! $result->successful() || $result->json('status') != 1) {
                throw new \RuntimeException('cPanel failed at '.$method);
            }
        }
        self::connect($agency);
        if (Artisan::call('migrate', ['--database' => 'agency', '--force' => true]) !== 0) {
            throw new \RuntimeException('Migration failed');
        }
        foreach ([new LocationSeeder, new PropertyTypeSeeder, new VehicleBrandSeeder] as $seed) {
            $seed->run();
        }
        $blank = array_fill_keys(['phone_primary', 'phone_secondary', 'whatsapp_number', 'address_text',
            'facebook_url', 'instagram_url', 'working_hours', 'about_text', 'meta_description', 'diaspora_text'], '');
        Settings::setMany(['office_name' => $agency->name, 'email' => $agency->email, 'meta_title' => $agency->name] + $blank);
        User::create(['name' => $agency->name, 'email' => $agency->email, 'password' => $password, 'role' => 'admin', 'is_active' => true]);
    }
}
