<?php

namespace App\Filament\Widgets;

use App\Enums\EventType;
use App\Enums\LeadStatus;
use App\Enums\ProjectStatus;
use App\Enums\PropertyStatus;
use App\Models\AnalyticsEvent;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use App\Support\Settings;
use Filament\Support\Colors\Color;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class StatsOverview extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        [$primary, $accent] = $this->brandColors();

        // لوحة ألوان مشتقة من هوية المكتب (الأساسي + الثانوي) لبطاقات الإحصائيات
        $palettes = [
            1 => Color::hex($primary),
            2 => Color::hex($this->mix($accent, '#000000', 0.28)),
            3 => Color::hex($this->mix($primary, '#ffffff', 0.42)),
            4 => Color::hex($this->mix($primary, $accent, 0.55)),
        ];

        $now = now();
        $days = collect(range(13, 0))->map(fn (int $i) => $now->copy()->subDays($i)->toDateString())->values();
        $windowStart = $now->copy()->subDays(13)->startOfDay();

        // أحداث الموقع اليومية لآخر 14 يوماً (مشاهدات / واتساب / اتصال) لكل نوع محتوى
        $eventRows = AnalyticsEvent::query()
            ->toBase()
            ->where('created_at', '>=', $windowStart)
            ->selectRaw('DATE(created_at) as d, eventable_type, event_type, COUNT(*) as c')
            ->groupBy('d', 'eventable_type', 'event_type')
            ->get();

        $eventSeries = function (string $eventType, string $eventableType) use ($eventRows, $days): array {
            $byDay = [];

            foreach ($eventRows as $row) {
                if ($row->event_type !== $eventType || $row->eventable_type !== $eventableType) {
                    continue;
                }

                $byDay[$row->d] = ($byDay[$row->d] ?? 0) + (int) $row->c;
            }

            return $this->summarize($byDay, $days);
        };

        // السلاسل الزمنية للعناصر المُنشأة خلال آخر 14 يوماً
        $createdSeries = function (string $modelClass, ?callable $scope = null) use ($days, $windowStart): array {
            $query = $modelClass::query()
                ->where('created_at', '>=', $windowStart);

            if ($scope !== null) {
                $scope($query);
            }

            $byDay = $query
                ->toBase()
                ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
                ->groupBy('d')
                ->pluck('c', 'd')
                ->map(fn ($count) => (int) $count)
                ->all();

            return $this->summarize($byDay, $days);
        };

        $propertyType = (new Property)->getMorphClass();
        $projectType = (new Project)->getMorphClass();

        $listedQuery = Property::query()->listed();
        $listedTotal = (clone $listedQuery)->count();
        $availableCount = (clone $listedQuery)->where('status', PropertyStatus::Available)->count();
        $reservedCount = (clone $listedQuery)->where('status', PropertyStatus::Reserved)->count();

        $soldTotal = Property::query()->where('status', PropertyStatus::Sold)->count();
        $soldArchived = Property::query()->archivedSold()->count();

        $newLeads = Lead::query()->where('status', LeadStatus::New)->count();
        $totalLeads = Lead::query()->count();

        $publishedProjects = Project::query()->published()->count();
        $underConstructionProjects = Project::query()->published()->where('status', ProjectStatus::UnderConstruction)->count();
        $completedProjects = Project::query()->published()->where('status', ProjectStatus::Completed)->count();

        $totalPropertyViews = (int) Property::query()->sum('views_count');
        $totalPropertyWhatsapp = (int) Property::query()->sum('whatsapp_clicks');
        $totalPropertyCalls = (int) Property::query()->sum('call_clicks');
        $totalProjectWhatsapp = (int) Project::query()->sum('whatsapp_clicks');
        $totalProjectViews = (int) Project::query()->sum('views_count');

        return [
            $this->makeStat(
                'العقارات المعروضة',
                $listedTotal,
                $createdSeries(Property::class, fn ($query) => $query->listed()),
                $palettes[1],
                1,
                'heroicon-m-building-office-2',
                'متاح '.number_format($availableCount).' • محجوز '.number_format($reservedCount),
            ),

            $this->makeStat(
                'عقارات مباعة',
                $soldTotal,
                $createdSeries(Property::class, fn ($query) => $query->where('status', PropertyStatus::Sold)),
                $palettes[2],
                2,
                'heroicon-m-banknotes',
                'منها '.number_format($soldArchived).' في أرشيف المبيعات',
            ),

            $this->makeStat(
                'إجمالي المشاهدات',
                $totalPropertyViews,
                $eventSeries(EventType::View->value, $propertyType),
                $palettes[3],
                3,
                'heroicon-m-eye',
                'مشاهدات صفحات العقارات',
            ),

            $this->makeStat(
                'نقرات واتساب',
                $totalPropertyWhatsapp,
                $eventSeries(EventType::WhatsappClick->value, $propertyType),
                $palettes[1],
                1,
                'heroicon-m-chat-bubble-left-right',
                'تواصل مباشر من صفحات العقارات',
            ),

            $this->makeStat(
                'نقرات الاتصال',
                $totalPropertyCalls,
                $eventSeries(EventType::CallClick->value, $propertyType),
                $palettes[4],
                4,
                'heroicon-m-phone',
                'نقرات زر الاتصال الهاتفي',
            ),

            $this->makeStat(
                'عملاء محتملون جدد',
                $newLeads,
                $createdSeries(Lead::class),
                $palettes[2],
                2,
                'heroicon-m-user-group',
                'إجمالي العملاء: '.number_format($totalLeads),
            ),

            $this->makeStat(
                'المشاريع المنشورة',
                $publishedProjects,
                $createdSeries(Project::class, fn ($query) => $query->published()),
                $palettes[3],
                3,
                'heroicon-m-building-library',
                'قيد الإنشاء '.number_format($underConstructionProjects).' • مكتمل '.number_format($completedProjects),
            ),

            $this->makeStat(
                'نقرات واتساب للمشاريع',
                $totalProjectWhatsapp,
                $eventSeries(EventType::WhatsappClick->value, $projectType),
                $palettes[4],
                4,
                'heroicon-m-chat-bubble-oval-left',
                'مشاهدات المشاريع: '.number_format($totalProjectViews),
            ),
        ];
    }

    /**
     * @param  array{0: array<int>, 1: int, 2: int}  $series
     * @param  array<int|string, string>  $palette
     */
    private function makeStat(
        string $label,
        int $value,
        array $series,
        array $palette,
        int $tone,
        string $icon,
        string $note,
    ): Stat {
        [$sparkline, $currentWeek, $previousWeek] = $series;

        return Stat::make($label, number_format($value))
            ->icon($icon)
            ->color($palette)
            ->chart($sparkline)
            ->chartColor($palette)
            ->extraAttributes(['class' => 'aq-stat aq-stat--'.$tone])
            ->description($this->describe($this->trend($currentWeek, $previousWeek), $note));
    }

    /**
     * @param  array<string, int>  $byDay
     * @param  Collection<int, string>  $days
     * @return array{0: array<int>, 1: int, 2: int}
     */
    private function summarize(array $byDay, Collection $days): array
    {
        $sparkline = $days->map(fn (string $day) => (int) ($byDay[$day] ?? 0))->values()->all();

        // آخر 7 أيام (بما فيها اليوم) مقابل الـ 7 أيام التي سبقتها
        $currentWeek = (int) array_sum(array_slice($sparkline, 7));
        $previousWeek = (int) array_sum(array_slice($sparkline, 0, 7));

        return [$sparkline, $currentWeek, $previousWeek];
    }

    /**
     * @return array{dir: string, label: string}
     */
    private function trend(int $current, int $previous): array
    {
        if ($previous === 0) {
            if ($current === 0) {
                return ['dir' => 'flat', 'label' => 'بدون تغيير'];
            }

            return ['dir' => 'up', 'label' => '+'.number_format($current)];
        }

        $percent = (int) round((($current - $previous) / $previous) * 100);

        if ($percent === 0) {
            return ['dir' => 'flat', 'label' => '0%'];
        }

        return [
            'dir' => $percent > 0 ? 'up' : 'down',
            'label' => ($percent > 0 ? '+' : '−').number_format(abs($percent)).'%',
        ];
    }

    /**
     * @param  array{dir: string, label: string}  $trend
     */
    private function describe(array $trend, string $note): HtmlString
    {
        $indicator = match ($trend['dir']) {
            'up' => '▲',
            'down' => '▼',
            default => '•',
        };

        $html = '<span class="aq-stat-meta">'
            .'<span class="aq-trend aq-trend--'.$trend['dir'].'" dir="ltr" title="مقارنة بآخر 7 أيام">'.$indicator.' '.e($trend['label']).'</span>'
            .'<span class="aq-stat-note">'.e($note).'</span>'
            .'</span>';

        return new HtmlString($html);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function brandColors(): array
    {
        $normalize = static function (mixed $value, string $fallback): string {
            $value = trim((string) $value);

            return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? strtolower($value) : $fallback;
        };

        return [
            $normalize(Settings::get('primary_color', '#0b5d4e'), '#0b5d4e'),
            $normalize(Settings::get('accent_color', '#c8963e'), '#c8963e'),
        ];
    }

    private function mix(string $a, string $b, float $weight): string
    {
        $toRgb = static function (string $hex): array {
            $hex = ltrim($hex, '#');

            return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        };

        [$ar, $ag, $ab] = $toRgb($a);
        [$br, $bg, $bb] = $toRgb($b);

        return sprintf(
            '#%02x%02x%02x',
            (int) round($ar * (1 - $weight) + $br * $weight),
            (int) round($ag * (1 - $weight) + $bg * $weight),
            (int) round($ab * (1 - $weight) + $bb * $weight),
        );
    }
}
