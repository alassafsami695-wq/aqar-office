<?php

namespace App\Filament\Widgets;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestLeads extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?string $heading = 'أحدث العملاء المحتملين';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Lead::query()->with(['property', 'project'])->latest())
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('التاريخ')->dateTime('Y-m-d H:i'),
                Tables\Columns\TextColumn::make('name')->label('العميل')->placeholder('—')->weight('bold'),
                Tables\Columns\TextColumn::make('phone')->label('الهاتف')->copyable(),
                Tables\Columns\TextColumn::make('property.code')->label('العقار')->badge()->color('gray')->placeholder('—'),
                Tables\Columns\TextColumn::make('project.title')->label('المشروع')->limit(25)->placeholder('—'),
                Tables\Columns\TextColumn::make('source')
                    ->label('المصدر')
                    ->badge()
                    ->formatStateUsing(fn (LeadSource $state) => $state->label())
                    ->color('gray'),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (LeadStatus $state) => $state->label())
                    ->color(fn (LeadStatus $state) => match ($state) {
                        LeadStatus::New => 'danger',
                        LeadStatus::Contacted => 'warning',
                        LeadStatus::Qualified => 'info',
                        LeadStatus::Closed => 'success',
                    }),
            ])
            ->emptyStateHeading('لا يوجد عملاء محتملون بعد')
            ->emptyStateDescription('ستظهر هنا أحدث الطلبات الواردة من نماذج الموقع.');
    }
}
