<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (config('platform.shared')) {
            if (config('database.default') !== 'mysql' || ! config('platform.main')) {
                throw new \RuntimeException('Shared offices require MySQL and PLATFORM_DOMAIN.');
            }
            config(['platform.host' => config('platform.main'),
                'database.connections.platform' => config('database.connections.mysql')]);

            return;
        }
        config(['database.connections.platform' => [
            'driver'=>'sqlite','database'=>storage_path('app/platform.sqlite'),
            'prefix'=>'','busy_timeout'=>5000,
        ]]);
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            if ($event->user instanceof \App\Models\User) {
                session()->put('account_version', $event->user->sessionVersion());
            }
        });
        if (!config('platform.host')) {
            \Illuminate\Http\Middleware\TrustProxies::at('*');
        }
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });
    }
}
