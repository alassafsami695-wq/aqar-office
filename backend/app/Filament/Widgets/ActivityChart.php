<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Support\Settings;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class ActivityChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public ?string $filter = '14';

    protected function getType(): string
    {
        return 'line';
    }

    public function getHeading(): string | Htmlable | null
    {
        return 'نشاط الموقع خلال آخر '.$this->rangeDays().' يوماً';
    }

    public function getDescription(): string | Htmlable | null
    {
        return 'المشاهدات ونقرات واتساب والاتصال اليومية — مرّر المؤشر فوق أي نقطة لعرض التفاصيل.';
    }

    protected function getFilters(): ?array
    {
        return [
            '7' => 'آخر 7 أيام',
            '14' => 'آخر 14 يوماً',
            '30' => 'آخر 30 يوماً',
        ];
    }

    /**
     * عدد الأيام المختار من الفلتر (7 / 14 / 30) مع قيمة احتياطية آمنة.
     */
    private function rangeDays(): int
    {
        $days = (int) ($this->filter ?? 14);

        return in_array($days, [7, 14, 30], true) ? $days : 14;
    }

    protected function getData(): array
    {
        $days = $this->rangeDays();
        $start = now()->subDays($days - 1)->startOfDay();

        $dates = collect(range($days - 1, 0))->map(fn (int $i) => now()->subDays($i)->toDateString())->values();

        $rows = AnalyticsEvent::query()
            ->toBase()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as d, event_type, COUNT(*) as c')
            ->groupBy('d', 'event_type')
            ->get();

        $series = function (string $eventType) use ($dates, $rows): array {
            $byDay = $rows->where('event_type', $eventType)->pluck('c', 'd');

            return $dates->map(fn (string $day) => (int) ($byDay[$day] ?? 0))->values()->all();
        };

        $labels = $dates
            ->map(fn (string $day) => Carbon::parse($day)->locale('ar')->translatedFormat('d M'))
            ->all();

        [$primary, $accent] = $this->brandColors();

        $datasets = [
            [
                'label' => 'المشاهدات',
                // أزرق نيليّ متوسط الدرجة يقرأ بوضوح على الوضعين الفاتح والداكن
                'data' => $series('view'),
                'borderColor' => $this->mix($primary, '#8ea2ff', 0.42),
            ],
            [
                'label' => 'نقرات واتساب',
                'data' => $series('whatsapp_click'),
                'borderColor' => $this->mix($accent, '#000000', 0.30),
            ],
            [
                'label' => 'نقرات الاتصال',
                'data' => $series('call_click'),
                'borderColor' => $this->mix($primary, '#ffffff', 0.46),
            ],
        ];

        return [
            'labels' => $labels,
            'datasets' => array_map(fn (array $dataset) => [
                ...$dataset,
                'backgroundColor' => $this->rgba($dataset['borderColor'], 0.10),
                'pointBackgroundColor' => $dataset['borderColor'],
                'pointHoverBackgroundColor' => $dataset['borderColor'],
                'pointHoverBorderColor' => '#ffffff',
                'pointRadius' => 0,
                'pointHoverRadius' => 5,
                'pointHoverBorderWidth' => 2,
                'borderWidth' => 2.5,
                'fill' => true,
                'tension' => 0.4,
            ], $datasets),
        ];
    }

    protected function getOptions(): array
    {
        $axisColor = '#77839a';

        return [
            'maintainAspectRatio' => false,
            'responsive' => true,
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'layout' => [
                'padding' => ['top' => 6, 'right' => 6, 'left' => 6, 'bottom' => 0],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'rtl' => true,
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'boxWidth' => 8,
                        'boxHeight' => 8,
                        'padding' => 20,
                        'color' => $axisColor,
                        'font' => ['family' => 'Cairo', 'size' => 12, 'weight' => '600'],
                    ],
                ],
                'tooltip' => [
                    'rtl' => true,
                    'textDirection' => 'rtl',
                    'backgroundColor' => 'rgba(17, 25, 40, 0.94)',
                    'padding' => 12,
                    'cornerRadius' => 10,
                    'usePointStyle' => true,
                    'titleFont' => ['family' => 'Cairo', 'size' => 12, 'weight' => '700'],
                    'bodyFont' => ['family' => 'Cairo', 'size' => 12],
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                    'ticks' => [
                        'maxRotation' => 0,
                        'autoSkipPadding' => 14,
                        'color' => $axisColor,
                        'font' => ['family' => 'Cairo', 'size' => 11],
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                        'maxTicksLimit' => 6,
                        'color' => $axisColor,
                        'font' => ['family' => 'Cairo', 'size' => 11],
                    ],
                ],
            ],
        ];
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

    private function rgba(string $hex, float $alpha): string
    {
        $hex = ltrim($hex, '#');

        return sprintf(
            'rgba(%d, %d, %d, %s)',
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
            rtrim(rtrim(number_format($alpha, 3, '.', ''), '0'), '.'),
        );
    }
}
