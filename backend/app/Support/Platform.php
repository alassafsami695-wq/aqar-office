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
    public static function officeId(): int
    {
        $id = request()->attributes->get('agency')?->id;
        if (! $id) {
            throw new \LogicException('An office context is required.');
        }

        return (int) $id;
    }

    public static function officeUrl(object $agency): string
    {
        if (config('platform.shared') && app()->environment('local') && config('platform.main') === 'localhost' && $agency->mount !== null) {
            return rtrim(config('platform.frontend'), '/').'/'.$agency->mount;
        }

        return 'https://'.($agency->mount !== null ? config('platform.main').'/'.$agency->mount : $agency->domain);
    }

    public static function publicUrl(object $agency): string
    {
        if (! config('platform.shared') && app()->environment('local') && in_array($agency->domain, ['localhost', '127.0.0.1'], true)) {
            return rtrim(config('platform.frontend'), '/').'/listings';
        }

        return self::officeUrl($agency);
    }

    public static function frontendUrl(bool $public = true): string
    {
        $agency = request()->attributes->get('agency');
        if (config('platform.shared') && $agency) {
            return self::officeUrl($agency);
        }
        if (app()->environment('local') && in_array(request()->getHost(), ['localhost', '127.0.0.1'], true)) {
            $port = parse_url(config('platform.frontend'), PHP_URL_PORT) ?: 3000;

            return request()->getScheme().'://'.request()->getHost().':'.$port.($public && ! config('platform.shared') ? '/listings' : '');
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
        return DB::connection(config('platform.shared') ? 'mysql' : 'platform')->table($name);
    }

    public static function connect(object $agency): void
    {
        if (config('platform.shared')) {
            request()->attributes->set('agency', $agency);
            $id = self::officeId();
            config([
                'cache.prefix' => 'aqar:office:'.$id.':',
                'cache.default' => 'database',
                'cache.stores.database.connection' => 'mysql',
                'cache.stores.database.lock_connection' => 'mysql',
                'filesystems.disks.local.root' => storage_path('app/private/agencies/'.$id),
                'filesystems.disks.public.url' => '/storage',
                'filesystems.disks.public.root' => storage_path('app/agencies/'.$id),
            ]);
            app('cache')->forgetDriver('database');
            app('filesystem')->forgetDisk(['public', 'local']);
            Settings::resetLoaded();

            return;
        }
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
        if (config('platform.shared')) {
            self::connect($agency);
            DB::transaction(function () use ($agency, $password) {
                if (User::query()->exists()) {
                    throw new \LogicException('Office already initialized.');
                }
                self::initializeOffice($agency, $password);
            });

            return;
        }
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
        self::initializeOffice($agency, $password);
    }

    private static function initializeOffice(object $agency, string $password): void
    {
        foreach ([new LocationSeeder, new PropertyTypeSeeder, new VehicleBrandSeeder] as $seed) {
            $seed->run();
        }
        $blank = array_fill_keys(['phone_primary', 'phone_secondary', 'whatsapp_number', 'address_text',
            'facebook_url', 'instagram_url', 'working_hours', 'about_text', 'meta_description', 'diaspora_text'], '');
        Settings::setMany(['office_name' => $agency->name, 'email' => $agency->email, 'meta_title' => $agency->name] + $blank);
        User::create(['name' => $agency->name, 'email' => $agency->email, 'password' => $password, 'role' => 'admin', 'is_active' => true]);
    }
}
