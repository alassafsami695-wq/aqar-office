<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // مشاريع قيد الإنشاء (Off-plan)
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->string('title', 191);
            $table->string('developer', 191)->nullable();
            $table->longText('description')->nullable();
            $table->foreignId('governorate_id')->constrained('governorates')->restrictOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('address', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->enum('status', ['under_construction', 'completed'])->default('under_construction');
            $table->unsignedTinyInteger('completion_percentage')->default(0);
            $table->date('delivery_date')->nullable();
            $table->decimal('price_from', 18, 2)->nullable();
            $table->enum('currency', ['USD', 'SYP'])->default('USD');
            $table->unsignedTinyInteger('down_payment_percent')->nullable();
            $table->unsignedSmallInteger('installment_months')->nullable();
            $table->text('installment_notes')->nullable();
            $table->json('features')->nullable();

            $table->string('cover_image', 255)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks')->default(0);
            $table->unsignedInteger('call_clicks')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'is_featured']);
        });

        Schema::create('project_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('path', 255);
            $table->string('thumb_path', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'sort_order']);
        });

        // جدول الأقساط لكل مشروع
        Schema::create('project_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('label', 120);
            $table->decimal('percentage', 5, 2)->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->string('due_note', 191)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_installments');
        Schema::dropIfExists('project_images');
        Schema::dropIfExists('projects');
    }
};
