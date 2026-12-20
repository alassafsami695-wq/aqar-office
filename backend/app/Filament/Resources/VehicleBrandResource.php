<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VehicleBrandResource\Pages;
use App\Models\VehicleBrand;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VehicleBrandResource extends Resource
{
    protected static ?string $model = VehicleBrand::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'السيارات';

    protected static ?string $navigationLabel = 'ماركات السيارات';

    protected static ?string $modelLabel = 'ماركة سيارة';

    protected static ?string $pluralModelLabel = 'ماركات السيارات';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['models', 'vehicles']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الماركة')
                    ->schema([
                        Forms\Components\TextInput::make('name_ar')
                            ->label('الاسم بالعربية')
                            ->placeholder('مثال: تويوتا')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\TextInput::make('name_en')
                            ->label('الاسم بالإنجليزية')
                            ->placeholder('Toyota')
                            ->maxLength(100),

                        Forms\Components\TextInput::make('slug')
                            ->label('الرابط (Slug)')
                            ->maxLength(120)
                            ->helperText('اتركه فارغاً للتوليد التلقائي.'),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('الترتيب')
                            ->numeric()
                            ->integer()
                            ->default(0),

                        Forms\Components\Toggle::make('is_active')
                            ->label('مفعّلة')
                            ->default(true),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('موديلات الماركة')
                    ->description('أضف موديلات هذه الماركة هنا لتظهر في قائمة اختيار الموديل عند إضافة سيارة جديدة.')
                    ->schema([
                        Forms\Components\Repeater::make('models')
                            ->relationship()
                            ->label('الموديلات')
                            ->schema([
                                Forms\Components\TextInput::make('name_ar')
                                    ->label('الموديل بالعربية')
                                    ->placeholder('كورولا')
                                    ->required()
                                    ->maxLength(100),

                                Forms\Components\TextInput::make('name_en')
                                    ->label('بالإنجليزية')
                                    ->placeholder('Corolla')
                                    ->maxLength(100),

                                Forms\Components\Toggle::make('is_active')
                                    ->label('مفعّل')
                                    ->default(true),
                            ])
                            ->columns(3)
                            ->addActionLabel('إضافة موديل')
                            ->defaultItems(0)
                            ->orderColumn('sort_order')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name_ar')
                    ->label('الماركة')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('name_en')
                    ->label('بالإنجليزية')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('slug')
                    ->label('الرابط')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('models_count')
                    ->counts('models')
                    ->label('الموديلات'),

                Tables\Columns\TextColumn::make('vehicles_count')
                    ->counts('vehicles')
                    ->label('السيارات'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('الترتيب'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('مفعّلة'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('مفعّلة')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),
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
            ->emptyStateHeading('لا توجد ماركات بعد')
            ->emptyStateDescription('أضف ماركات السيارات وموديلاتها لتتمكن من إضافة سيارات للبيع.')
            ->emptyStateIcon('heroicon-o-tag')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('إضافة ماركة جديدة')
                    ->icon('heroicon-m-plus'),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name_ar', 'name_en'];
    }

    public static function getGlobalSearchResultTitle(\Illuminate\Database\Eloquent\Model $record): string
    {
        return $record->name_ar;
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return [
            'الموديلات' => (string) $record->models()->count(),
            'مفعّلة' => $record->is_active ? 'نعم' : 'لا',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicleBrands::route('/'),
            'create' => Pages\CreateVehicleBrand::route('/create'),
            'edit' => Pages\EditVehicleBrand::route('/{record}/edit'),
        ];
    }
}
