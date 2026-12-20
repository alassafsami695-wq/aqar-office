<?php

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Enums\PropertyStatus;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $listed = Property::query()->listed();

        return [
            Stat::make('العقارات المعروضة', number_format((clone $listed)->count()))
                ->description('متاح: '.(clone $listed)->where('status', PropertyStatus::Available)->count().' — محجوز: '.(clone $listed)->where('status', PropertyStatus::Reserved)->count())
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('success'),

            Stat::make('عقارات مباعة', number_format(Property::query()->where('status', PropertyStatus::Sold)->count()))
                ->description('ضمنها '.(Property::query()->archivedSold()->count()).' في أرشيف «إنجازاتنا»')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('gray'),

            Stat::make('إجمالي المشاهدات', number_format((int) Property::query()->sum('views_count')))
                ->description('مجموع مشاهدات كل العقارات')
                ->descriptionIcon('heroicon-m-eye')
                ->color('info'),

            Stat::make('نقرات واتساب', number_format((int) Property::query()->sum('whatsapp_clicks')))
                ->description('تواصل مباشر من صفحات العقارات')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color('success'),

            Stat::make('نقرات الاتصال', number_format((int) Property::query()->sum('call_clicks')))
                ->description('نقرات زر الاتصال الهاتفي')
                ->descriptionIcon('heroicon-m-phone')
                ->color('primary'),

            Stat::make('عملاء محتملون جدد', number_format(Lead::query()->where('status', LeadStatus::New)->count()))
                ->description('إجمالي العملاء: '.Lead::query()->count())
                ->descriptionIcon('heroicon-m-user-group')
                ->color('danger'),

            Stat::make('مشاريع قيد الإنشاء', number_format(Project::query()->published()->count()))
                ->description('مشاريع معروضة في قسم المشاريع')
                ->descriptionIcon('heroicon-m-building-library')
                ->color('info'),

            Stat::make('نقرات واتساب للمشاريع', number_format((int) Project::query()->sum('whatsapp_clicks')))
                ->description('مشاهدات المشاريع: '.number_format((int) Project::query()->sum('views_count')))
                ->descriptionIcon('heroicon-m-chat-bubble-oval-left')
                ->color('warning'),
        ];
    }
}
