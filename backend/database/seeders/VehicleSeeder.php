<?php

namespace Database\Seeders;

use App\Enums\BodyType;
use App\Enums\Currency;
use App\Enums\FuelType;
use App\Enums\MediaType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Models\Area;
use App\Models\Governorate;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Services\ImageService;
use Illuminate\Database\Seeder;

/**
 * سيارات تجريبية للبيع (جديد ومستعمل — كاش فقط) مع صورها.
 */
class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $images = app(ImageService::class);
        $governorates = Governorate::query()->pluck('id', 'slug');
        $brands = VehicleBrand::query()->pluck('id', 'slug');

        $areaId = function (string $govSlug, string $areaName) use ($governorates): ?int {
            $govId = $governorates[$govSlug] ?? null;

            return $govId
                ? Area::query()->where('governorate_id', $govId)->where('name_ar', $areaName)->value('id')
                : null;
        };

        $vehicles = [
            [
                'title' => 'تويوتا كورولا 2022 فل كامل',
                'brand' => 'toyota',
                'model' => 'كورولا',
                'year' => 2022,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Available,
                'price' => 21500,
                'currency' => Currency::USD,
                'negotiable' => true,
                'mileage' => 38000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Sedan,
                'engine_capacity' => 1800,
                'color' => 'أبيض لؤلؤي',
                'governorate' => 'damascus',
                'area' => 'المزة',
                'address' => 'المزة - أوتوستراد المزة - قرب مشفى المواساة',
                'description' => "تويوتا كورولا موديل 2022، فل كامل، صيانة دورية بالوكالة، ممشى 38,000 كم فقط.\n\nالسيارة بحالة الوكالة، جير أوتوماتيك CVT، مكيف أوتوماتيك، شاشة أصلية مع كاميرا خلفية، حساسات، بصمة، شاشة عدادات.\n\nالبيع كاش فقط، السعر قابل للتفاوض البسيط لجدّي الشراء، والملكية جاهزة للنقل الفوري.",
                'featured' => true,
                'images' => ['car-01', 'car-02', 'car-03'],
            ],
            [
                'title' => 'هيونداي إلنترا 2024 جديدة',
                'brand' => 'hyundai',
                'model' => 'إلنترا',
                'year' => 2024,
                'condition' => VehicleCondition::New,
                'status' => VehicleStatus::Available,
                'price' => 24500,
                'currency' => Currency::USD,
                'negotiable' => false,
                'mileage' => 0,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Sedan,
                'engine_capacity' => 1600,
                'color' => 'رمادي معدني',
                'governorate' => 'damascus',
                'area' => 'أبو رمانة',
                'address' => 'أبو رمانة - شارع الجلاء',
                'description' => "هيونداي إلنترا موديل 2024، صفر، جديدة لم تُستخدم، لون رمادي معدني.\n\nمواصفات كاملة: جير أوتوماتيك، فتحة سقف، بصمة، شاشة، كاميرا، جنوط ألمنيوم، إضاءة LED.\n\nمتوفرة بعدّة ألوان، يمكن المعاينة وتسليم السيارة خلال 24 ساعة. الدفع كاش فقط.",
                'featured' => true,
                'images' => ['car-02', 'car-06', 'car-07'],
            ],
            [
                'title' => 'كيا سبورتاج 2023 دفع رباعي',
                'brand' => 'kia',
                'model' => 'سبورتاج',
                'year' => 2023,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Reserved,
                'price' => 29500,
                'currency' => Currency::USD,
                'negotiable' => false,
                'mileage' => 22000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Suv,
                'engine_capacity' => 2000,
                'color' => 'أزرق',
                'governorate' => 'aleppo',
                'area' => 'الشهباء',
                'address' => 'حي الشهباء - قرب الدوار الرئيسي',
                'description' => "كيا سبورتاج موديل 2023، دفع رباعي AWD، اللون أزرق، ممشى 22,000 كم.\n\nفل كامل: جلد، فتحة بانورامية، شاشة كبيرة، كاميرا 360، حساسات أمامية وخلفية، مثبت سرعة.\n\nالسيارة محجوزة حالياً بانتظار إتمام البيع، يمكن التواصل للاستفسار عن سيارات مشابهة متوفرة.",
                'featured' => false,
                'images' => ['car-08', 'car-03'],
            ],
            [
                'title' => 'تويوتا هايلكس 2020 ديزل',
                'brand' => 'toyota',
                'model' => 'هايلكس',
                'year' => 2020,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Available,
                'price' => 27000,
                'currency' => Currency::USD,
                'negotiable' => true,
                'mileage' => 95000,
                'transmission' => TransmissionType::Manual,
                'fuel_type' => FuelType::Diesel,
                'body_type' => BodyType::Pickup,
                'engine_capacity' => 2800,
                'color' => 'أبيض',
                'governorate' => 'homs',
                'area' => 'الوعر',
                'address' => 'حي الوعر - طريق طرطوس',
                'description' => "تويوتا هايلكس موديل 2020، جير عادي، محرك ديزل 2.8، غمارتين.\n\nممشى 95,000 كم، صيانة دورية، إطارات جديدة، صندوق بحالة ممتازة.\n\nمناسبة جداً للعمل والتنقل بين المحافظات. السعر كاش وقابل للتفاوض.",
                'featured' => false,
                'images' => ['car-04', 'car-05'],
            ],
            [
                'title' => 'مرسيدس C200 موديل 2021',
                'brand' => 'mercedes-benz',
                'model' => 'الفئة C',
                'year' => 2021,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Available,
                'price' => null,
                'currency' => Currency::USD,
                'negotiable' => true,
                'mileage' => 45000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Sedan,
                'engine_capacity' => 2000,
                'color' => 'أسود',
                'governorate' => 'damascus',
                'area' => 'أبو رمانة',
                'address' => 'أبو رمانة - الشارع الرئيسي',
                'description' => "مرسيدس C200 موديل 2021، أمج W206، بحالة ممتازة جداً وممشى 45,000 كم.\n\nمواصفات راقية: جلد، شاشة كبيرة، إضاءة محيطية، شحن لاسلكي، رادار، حساسات.\n\nالسيارة متوفرة للمعاينة في دمشق. السعر عند التواصل (كاش فقط).",
                'featured' => true,
                'images' => ['car-03', 'car-06', 'car-07'],
            ],
            [
                'title' => 'شيفروليه أوبترا 2019',
                'brand' => 'chevrolet',
                'model' => 'أوبترا',
                'year' => 2019,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Available,
                'price' => 11500,
                'currency' => Currency::USD,
                'negotiable' => true,
                'mileage' => 110000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Sedan,
                'engine_capacity' => 1500,
                'color' => 'أحمر',
                'governorate' => 'rif-dimashq',
                'area' => 'جرمانا',
                'address' => 'جرمانا - الشارع العام',
                'description' => "شيفروليه أوبترا موديل 2019، جير أوتوماتيك، ممشى 110,000 كم.\n\nالسيارة نظيفة، مكيف شغال، سنترال، زجاج كهربائي، إطارات بحالة جيدة.\n\nمناسبة للاستخدام اليومي. البيع كاش فقط.",
                'featured' => false,
                'images' => ['car-05', 'car-02'],
            ],
            [
                'title' => 'هيونداي توسان 2023 جديدة (مباعة)',
                'brand' => 'hyundai',
                'model' => 'توسان',
                'year' => 2023,
                'condition' => VehicleCondition::New,
                'status' => VehicleStatus::Sold,
                'price' => 33500,
                'currency' => Currency::USD,
                'negotiable' => false,
                'mileage' => 0,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Suv,
                'engine_capacity' => 2000,
                'color' => 'أبيض',
                'governorate' => 'latakia',
                'area' => 'مشروع الصليبة',
                'address' => 'اللاذقية - مشروع الصليبة',
                'description' => "هيونداي توسان موديل 2023، جديدة بالكامل، تم بيعها للعميل وتسليمها.\n\nنعرضها ضمن أرشيف السيارات المباعة للتوثيق، ويمكن الطلب لسيارات مشابهة.\n\nالبيع كان كاش فقط.",
                'featured' => false,
                'archived' => true,
                'images' => ['car-06', 'car-01'],
            ],
            [
                'title' => 'بي إم دبليو X5 موديل 2020 (مباعة غير مؤرشفة)',
                'brand' => 'bmw',
                'model' => 'X5',
                'year' => 2020,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Sold,
                'price' => 52000,
                'currency' => Currency::USD,
                'negotiable' => false,
                'mileage' => 68000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Suv,
                'engine_capacity' => 3000,
                'color' => 'أسود',
                'governorate' => 'damascus',
                'area' => 'المزة',
                'address' => 'المزة - شارع الرئيس',
                'description' => "بي إم دبليو X5 موديل 2020 بحالة ممتازة، تم بيعها كاش.\n\nهذا الإعلان غير مؤرشف ولن يظهر في أرشيف المبيعات.",
                'featured' => false,
                'archived' => false,
                'images' => ['car-01', 'car-06'],
            ],
            [
                'title' => 'جيلي كولراي 2022',
                'brand' => 'geely',
                'model' => 'كولراي',
                'year' => 2022,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Available,
                'price' => 16500,
                'currency' => Currency::USD,
                'negotiable' => true,
                'mileage' => 31000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Suv,
                'engine_capacity' => 1500,
                'color' => 'رمادي',
                'governorate' => 'tartus',
                'area' => 'الكورنيش',
                'address' => 'طرطوس - الكورنيش البحري',
                'description' => "جيلي كولراي موديل 2022، تيربو، بحالة ممتازة، ممشى 31,000 كم.\n\nفل كامل: جلد، شاشة، كاميرا 360، سقف بانورامي، بصمة وتشغيل عن بُعد.\n\nاقتصادية بالاستهلاك وسعرها منافس. كاش فقط.",
                'featured' => false,
                'images' => ['car-02', 'car-08'],
            ],
            [
                'title' => 'تيسلا Model 3 موديل 2024 كهربائية',
                'brand' => 'tesla',
                'model' => 'Model 3',
                'year' => 2024,
                'condition' => VehicleCondition::New,
                'status' => VehicleStatus::Available,
                'price' => 42000,
                'currency' => Currency::USD,
                'negotiable' => false,
                'mileage' => 0,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Electric,
                'body_type' => BodyType::Sedan,
                'engine_capacity' => null,
                'color' => 'أبيض',
                'governorate' => 'damascus',
                'area' => 'المزة',
                'address' => 'المزة - أوتوستراد المزة',
                'description' => "تيسلا Model 3 موديل 2024، كهربائية بالكامل، جديدة صفر.\n\nمدى البطارية يصل حتى 500 كم، شحن سريع، شاشة مركزية كبيرة، قيادة ذاتية مساعدة.\n\nالبيع كاش فقط مع إمكانية الشحن المنزلي.",
                'featured' => false,
                'images' => ['car-07', 'car-03'],
            ],
            [
                'title' => 'هوندا سيفيك 2020 (مسودة)',
                'brand' => 'honda',
                'model' => 'سيفيك',
                'year' => 2020,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Available,
                'price' => 19500,
                'currency' => Currency::USD,
                'negotiable' => true,
                'mileage' => 52000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Sedan,
                'engine_capacity' => 1500,
                'color' => 'أزرق داكن',
                'governorate' => 'damascus',
                'area' => 'المزه',
                'address' => 'دمشق - المزة',
                'description' => "هوندا سيفيك موديل 2020، مسودة غير منشورة، قيد المراجعة.",
                'featured' => false,
                'published' => false,
                'images' => ['car-05'],
            ],
            [
                'title' => 'سوزوكي سويفت 2021',
                'brand' => 'suzuki',
                'model' => 'سويفت',
                'year' => 2021,
                'condition' => VehicleCondition::Used,
                'status' => VehicleStatus::Available,
                'price' => 9500,
                'currency' => Currency::USD,
                'negotiable' => true,
                'mileage' => 47000,
                'transmission' => TransmissionType::Automatic,
                'fuel_type' => FuelType::Gasoline,
                'body_type' => BodyType::Hatchback,
                'engine_capacity' => 1200,
                'color' => 'فضي',
                'governorate' => 'hama',
                'area' => 'الحضرة',
                'address' => 'حماة - حي الحضرة',
                'description' => "سوزوكي سويفت موديل 2021، هاتشباك اقتصادية، ممشى 47,000 كم.\n\nجير أوتوماتيك، مكيف، شاشة، كاميرا خلفية، صيانة منتظمة.\n\nمثالية للاستخدام اليومي داخل المدينة. البيع كاش.",
                'featured' => false,
                'images' => ['car-04', 'car-05'],
            ],
        ];

        foreach ($vehicles as $v) {
            $brandId = $brands[$v['brand']] ?? null;
            $govId = $governorates[$v['governorate']] ?? null;

            if (! $brandId || ! $govId) {
                $this->command?->warn("تم تخطي السيارة (ماركة/محافظة غير موجودة): {$v['title']}");

                continue;
            }

            $modelId = VehicleModel::query()
                ->where('vehicle_brand_id', $brandId)
                ->where('name_ar', $v['model'])
                ->value('id');

            $vehicle = Vehicle::query()->firstOrCreate(
                ['title' => $v['title']],
                [
                    'description' => $v['description'],
                    'vehicle_brand_id' => $brandId,
                    'vehicle_model_id' => $modelId,
                    'year' => $v['year'],
                    'condition' => $v['condition'],
                    'status' => $v['status'],
                    'price' => $v['price'],
                    'currency' => $v['currency'],
                    'negotiable' => $v['negotiable'],
                    'mileage' => $v['mileage'],
                    'transmission' => $v['transmission'],
                    'fuel_type' => $v['fuel_type'],
                    'body_type' => $v['body_type'],
                    'engine_capacity' => $v['engine_capacity'],
                    'color' => $v['color'],
                    'governorate_id' => $govId,
                    'area_id' => ! empty($v['area']) ? $areaId($v['governorate'], $v['area']) : null,
                    'address' => $v['address'] ?? null,
                    'is_featured' => $v['featured'] ?? false,
                    'is_published' => $v['published'] ?? true,
                    'is_archived' => $v['archived'] ?? false,
                ]
            );

            if ($vehicle->media()->exists()) {
                continue;
            }

            foreach ($v['images'] as $i => $key) {
                $stored = ProjectSeeder::importImage($images, $key, 'vehicles/'.$vehicle->id);

                if (! $stored) {
                    continue;
                }

                $vehicle->media()->create([
                    'type' => MediaType::Image,
                    'path' => $stored['path'],
                    'thumb_path' => $stored['thumb_path'],
                    'original_name' => $key.'.jpg',
                    'mime' => $stored['mime'],
                    'size' => $stored['size'],
                    'is_cover' => $i === 0,
                    'sort_order' => $i + 1,
                ]);
            }
        }
    }
}
