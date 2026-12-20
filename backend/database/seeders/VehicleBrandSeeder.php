<?php

namespace Database\Seeders;

use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * ماركات السيارات وموديلاتها الشائعة في السوق السوري.
 */
class VehicleBrandSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['تويوتا', 'Toyota', 'toyota', ['كورولا' => 'Corolla', 'كامري' => 'Camry', 'هايلكس' => 'Hilux', 'راف فور' => 'RAV4', 'يارس' => 'Yaris', 'لاندكروزر' => 'Land Cruiser']],
            ['هيونداي', 'Hyundai', 'hyundai', ['إلنترا' => 'Elantra', 'توسان' => 'Tucson', 'أكسنت' => 'Accent', 'سوناتا' => 'Sonata', 'ستاريا' => 'Staria']],
            ['كيا', 'Kia', 'kia', ['سيراتو' => 'Cerato', 'سبورتاج' => 'Sportage', 'K3' => 'K3', 'سورينتو' => 'Sorento', 'بيغاس' => 'Pegas']],
            ['نيسان', 'Nissan', 'nissan', ['صني' => 'Sunny', 'قشقاي' => 'Qashqai', 'إكس تريل' => 'X-Trail', 'التيما' => 'Altima']],
            ['شيفروليه', 'Chevrolet', 'chevrolet', ['أوبترا' => 'Optra', 'كروز' => 'Cruze', 'سبارك' => 'Spark', 'ترافيرس' => 'Traverse']],
            ['مرسيدس-بنز', 'Mercedes-Benz', 'mercedes-benz', ['الفئة C' => 'C-Class', 'الفئة E' => 'E-Class', 'GLC' => 'GLC', 'G-Class' => 'G-Class']],
            ['بي إم دبليو', 'BMW', 'bmw', ['الفئة الثالثة' => '3 Series', 'الفئة الخامسة' => '5 Series', 'X5' => 'X5', 'X3' => 'X3']],
            ['هوندا', 'Honda', 'honda', ['سيفيك' => 'Civic', 'أكورد' => 'Accord', 'CR-V' => 'CR-V']],
            ['ميتسوبيشي', 'Mitsubishi', 'mitsubishi', ['لانسر' => 'Lancer', 'ASX' => 'ASX', 'باجيرو' => 'Pajero']],
            ['فولكس فاجن', 'Volkswagen', 'volkswagen', ['باسات' => 'Passat', 'تيغوان' => 'Tiguan', 'جيتا' => 'Jetta']],
            ['بيجو', 'Peugeot', 'peugeot', ['301' => '301', '2008' => '2008', '3008' => '3008']],
            ['سوزوكي', 'Suzuki', 'suzuki', ['سويفت' => 'Swift', 'فيتارا' => 'Vitara', 'ديزاير' => 'Dzire']],
            ['جيلي', 'Geely', 'geely', ['إمجراند' => 'Emgrand', 'كولراي' => 'Coolray', 'أوكافانغو' => 'Okavango']],
            ['شيري', 'Chery', 'chery', ['تيجو 4' => 'Tiggo 4', 'تيجو 8' => 'Tiggo 8', 'أريزو 5' => 'Arrizo 5']],
            ['بي واي دي', 'BYD', 'byd', ['F3' => 'F3', 'Song Plus' => 'Song Plus', 'Seal' => 'Seal']],
            ['تيسلا', 'Tesla', 'tesla', ['Model 3' => 'Model 3', 'Model Y' => 'Model Y']],
        ];

        foreach ($data as $b => [$nameAr, $nameEn, $slug, $models]) {
            $brand = VehicleBrand::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name_ar' => $nameAr,
                    'name_en' => $nameEn,
                    'is_active' => true,
                    'sort_order' => $b + 1,
                ]
            );

            $m = 1;

            foreach ($models as $modelAr => $modelEn) {
                $modelSlug = Str::slug($modelEn, '-');
                $slugExists = VehicleModel::query()->where('slug', $modelSlug)->where('vehicle_brand_id', '!=', $brand->id)->exists();

                VehicleModel::query()->firstOrCreate(
                    [
                        'vehicle_brand_id' => $brand->id,
                        'name_ar' => $modelAr,
                    ],
                    [
                        'name_en' => $modelEn,
                        'slug' => $slugExists ? Str::slug($brand->slug.'-'.$modelEn, '-') : $modelSlug,
                        'is_active' => true,
                        'sort_order' => $m,
                    ]
               );

                $m++;
            }
        }
    }
}
