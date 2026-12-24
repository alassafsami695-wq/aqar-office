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
        $this->changeSource(true);
    }

    public function down(): void
    {
        DB::table('leads')->where('source', 'vehicle_inquiry')->update(['source' => 'other']);
        $this->changeSource(false);

        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
        });
    }
    private function changeSource(bool $vehicles): void
    {
        $sources = ['contact_form', 'property_inquiry', 'project_inquiry', 'other'];
        if ($vehicles) {
            array_splice($sources, 3, 0, ['vehicle_inquiry']);
        }
        Schema::table('leads', function (Blueprint $table) use ($sources) {
            $table->enum('source', $sources)->default('contact_form')->change();
        });
    }
};
