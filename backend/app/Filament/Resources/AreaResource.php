<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AreaResource\Pages;
use App\Models\Area;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AreaResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'المناطق والأحياء';

    protected static ?string $modelLabel = 'منطقة';

    protected static ?string $pluralModelLabel = 'المناطق والأحياء';

    protected static ?int $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\Select::make('governorate_id')
                    ->label('المحافظة')
                    ->options(fn () => \App\Models\Governorate::query()->orderBy('sort_order')->pluck('name_ar', 'id'))
                    ->required()
                    ->searchable(),

                Forms\Components\TextInput::make('name_ar')
                    ->label('الاسم بالعربية')
                    ->required()
                    ->maxLength(120),

                Forms\Components\TextInput::make('name_en')
                    ->label('الاسم بالإنجليزية')
                    ->maxLength(120),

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
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('governorate_id')
            ->columns([
                Tables\Columns\TextColumn::make('governorate.name_ar')->label('المحافظة')->sortable()->badge()->color('gray'),
                Tables\Columns\TextColumn::make('name_ar')->label('المنطقة / الحي')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('name_en')->label('بالإنجليزية')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('properties_count')->counts('properties')->label('العقارات'),
                Tables\Columns\TextColumn::make('sort_order')->label('الترتيب'),
                Tables\Columns\ToggleColumn::make('is_active')->label('مفعّلة'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('governorate_id')
                    ->label('المحافظة')
                    ->relationship('governorate', 'name_ar')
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAreas::route('/'),
        ];
    }
}
