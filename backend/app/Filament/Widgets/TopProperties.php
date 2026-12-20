<?php

namespace App\Filament\Widgets;

use App\Models\Property;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopProperties extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?string $heading = 'العقارات الأكثر مشاهدة وتفاعلاً';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Property::query()->with(['governorate', 'propertyType'])->orderByDesc('views_count')->limit(6))
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('الكود')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('title')->label('العقار')->limit(40)->weight('bold'),
                Tables\Columns\TextColumn::make('governorate.name_ar')->label('المحافظة'),
                Tables\Columns\TextColumn::make('views_count')->label('المشاهدات')->sortable()->badge()->color('info'),
                Tables\Columns\TextColumn::make('whatsapp_clicks')->label('نقرات واتساب')->badge()->color('success'),
                Tables\Columns\TextColumn::make('call_clicks')->label('نقرات الاتصال')->badge()->color('warning'),
                Tables\Columns\TextColumn::make('shares_count')->label('مشاركات')->badge()->color('gray'),
            ])
            ->emptyStateHeading('لا توجد عقارات بعد');
    }
}
