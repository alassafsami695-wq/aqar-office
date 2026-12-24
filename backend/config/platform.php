<?php

return [
    'frontend' => env('FRONTEND_URL', 'http://localhost:3000'),
    'main' => env('PLATFORM_DOMAIN'),
    'host' => env('PLATFORM_HOST'),
    'proxy_key' => env('PLATFORM_PROXY_KEY'),
    'cpanel' => env('CPANEL_HOST'),
    'user' => env('CPANEL_USER'),
    'token' => env('CPANEL_TOKEN'),
    'prefix' => env('CPANEL_PREFIX'),
    'contact' => storage_path('app/registrant.json'),
    'registrar' => env('NAMECHEAP_USER'),
    'api_key' => env('NAMECHEAP_KEY'),
    'ip' => env('NAMECHEAP_IP'),
    'live' => env('NAMECHEAP_LIVE', false),
];
