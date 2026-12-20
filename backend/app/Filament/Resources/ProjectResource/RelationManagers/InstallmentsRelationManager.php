<?php

namespace App\Filament\Resources\ProjectResource\RelationManagers;

use App\Models\ProjectInstallment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class InstallmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'installments';

    protected static ?string $title = 'جدول الأقساط';

    protected static ?string $modelLabel = 'قسط';

    protected static ?string $pluralModelLabel = 'الأقساط';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('label')
                    ->label('اسم الدفعة / القسط')
                    ->placeholder('مثال: الدفعة الأولى عند التعاقد')
                    ->required()
                    ->maxLength(120),

                Forms\Components\TextInput::make('percentage')
                    ->label('النسبة من السعر')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step('0.01')
                    ->suffix('%'),

                Forms\Components\TextInput::make('amount')
                    ->label('المبلغ (اختياري)')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01'),

                Forms\Components\TextInput::make('due_note')
                    ->label('موعد الاستحقاق / ملاحظة')
                    ->placeholder('مثال: عند التوقيع / كل 3 أشهر / عند التسليم')
                    ->maxLength(191),

                Forms\Components\TextInput::make('sort_order')
                    ->label('الترتيب')
                    ->numeric()
                    ->integer()
                    ->default(0),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('label')
                    ->label('الدفعة')
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('percentage')
                    ->label('النسبة')
                    ->suffix('%')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('amount')
                    ->label('المبلغ')
                    ->formatStateUsing(fn ($state, ProjectInstallment $record) => $record->amountFormatted() ?? '—'),

                Tables\Columns\TextColumn::make('due_note')
                    ->label('موعد الاستحقاق / ملاحظة')
                    ->placeholder('—')
                    ->wrap(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('الترتيب'),
            ])
            ->filters([])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('إضافة قسط'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('لم تتم إضافة أقساط بعد')
            ->emptyStateDescription('أضف جدول الأقساط (الدفعة الأولى، الأقساط الشهرية، الدفعة عند التسليم...) ليظهر للزوار في صفحة المشروع.')
            ->emptyStateIcon('heroicon-o-calculator');
    }
}
