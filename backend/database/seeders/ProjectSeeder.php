<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Models\Area;
use App\Models\Governorate;
use App\Models\Project;
use App\Services\ImageService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

class ProjectSeeder extends Seeder
{
    /** مسار الصور المرجعية المرفقة مع المشروع (تعمل دون اتصال بالإنترنت). */
    public static function imagePath(string $key): string
    {
        return database_path('seeders/images/'.$key.'.jpg');
    }

    /**
     * استيراد صورة مرجعية وتحويلها إلى WebP بمقاسين عبر ImageService.
     *
     * @return array{path:string,thumb_path:string,size:int,mime:string}|null
     */
    public static function importImage(ImageService $images, string $key, string $directory): ?array
    {
        $path = self::imagePath($key);

        if (! is_file($path)) {
            return null;
        }

        $file = new UploadedFile($path, basename($path), 'image/jpeg', null, true);

        return $images->storeImage($file, $directory);
    }

    public function run(): void
    {
        $images = app(ImageService::class);

        $projects = [
            [
                'title' => 'مشروع برج الياسمين السكني',
                'developer' => 'شركة الياسمين للتطوير العقاري',
                'governorate' => 'damascus',
                'area' => 'مشروع دمر',
                'address' => 'مشروع دمر - الجهة الغربية - قرب حديقة الياسمين',
                'latitude' => 33.5310,
                'longitude' => 36.2210,
                'status' => ProjectStatus::UnderConstruction,
                'completion_percentage' => 65,
                'delivery_date' => '2027-06-30',
                'price_from' => 18500,
                'currency' => 'USD',
                'down_payment_percent' => 30,
                'installment_months' => 24,
                'installment_notes' => 'تُدفع الدفعة الأولى عند توقيع العقد، والباقي على أقساط شهرية ثابتة بدون فوائد. يُفضّل حجز الشقة مبكراً لاختيار الطابق والاتجاه.',
                'features' => ['مصعد يعمل على البطارية', 'طاقة شمسية مشتركة 10 أمبير لكل شقة', 'بئر ماء خاص بالمشروع', 'موقف سيارات لكل شقة', 'حراسة على مدار الساعة', 'إكساء سوبر ديلوكس'],
                'description' => "برج سكني عصري يتألف من 12 طابقاً وأكثر من 48 شقة بمساحات متنوعة تبدأ من 95م² حتى 165م².\n\nيتميز المشروع بموقعه الهادئ وإطلالته على جبال دمشق الغربية، مع إكساء سوبر ديلوكس وتشطيبات عالية الجودة.\n\nجميع الشقق تُسلَّم بمخطط طابو أخضر لكل شقة، مع عقد بيع نظامي وإمكانية إتمام الشراء عن بُعد للمغتربين عبر وكالة قانونية غير قابلة للعزل.",
                'images' => ['building-01', 'villa-03', 'interior-01', 'interior-03', 'building-05'],
                'installments' => [
                    ['label' => 'الدفعة الأولى (عند التعاقد)', 'percentage' => 30, 'amount' => 5550, 'due_note' => 'عند توقيع العقد'],
                    ['label' => 'الدفعة الثانية', 'percentage' => 20, 'amount' => 3700, 'due_note' => 'عند الهيكل الإنشائي'],
                    ['label' => 'الدفعة الثالثة', 'percentage' => 20, 'amount' => 3700, 'due_note' => 'عند الإكساء الداخلي'],
                    ['label' => 'أقساط شهرية', 'percentage' => 20, 'amount' => 3700, 'due_note' => 'على مدى 24 شهراً (حوالي 154$ شهرياً)'],
                    ['label' => 'الدفعة الأخيرة (عند التسليم)', 'percentage' => 10, 'amount' => 1850, 'due_note' => 'عند استلام الشقة والمفاتيح'],
                ],
                'is_featured' => true,
            ],
            [
                'title' => 'مشروع ضاحية الوردة السكنية',
                'developer' => 'مجموعة الشام للاستثمار العقاري',
                'governorate' => 'rif-dimashq',
                'area' => 'ضاحية قدسيا',
                'address' => 'ضاحية قدسيا - المنطقة الحديثة - طريق الوردة',
                'latitude' => 33.5435,
                'longitude' => 36.1830,
                'status' => ProjectStatus::UnderConstruction,
                'completion_percentage' => 35,
                'delivery_date' => '2028-03-01',
                'price_from' => 12000,
                'currency' => 'USD',
                'down_payment_percent' => 25,
                'installment_months' => 36,
                'installment_notes' => 'خطة سداد مرنة بدون فوائد. تُحسب الأسعار على سعر المتر في مرحلة الهيكل، وترتفع تدريجياً مع تقدم الإنشاء.',
                'features' => ['مساحات خضراء واسعة', 'ملاعب أطفال', 'طاقة شمسية', 'طابو أخضر لكل شقة', 'أقساط بدون فوائد', 'قريب من المدارس والخدمات'],
                'description' => "مجمع سكني متكامل على مساحة 12 دونماً، يتضمن 8 أبنية سكنية وحديقة مركزية واسعة.\n\nمساحات الشقق تبدأ من 80م² حتى 130م²، بتوزيع عصري وإطلالات مفتوحة.\n\nيُعد المشروع خياراً مثالياً للعائلات الشابة والمغتربين الراغبين بالاستثمار العقاري في ريف دمشق مع إمكانية التقسيط حتى 36 شهراً.",
                'images' => ['building-02', 'house-08', 'interior-04', 'interior-10', 'land-01'],
                'installments' => [
                    ['label' => 'الدفعة الأولى (عند التعاقد)', 'percentage' => 25, 'amount' => 3000, 'due_note' => 'عند توقيع العقد'],
                    ['label' => 'الدفعة الثانية', 'percentage' => 15, 'amount' => 1800, 'due_note' => 'بعد سنة من التعاقد'],
                    ['label' => 'أقساط شهرية', 'percentage' => 55, 'amount' => 6600, 'due_note' => '36 شهراً (حوالي 184$ شهرياً)'],
                    ['label' => 'الدفعة الأخيرة (عند التسليم)', 'percentage' => 5, 'amount' => 600, 'due_note' => 'عند استلام المفاتيح'],
                ],
                'is_featured' => true,
            ],
            [
                'title' => 'مشروع أبراج الكورنيش',
                'developer' => 'شركة الساحل للإنشاءات',
                'governorate' => 'latakia',
                'area' => 'الكورنيش',
                'address' => 'اللاذقية - شارع الكورنيش - مقابل الشاطئ الأزرق',
                'latitude' => 35.5310,
                'longitude' => 35.7790,
                'status' => ProjectStatus::UnderConstruction,
                'completion_percentage' => 85,
                'delivery_date' => '2027-02-28',
                'price_from' => 25000,
                'currency' => 'USD',
                'down_payment_percent' => 40,
                'installment_months' => 18,
                'installment_notes' => 'المشروع في المراحل الأخيرة من الإكساء. يمكن معاينة الشقق النموذجية على أرض الواقع.',
                'features' => ['إطلالة بحرية مباشرة', 'مصعد بطارية', 'مولد كهرباء احتياطي', 'مواقف سيارات تحت الأرض', 'إكساء سوبر ديلوكس', 'صالة رياضية مشتركة'],
                'description' => "أبراج سكنية وسياحية على الكورنيش البحري في اللاذقية، بإطلالة مباشرة على البحر.\n\nيتضمن المشروع شققاً بمساحات تبدأ من 110م² حتى 190م²، مع تشطيبات فاخرة وخدمات فندقية.\n\nخيار مثالي للسكن الدائم أو الاستثمار السياحي مع إمكانية إدارة العقار للإيجار بعد التسليم.",
                'images' => ['building-05', 'building-03', 'interior-07', 'interior-11', 'villa-02'],
                'installments' => [
                    ['label' => 'الدفعة الأولى (عند التعاقد)', 'percentage' => 40, 'amount' => 10000, 'due_note' => 'عند توقيع العقد'],
                    ['label' => 'الدفعة الثانية', 'percentage' => 30, 'amount' => 7500, 'due_note' => 'عند تسليم الإكساء'],
                    ['label' => 'أقساط شهرية', 'percentage' => 20, 'amount' => 5000, 'due_note' => '18 شهراً'],
                    ['label' => 'الدفعة الأخيرة (عند التسليم)', 'percentage' => 10, 'amount' => 2500, 'due_note' => 'عند استلام المفاتيح'],
                ],
                'is_featured' => false,
            ],
            [
                'title' => 'مشروع حي الزهراء السكني',
                'developer' => 'شركة الشهباء للتطوير العقاري',
                'governorate' => 'aleppo',
                'area' => 'الشهباء',
                'address' => 'حلب - حي الشهباء - قرب الدوار الرئيسي',
                'latitude' => 36.2350,
                'longitude' => 37.1120,
                'status' => ProjectStatus::Completed,
                'completion_percentage' => 100,
                'delivery_date' => '2026-09-01',
                'price_from' => null,
                'currency' => 'USD',
                'down_payment_percent' => null,
                'installment_months' => null,
                'installment_notes' => 'تم التسليم بالكامل. بقيت شقق محدودة للبيع بالسعر الفوري أو بالتقسيط حسب الاتفاق.',
                'features' => ['مشروع مكتمل ومُسلَّم', 'طابو أخضر', 'طاقة شمسية', 'بئر ماء', 'مواقف سيارات', 'حديقة داخلية'],
                'description' => "مشروع سكني مكتمل ومُسلَّم في حي الشهباء بحلب، يتألف من 4 أبنية سكنية بمساحات شقق تتراوح بين 90م² و140م².\n\nأُنجز المشروع بالكامل وفق المواصفات المتفق عليها، وتم تسليم جميع الشقق لأصحابها.\n\nتبقى مجموعة محدودة من الشقق متاحة للراغبين بالشراء المباشر أو التقسيط. تواصل معنا لمعرفة الأسعار والأقساط.",
                'images' => ['building-04', 'house-06', 'interior-12', 'interior-02'],
                'installments' => [
                    ['label' => 'الدفعة الأولى', 'percentage' => 50, 'amount' => null, 'due_note' => 'عند التعاقد'],
                    ['label' => 'الدفعة الثانية', 'percentage' => 25, 'amount' => null, 'due_note' => 'بعد 6 أشهر'],
                    ['label' => 'الدفعة الأخيرة', 'percentage' => 25, 'amount' => null, 'due_note' => 'عند التسليم'],
                ],
                'is_featured' => false,
            ],
        ];

        foreach ($projects as $data) {
            $governorate = Governorate::query()->where('slug', $data['governorate'])->firstOrFail();
            $area = Area::query()
                ->where('governorate_id', $governorate->id)
                ->where('name_ar', $data['area'])
                ->first();

            $project = Project::query()->firstOrCreate(
                ['title' => $data['title']],
                [
                    'developer' => $data['developer'],
                    'description' => $data['description'],
                    'governorate_id' => $governorate->id,
                    'area_id' => $area?->id,
                    'address' => $data['address'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'status' => $data['status'],
                    'completion_percentage' => $data['completion_percentage'],
                    'delivery_date' => $data['delivery_date'],
                    'price_from' => $data['price_from'],
                    'currency' => $data['currency'],
                    'down_payment_percent' => $data['down_payment_percent'],
                    'installment_months' => $data['installment_months'],
                    'installment_notes' => $data['installment_notes'],
                    'features' => $data['features'],
                    'is_featured' => $data['is_featured'],
                    'is_published' => true,
                ]
            );

            if ($project->images()->exists() || $project->installments()->exists()) {
                continue;
            }

            foreach ($data['images'] as $i => $key) {
                $stored = self::importImage($images, $key, 'projects/'.$project->id);

                if (! $stored) {
                    continue;
                }

                $project->images()->create([
                    'path' => $stored['path'],
                    'thumb_path' => $stored['thumb_path'],
                    'sort_order' => $i + 1,
                ]);

                if ($i === 0) {
                    $project->updateQuietly(['cover_image' => $stored['path']]);
                }
            }

            foreach ($data['installments'] as $i => $row) {
                $project->installments()->create($row + ['sort_order' => $i + 1]);
            }
        }
    }
}
