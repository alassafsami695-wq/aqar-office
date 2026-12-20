<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VehicleModelResource\Pages;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VehicleModelResource extends Resource
{
    protected static ?string $model = VehicleModel::class;

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationGroup = 'السيارات';

    protected static ?string $navigationLabel = 'موديلات السيارات';

    protected static ?string $modelLabel = 'موديل سيارة';

    protected static ?string $pluralModelLabel = 'موديلات السيارات';

    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('brand')->withCount('vehicles');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\Select::make('vehicle_brand_id')
                    ->label('الماركة')
                    ->options(fn () => VehicleBrand::query()->orderBy('name_ar')->pluck('name_ar', 'id'))
                    ->searchable()
                    ->required(),

                Forms\Components\TextInput::make('name_ar')
                    ->label('الاسم بالعربية')
                    ->required()
                    ->maxLength(100),

                Forms\Components\TextInput::make('name_en')
                    ->label('الاسم بالإنجليزية')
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
                    ->label('مفعّل')
                    ->default(true),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('brand.name_ar')
                    ->label('الماركة')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('name_ar')
                    ->label('الموديل')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('name_en')
                    ->label('بالإنجليزية')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('vehicles_count')
                    ->counts('vehicles')
                    ->label('السيارات'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('الترتيب'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('مفعّل'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vehicle_brand_id')
                    ->label('الماركة')
                    ->relationship('brand', 'name_ar')
                    ->searchable()
                    ->preload(),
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
            ->emptyStateHeading('لا توجد موديلات بعد')
            ->emptyStateDescription('أضف موديلات السيارات واربطها بماركاتها.')
            ->emptyStateIcon('heroicon-o-list-bullet')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('إضافة موديل جديد')
                    ->icon('heroicon-m-plus'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageVehicleModels::route('/'),
        ];
    }
}
