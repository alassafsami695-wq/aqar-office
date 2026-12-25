<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'users' => ['email'], 'settings' => ['key'], 'governorates' => ['slug'], 'areas' => [],
        'property_types' => ['slug'], 'properties' => ['code', 'slug'], 'property_media' => [],
        'projects' => ['slug'], 'project_images' => [], 'project_installments' => [],
        'testimonials' => [], 'leads' => [], 'analytics_events' => [], 'vehicle_brands' => ['slug'],
        'vehicle_models' => ['slug'], 'vehicles' => ['code', 'slug'], 'vehicle_media' => [],
    ];

    public function up(): void
    {
        if (! config('platform.shared') || DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('Shared MySQL only.');
        }
        foreach (array_merge(['operators', 'agencies', 'orders', 'activity'], array_keys(self::TABLES)) as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Missing existing table: $table. Import the registry and office schema first.");
            }
        }
        $owner = filter_var(config('platform.existing_office'), FILTER_VALIDATE_INT);
        $assigned = $owner && DB::table('agencies')->where('id', $owner)->exists();
        foreach (self::TABLES as $table => $keys) {
            if (! $assigned && ! Schema::hasColumn($table, 'office_id') && DB::table($table)->exists()) {
                throw new RuntimeException('Set EXISTING_OFFICE_ID to the verified owner of the imported rows.');
            }
        }
        // MySQL DDL auto-commits. Each ALTER is atomic and can be skipped on retry.
        foreach (self::TABLES as $table => $keys) {
            if (! Schema::hasColumn($table, 'office_id')) {
                $default = $assigned ? ' DEFAULT '.(int) $owner : '';
                $changes = ["ADD office_id BIGINT UNSIGNED NOT NULL$default",
                    "ADD CONSTRAINT {$table}_office_fk FOREIGN KEY (office_id) REFERENCES agencies(id)"];
                foreach ($keys as $key) {
                    $changes[] = $table === 'settings' ? 'DROP PRIMARY KEY' : "DROP INDEX {$table}_{$key}_unique";
                    $index = $table === 'settings' ? 'PRIMARY KEY' : "UNIQUE INDEX {$table}_office_{$key}";
                    $changes[] = "ADD $index (office_id, \x60$key\x60)";
                }
                DB::statement("ALTER TABLE $table ".implode(', ', $changes));
            }
            DB::statement("ALTER TABLE $table ALTER COLUMN office_id DROP DEFAULT");
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-cutover backup. Removing office keys would merge offices.');
    }
};
