<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('slug', 191)->unique();
            $table->string('title', 191);
            $table->longText('description')->nullable();

            $table->foreignId('vehicle_brand_id')->constrained('vehicle_brands')->restrictOnDelete();
            $table->foreignId('vehicle_model_id')->nullable()->constrained('vehicle_models')->nullOnDelete();
            $table->unsignedSmallInteger('year')->nullable();

            // جديد / مستعمل
            $table->enum('condition', ['new', 'used'])->default('used');
            $table->enum('status', ['available', 'reserved', 'sold'])->default('available');

            // السعر كاش فقط (اختياري: NULL تعني «السعر عند التواصل»)
            $table->decimal('price', 18, 2)->nullable();
            $table->enum('currency', ['USD', 'SYP'])->default('USD');
            $table->boolean('negotiable')->default(false);

            $table->unsignedInteger('mileage')->nullable();
            $table->enum('transmission', ['automatic', 'manual'])->nullable();
            $table->enum('fuel_type', ['gasoline', 'diesel', 'hybrid', 'electric'])->nullable();
            $table->enum('body_type', ['sedan', 'suv', 'hatchback', 'pickup', 'van', 'coupe', 'convertible', 'wagon', 'truck', 'other'])->nullable();
            $table->unsignedSmallInteger('engine_capacity')->nullable();
            $table->string('color', 60)->nullable();

            $table->foreignId('governorate_id')->nullable()->constrained('governorates')->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('address', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            // أرشفة السيارات المباعة لعرضها في أرشيف «سيارات مُباعة»
            $table->boolean('is_archived')->default(false);

            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks')->default(0);
            $table->unsignedInteger('call_clicks')->default(0);
            $table->unsignedInteger('shares_count')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'status', 'is_archived']);
            $table->index(['vehicle_brand_id', 'vehicle_model_id']);
            $table->index(['governorate_id', 'area_id']);
            $table->index(['condition', 'status']);
            $table->index('price');
            $table->index('year');
            $table->index('mileage');
            $table->index('body_type');
            $table->index('fuel_type');
            $table->index('transmission');
            $table->index('is_featured');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
