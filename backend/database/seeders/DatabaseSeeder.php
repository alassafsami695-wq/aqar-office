<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * بيانات أولية كاملة: المواقع، أنواع العقارات، الإعدادات، المستخدمون،
     * آراء العملاء، المشاريع قيد الإنشاء، العقارات، والنشاط التجريبي.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            LocationSeeder::class,
            PropertyTypeSeeder::class,
            UserSeeder::class,
            TestimonialSeeder::class,
            ProjectSeeder::class,
            PropertySeeder::class,
            VehicleBrandSeeder::class,
            VehicleSeeder::class,
            DemoActivitySeeder::class,
        ]);
    }
}
