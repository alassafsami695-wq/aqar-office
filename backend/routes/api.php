<?php

use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\TestimonialController;
use App\Http\Controllers\Api\V1\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
| واجهة RESTful عامة للواجهة الأمامية (Next.js).
| جميع المسارات هنا للقراءة العامة + تتبع الأحداث + إرسال العملاء المحتملين.
*/

Route::prefix('v1')->group(function () {
    // بيانات الموقع: الإعدادات + خيارات الفلاتر + الإحصائيات
    Route::get('site', [SiteController::class, 'index']);

    // آراء العملاء
    Route::get('testimonials', [TestimonialController::class, 'index']);

    // بيانات خريطة الموقع
    Route::get('sitemap-data', [SitemapController::class, 'index']);

    // العقارات
    Route::get('properties', [PropertyController::class, 'index'])->middleware('throttle:120,1,read');
    Route::get('properties/{code}', [PropertyController::class, 'show'])->middleware('throttle:120,1,read');
    Route::post('properties/{code}/events', [PropertyController::class, 'event'])->middleware('throttle:90,1,events');

    // المشاريع قيد الإنشاء (Off-plan)
    Route::get('projects', [ProjectController::class, 'index'])->middleware('throttle:120,1,read');
    Route::get('projects/{slug}', [ProjectController::class, 'show'])->middleware('throttle:120,1,read');
    Route::post('projects/{slug}/events', [ProjectController::class, 'event'])->middleware('throttle:90,1,events');

    // السيارات للبيع (جديد ومستعمل — كاش فقط)
    Route::get('vehicles', [VehicleController::class, 'index'])->middleware('throttle:120,1,read');
    Route::get('vehicles/{code}', [VehicleController::class, 'show'])->middleware('throttle:120,1,read');
    Route::post('vehicles/{code}/events', [VehicleController::class, 'event'])->middleware('throttle:90,1,events');

    // العملاء المحتملون (نماذج التواصل)
    Route::post('leads', [LeadController::class, 'store'])->middleware('throttle:10,1,leads');
});
