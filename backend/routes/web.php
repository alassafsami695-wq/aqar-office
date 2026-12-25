<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OfficeController;

require __DIR__.'/platform.php';

Route::prefix('office-api')->middleware(\App\Http\Middleware\CurrentAccount::class)->controller(OfficeController::class)->group(function () {
    Route::get('enter', 'enter');
    Route::get('session', 'session');
    Route::post('authenticator', 'authenticator')->middleware('throttle:5,1');
    Route::post('forgot', 'forgot')->middleware('throttle:3,1');
    Route::post('reset', 'resetPassword')->middleware('throttle:5,1');
    Route::post('login', 'login')->middleware('throttle:5,1');
    Route::post('logout', 'logout');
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
