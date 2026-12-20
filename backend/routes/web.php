<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'message' => 'Aqar Office API — Laravel backend is running.',
        'admin_panel' => url('/admin'),
        'api_base' => url('/api/v1'),
    ]);
});
