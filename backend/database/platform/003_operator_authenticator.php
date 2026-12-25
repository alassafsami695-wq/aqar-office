<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operators', function (Blueprint $table) {
            $table->text('mfa_secret')->nullable();
            $table->unsignedBigInteger('last_otp')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('operators', fn (Blueprint $table) => $table->dropColumn(['mfa_secret', 'last_otp']));
    }
};
