<?php

return [
    'local_password_only' => env('PLATFORM_LOCAL_PASSWORD_ONLY', false),
    'shared' => env('PLATFORM_SHARED_MYSQL', false),
    'verified_domains' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('PLATFORM_VERIFIED_DOMAINS', '')))))),
    'existing_office' => env('EXISTING_OFFICE_ID'),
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
