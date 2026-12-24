<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OfficeController;

require __DIR__.'/platform.php';

Route::prefix('office-api')->controller(OfficeController::class)->group(function () {
    Route::get('enter', 'enter');
    Route::get('session', 'session');
    Route::post('login', 'login')->middleware('throttle:5,1');
    Route::post('logout', 'logout');
    Route::patch('settings/background', 'background');
    Route::get('{section}', 'index');
    Route::patch('{section}/{id}', 'update')->whereNumber('id');
});

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'message' => 'Aqar Office API — Laravel backend is running.',
        'admin_panel' => url('/admin'),
        'api_base' => url('/api/v1'),
    ]);
});
