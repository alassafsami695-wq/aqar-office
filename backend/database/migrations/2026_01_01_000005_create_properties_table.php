<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('slug', 191)->unique();
            $table->string('title', 191);
            $table->longText('description')->nullable();

            $table->enum('listing_type', ['sale', 'rent'])->default('sale');
            $table->enum('status', ['available', 'reserved', 'sold'])->default('available');

            $table->foreignId('property_type_id')->constrained('property_types')->restrictOnDelete();
            $table->foreignId('governorate_id')->constrained('governorates')->restrictOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();

            $table->string('address', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // السعر اختياري بالكامل: NULL تعني إخفاء السعر وإظهار "السعر عند التواصل"
            $table->decimal('price', 18, 2)->nullable();
            $table->enum('currency', ['USD', 'SYP'])->default('USD');
            $table->enum('price_period', ['monthly', 'yearly'])->nullable();
            $table->enum('payment_method', ['cash', 'installment', 'both'])->default('cash');

            $table->decimal('area_sqm', 10, 2)->nullable();
            $table->unsignedSmallInteger('floor')->nullable();
            $table->unsignedSmallInteger('floors_count')->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();

            // نوع الملكية (الفراغ) — حقل إلزامي
            $table->enum('ownership_type', [
                'green_tabo', 'court_judgment', 'irrevocable_poa',
                'shares_tabo', 'housing_tabo', 'agricultural',
            ]);

            // حالة الإكساء وتفاصيل الطاقة والخدمات
            $table->enum('finishing', ['on_skeleton', 'old', 'good', 'semi_deluxe', 'super_deluxe'])->nullable();
            $table->boolean('furnished')->default(false);
            $table->enum('orientation', ['qibli', 'bahri', 'sharqi', 'gharbi'])->nullable();
            $table->enum('elevator', ['none', 'normal', 'battery'])->default('none');
            $table->boolean('has_solar')->default(false);
            $table->unsignedSmallInteger('solar_amps')->nullable();
            $table->boolean('has_water_well')->default(false);
            $table->boolean('has_mains_water')->default(false);

            // شارة الشراء عن بُعد للمغتربين
            $table->boolean('suitable_for_diaspora')->default(false);

            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            // أرشفة العقارات المباعة لإبراز نشاط المكتب (صفحة إنجازاتنا)
            $table->boolean('is_archived')->default(false);

            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks')->default(0);
            $table->unsignedInteger('call_clicks')->default(0);
            $table->unsignedInteger('shares_count')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'status', 'is_archived']);
            $table->index(['listing_type', 'status']);
            $table->index(['governorate_id', 'area_id']);
            $table->index(['property_type_id', 'listing_type']);
            $table->index('price');
            $table->index('area_sqm');
            $table->index('ownership_type');
            $table->index('is_featured');
            $table->index('suitable_for_diaspora');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
