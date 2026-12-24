<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operators', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('password');
        });
        Schema::create('agencies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('domain')->unique();
            $t->string('email');
            $t->string('database_name')->unique();
            $t->string('state')->default('pending');
            $t->string('plan');
            $t->date('expires')->nullable();
            $t->boolean('legacy')->default(false);
            $t->string('ticket')->nullable();
            $t->string('requested_by')->nullable();
            $t->integer('deadline')->nullable();
        });
        Schema::create('activity', function (Blueprint $t) {
            $t->id();
            $t->string('operator');
            $t->string('action');
            $t->string('domain');
            $t->decimal('amount', 14, 2)->nullable();
            $t->string('currency')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->string('domain')->primary();
            $t->string('status');
        });
    }
};
