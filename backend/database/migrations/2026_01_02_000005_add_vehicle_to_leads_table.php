<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->after('project_id')->constrained('vehicles')->nullOnDelete();
        });

        // إضافة مصدر «استفسار عن سيارة» إلى قائمة مصادر العملاء المحتملين
        DB::statement("ALTER TABLE leads MODIFY source ENUM('contact_form', 'property_inquiry', 'project_inquiry', 'vehicle_inquiry', 'other') NOT NULL DEFAULT 'contact_form'");
    }

    public function down(): void
    {
        DB::table('leads')->where('source', 'vehicle_inquiry')->update(['source' => 'other']);
        DB::statement("ALTER TABLE leads MODIFY source ENUM('contact_form', 'property_inquiry', 'project_inquiry', 'other') NOT NULL DEFAULT 'contact_form'");

        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
        });
    }
};
