<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('mfa_secret')->nullable();
            $table->unsignedBigInteger('last_otp')->default(0);
            $table->string('mfa_recovery', 64)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNotNull('mfa_secret')->exists()) {
            throw new RuntimeException('Disable office authenticators before rollback.');
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['mfa_secret', 'last_otp', 'mfa_recovery']));
    }
};
