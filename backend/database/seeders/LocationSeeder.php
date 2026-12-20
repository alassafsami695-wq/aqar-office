<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Governorate;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['دمشق', 'Damascus', 'damascus', 33.5138, 36.2765, [
                ['المزة', 'Al Mazzeh'],
                ['أبو رمانة', 'Abu Rummaneh'],
                ['المالكي', 'Al Maliki'],
                ['كفرسوسة', 'Kafr Sousa'],
                ['الشعلان', 'Al Shaalan'],
                ['المهاجرين', 'Al Muhajireen'],
                ['مشروع دمر', 'Mashrou Dummar'],
                ['ركن الدين', 'Rukn Al Din'],
                ['مساكن برزة', 'Barzeh Residences'],
                ['باب توما', 'Bab Touma'],
                ['الميدان', 'Al Midan'],
                ['الشاغور', 'Al Shaghour'],
                ['جوبر', 'Jobar'],
                ['التضامن', 'Al Tadamon'],
            ]],
            ['ريف دمشق', 'Rif Dimashq', 'rif-dimashq', 33.5167, 36.9544, [
                ['جرمانا', 'Jaramana'],
                ['داريا', 'Darayya'],
                ['قدسيا', 'Qudsaya'],
                ['ضاحية قدسيا', 'Dahiyat Qudsaya'],
                ['التل', 'Al Tal'],
                ['دوما', 'Douma'],
                ['حرستا', 'Harasta'],
                ['عربين', 'Arbin'],
                ['صحنايا', 'Sahnaya'],
                ['قطنا', 'Qatana'],
                ['الزبداني', 'Al Zabadani'],
                ['بلودان', 'Bloudan'],
                ['السيدة زينب', 'Sayyida Zeinab'],
                ['سبينة', 'Sbeineh'],
                ['الكسوة', 'Al Kiswah'],
                ['جديدة عرطوز', 'Jdeidat Artouz'],
                ['يعفور', 'Yafour'],
                ['معضمية الشام', 'Moadamyeh'],
            ]],
            ['حلب', 'Aleppo', 'aleppo', 36.2021, 37.1343, [
                ['الفرقان', 'Al Furqan'],
                ['الشهباء', 'Al Shahba'],
                ['الحمدانية', 'Al Hamdaniyah'],
                ['السريان', 'Al Suryan'],
                ['العزيزية', 'Al Aziziyeh'],
                ['الجميلية', 'Al Jamiliyeh'],
                ['حلب الجديدة', 'New Aleppo'],
                ['سيف الدولة', 'Saif Al Dawla'],
                ['الميدان', 'Al Midan'],
                ['كرم دعدع', 'Karam Dada'],
            ]],
            ['حمص', 'Homs', 'homs', 34.7324, 36.7137, [
                ['الوعر', 'Al Waer'],
                ['الزهراء', 'Al Zahraa'],
                ['الغوطة', 'Al Ghouta'],
                ['الإنشاءات', 'Al Inshaat'],
                ['الخالدية', 'Al Khalidiya'],
                ['عكرمة', 'Akrama'],
                ['الريان', 'Al Rayyan'],
                ['بابا عمرو', 'Baba Amr'],
            ]],
            ['حماة', 'Hama', 'hama', 35.1318, 36.7578, [
                ['الحضرة', 'Al Hadara'],
                ['الشريعة', 'Al Sharia'],
                ['كازو', 'Kazou'],
                ['الزراعة', 'Al Zeraa'],
                ['طريق حلب', 'Tariq Halab'],
                ['الجراجمة', 'Al Jarajmeh'],
            ]],
            ['اللاذقية', 'Latakia', 'latakia', 35.5196, 35.7915, [
                ['الكورنيش', 'Corniche'],
                ['الزراعة', 'Latakia Al Zeraa'],
                ['الشاطئ الأزرق', 'Blue Beach'],
                ['مشروع الصليبة', 'Al Saliba Project'],
                ['الرمل الجنوبي', 'South Raml'],
                ['سقوبين', 'Sqoubin'],
            ]],
            ['طرطوس', 'Tartus', 'tartus', 34.8890, 35.8866, [
                ['الكورنيش', 'Tartus Corniche'],
                ['الميناء', 'Al Mina'],
                ['ضاحية الخليج', 'Dahiyat Al Khalij'],
                ['الشيخ سعد', 'Sheikh Saad'],
                ['المدينة الرياضية', 'Sports City'],
            ]],
            ['إدلب', 'Idlib', 'idlib', 35.9304, 36.6339, [
                ['القصور', 'Al Qusour'],
                ['الضاهرية', 'Al Daheriyah'],
                ['وسط المدينة', 'Idlib City Center'],
            ]],
            ['دير الزور', 'Deir ez-Zor', 'deir-ez-zor', 35.3359, 40.1408, [
                ['الجورة', 'Al Joura'],
                ['العرضي', 'Al Ordi'],
                ['الطحطوح', 'Al Tahtouh'],
                ['الرشدية', 'Al Rashdiya'],
            ]],
            ['الرقة', 'Ar-Raqqah', 'ar-raqqah', 35.9594, 39.0100, [
                ['المشلب', 'Al Mashlab'],
                ['الدرعية', 'Al Dariya'],
                ['حطين', 'Hitteen'],
            ]],
            ['الحسكة', 'Al-Hasakah', 'al-hasakah', 36.5024, 40.7477, [
                ['النشوة', 'Al Nashwa'],
                ['غويران', 'Gweiran'],
                ['تل حجر', 'Tal Hajar'],
                ['وسط المدينة', 'Hasakah City Center'],
            ]],
            ['درعا', 'Daraa', 'daraa', 32.6189, 36.1021, [
                ['درعا البلد', 'Daraa Al Balad'],
                ['طريق السد', 'Al Sadd Road'],
                ['وسط المدينة', 'Daraa City Center'],
            ]],
            ['السويداء', 'As-Suwayda', 'as-suwayda', 32.7094, 36.5694, [
                ['وسط المدينة', 'Suwayda City Center'],
                ['الحي الشرقي', 'East Neighborhood'],
                ['المشنف', 'Al Mushannaf'],
            ]],
            ['القنيطرة', 'Quneitra', 'quneitra', 33.1263, 35.8244, [
                ['مدينة البعث', 'Baath City'],
                ['خان أرنبة', 'Khan Arnabah'],
                ['جبا', 'Jaba'],
            ]],
        ];

        foreach ($data as $i => [$nameAr, $nameEn, $slug, $lat, $lng, $areas]) {
            $governorate = Governorate::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name_ar' => $nameAr,
                    'name_en' => $nameEn,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );

            foreach ($areas as $j => [$areaAr, $areaEn]) {
                Area::query()->firstOrCreate(
                    ['governorate_id' => $governorate->id, 'name_ar' => $areaAr],
                    [
                        'name_en' => $areaEn,
                        'is_active' => true,
                        'sort_order' => $j + 1,
                    ]
                );
            }
        }
    }
}
