<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', fn (Blueprint $table) => $table->boolean('is_rented')->default(false));
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('listing_type', 8)->default('sale');
            $table->string('rent_period', 8)->nullable();
            $table->unsignedInteger('min_rental_duration')->nullable();
            $table->decimal('deposit_amount', 18, 2)->nullable();
            $table->unsignedInteger('mileage_limit')->nullable();
            $table->boolean('is_rented')->default(false);
            $table->index(['listing_type', 'rent_period', 'is_published']);
        });
    }

    public function down(): void
    {
        if (DB::table('properties')->where('is_rented', true)->exists() || DB::table('vehicles')->where('listing_type', 'rent')->exists()) {
            throw new RuntimeException('Resolve rental listings before removing rental fields.');
        }
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn('is_rented'));
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['listing_type', 'rent_period', 'is_published']);
            $table->dropColumn(['listing_type', 'rent_period', 'min_rental_duration', 'deposit_amount', 'mileage_limit', 'is_rented']);
        });
    }
};
