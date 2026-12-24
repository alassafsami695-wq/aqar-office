<?php

use App\Http\Controllers\PlatformController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('super', [PlatformController::class, 'index']);
Route::post('super', [PlatformController::class, 'update'])->middleware('throttle:20,1');
Route::post('support-login', [PlatformController::class, 'support'])->middleware('throttle:10,1');
Route::get('storage/{path}', function (string $path) {
    abort_unless(config('platform.host'), 404);
    $disk = Storage::disk('public');
    abort_if(str_contains($path, '..') || str_contains($path, '\\') || ! $disk->exists($path), 404);

    return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"]);
})->where('path','.*');
