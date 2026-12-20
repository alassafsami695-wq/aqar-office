<?php

namespace Database\Seeders;

use App\Support\Settings;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // إعدادات افتراضية لهوية المكتب (قابلة للتعديل بالكامل من لوحة التحكم)
        Settings::setMany(Settings::DEFAULTS);
    }
}
