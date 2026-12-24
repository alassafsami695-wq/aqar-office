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
        config(['database.connections.platform' => [
            'driver'=>'sqlite','database'=>storage_path('app/platform.sqlite'),
            'prefix'=>'','busy_timeout'=>5000,
        ]]);
    }

    public function boot(): void
    {
        if (!config('platform.host')) {
            \Illuminate\Http\Middleware\TrustProxies::at('*');
        }
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });
    }
}
