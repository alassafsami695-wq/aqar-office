<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class ActivityChart extends ChartWidget
{
    protected static ?string $heading = 'نشاط الموقع خلال آخر 14 يوماً (مشاهدات / نقرات واتساب / نقرات اتصال)';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn (int $i) => now()->subDays($i)->toDateString());

        $rows = AnalyticsEvent::query()
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as d, event_type, COUNT(*) as c')
            ->groupBy('d', 'event_type')
            ->get();

        $series = function (string $type) use ($days, $rows): array {
            $byDay = $rows->where('event_type', $type)->pluck('c', 'd');

            return $days->map(fn (string $day) => (int) ($byDay[$day] ?? 0))->all();
        };

        $labels = $days->map(fn (string $day) => Carbon::parse($day)->locale('ar')->translatedFormat('d M'))->all();

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'مشاهدات العقارات',
                    'data' => $series('view'),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'نقرات واتساب',
                    'data' => $series('whatsapp_click'),
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'نقرات الاتصال',
                    'data' => $series('call_click'),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
        ];
    }
}
