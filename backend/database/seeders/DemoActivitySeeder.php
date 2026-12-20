<?php

namespace Database\Seeders;

use App\Enums\EventType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\AnalyticsEvent;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * بيانات تجريبية لنشاط الموقع (عملاء محتملون + أحداث تحليلية لآخر 14 يوماً) لإظهار لوحة التحكم بشكل واقعي.
 */
class DemoActivitySeeder extends Seeder
{
    public function run(): void
    {
        if (Lead::query()->exists() && AnalyticsEvent::query()->exists()) {
            return;
        }

        $properties = Property::query()->listed()->orderBy('id')->get();
        $projects = Project::query()->published()->orderBy('id')->get();
        $agent = User::query()->where('email', 'agent@aqar.test')->first();
        $admin = User::query()->where('email', 'admin@aqar.test')->first();

        // ------------------------------------------------------------
        // 1) العملاء المحتملون
        // ------------------------------------------------------------
        if (! Lead::query()->exists()) {
            $leads = [
                ['أحمد سليمان', '0933445566', 'مهتم بشقة المزة، أرجو التواصل بعد الساعة 5 مساءً لترتيب معاينة.', 'property_inquiry', 'new', 0, 1],
                ['ريم الحسن', '+971501234567', 'أقيم في دبي وأرغب بشراء شقة مفروشة في المالكي عن بُعد. هل يمكن إتمام الإجراءات عبر وكالة؟', 'property_inquiry', 'contacted', 0, 3],
                ['عمر الشعار', '0944887766', 'أبحث عن أرض سكنية 500م² في قدسيا، ما هي المخططات المتوفرة؟', 'property_inquiry', 'qualified', 2, 1],
                ['نور العلي', '0988776655', 'أرغب بمعرفة تفاصيل التقسيط في مشروع برج الياسمين.', 'project_inquiry', 'new', 2, 0],
                ['فادي مرعي', '+966551112233', 'مغترب من الرياض، مهتم بفيلا ضاحية قدسيا. متابع معي أخي في دمشق للمعاينة.', 'property_inquiry', 'contacted', 2, 9],
                ['هالة قاسم', '0955332211', 'أبحث عن شقة مفروشة للإيجار الشهري في المالكي أو أبو رمانة.', 'contact_form', 'new', 0, null],
                ['زياد النابلسي', '0932112233', 'بعثت استفساراً عن شقة الشعلان 160م²، أرجو إرسال المزيد من الصور.', 'property_inquiry', 'closed', 1, 5],
                ['محمد خير غنوم', '0966443322', 'أرغب ببيع منزلي في جرمانا والانتقال إلى شقة أصغر. كم عمولة المكتب؟', 'contact_form', 'qualified', 1, 8],
            ];

            foreach ($leads as $i => [$name, $phone, $message, $source, $status, $propIndex, $projIndex]) {
                Lead::query()->create([
                    'property_id' => $propIndex !== null ? $properties[$propIndex]->id ?? null : null,
                    'project_id' => $projIndex !== null ? $projects[$projIndex]->id ?? null : null,
                    'name' => $name,
                    'phone' => $phone,
                    'message' => $message,
                    'source' => LeadSource::from($source),
                    'status' => LeadStatus::from($status),
                    'assigned_to' => $i % 2 === 0 ? $agent?->id : $admin?->id,
                    'created_at' => now()->subHours(($i + 1) * 7)->subMinutes(13 * $i),
                    'updated_at' => now()->subHours(($i + 1) * 7)->subMinutes(13 * $i),
                ]);
            }
        }

        // ------------------------------------------------------------
        // 2) الأحداث التحليلية (مشاهدات / واتساب / اتصال / مشاركة) خلال 14 يوماً
        // ------------------------------------------------------------
        if (AnalyticsEvent::query()->exists()) {
            return;
        }

        mt_srand(20260101);

        $rows = [];
        $perProperty = [];

        foreach ($properties as $index => $property) {
            // العقارات المميزة تحصل على تفاعل أعلى
            $weight = $property->is_featured ? 3 : 1;
            $views = 0;
            $whatsapp = 0;
            $calls = 0;
            $shares = 0;

            for ($day = 13; $day >= 0; $day--) {
                $date = now()->subDays($day)->setTime(mt_rand(9, 22), mt_rand(0, 59), mt_rand(0, 59));

                // اتجاه تصاعدي خفيف نحو الأيام الأخيرة
                $base = (int) round(($weight * 3 + (13 - $day) * 0.45) * (0.5 + mt_rand(0, 100) / 100));

                for ($v = 0; $v < $base; $v++) {
                    $rows[] = ['eventable_type' => Property::class, 'eventable_id' => $property->id, 'event_type' => EventType::View->value, 'created_at' => (clone $date)->subMinutes(mt_rand(0, 400))];
                    $views++;
                }

                if (mt_rand(0, 100) < 26 * $weight) {
                    $rows[] = ['eventable_type' => Property::class, 'eventable_id' => $property->id, 'event_type' => EventType::WhatsappClick->value, 'created_at' => $date];
                    $whatsapp++;
                }

                if (mt_rand(0, 100) < 11 * $weight) {
                    $rows[] = ['eventable_type' => Property::class, 'eventable_id' => $property->id, 'event_type' => EventType::CallClick->value, 'created_at' => $date];
                    $calls++;
                }

                if (mt_rand(0, 100) < 4 * $weight) {
                    $rows[] = ['eventable_type' => Property::class, 'eventable_id' => $property->id, 'event_type' => EventType::Share->value, 'created_at' => $date];
                    $shares++;
                }
            }

            $perProperty[$property->id] = compact('views', 'whatsapp', 'calls', 'shares');
        }

        foreach ($projects as $index => $project) {
            $views = 0;
            $whatsapp = 0;

            for ($day = 13; $day >= 0; $day--) {
                $date = now()->subDays($day)->setTime(mt_rand(9, 22), mt_rand(0, 59), mt_rand(0, 59));
                $base = (int) round(($project->is_featured ? 4 : 2) * (0.5 + mt_rand(0, 100) / 100) + (13 - $day) * 0.3);

                for ($v = 0; $v < $base; $v++) {
                    $rows[] = ['eventable_type' => Project::class, 'eventable_id' => $project->id, 'event_type' => EventType::View->value, 'created_at' => (clone $date)->subMinutes(mt_rand(0, 300))];
                    $views++;
                }

                if (mt_rand(0, 100) < ($project->is_featured ? 30 : 15)) {
                    $rows[] = ['eventable_type' => Project::class, 'eventable_id' => $project->id, 'event_type' => EventType::WhatsappClick->value, 'created_at' => $date];
                    $whatsapp++;
                }
            }

            $project->updateQuietly([
                'views_count' => $views,
                'whatsapp_clicks' => $whatsapp,
                'call_clicks' => (int) round($whatsapp / 3),
            ]);
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            AnalyticsEvent::query()->insert($chunk);
        }

        foreach ($perProperty as $propertyId => $stats) {
            Property::query()->whereKey($propertyId)->update([
                'views_count' => $stats['views'],
                'whatsapp_clicks' => $stats['whatsapp'],
                'call_clicks' => $stats['calls'],
                'shares_count' => $stats['shares'],
            ]);
        }
    }
}
