<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GovernorateResource\Pages;
use App\Models\Governorate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GovernorateResource extends Resource
{
    protected static ?string $model = Governorate::class;

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'المحافظات';

    protected static ?string $modelLabel = 'محافظة';

    protected static ?string $pluralModelLabel = 'المحافظات';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\TextInput::make('name_ar')
                    ->label('الاسم بالعربية')
                    ->required()
                    ->maxLength(100),

                Forms\Components\TextInput::make('name_en')
                    ->label('الاسم بالإنجليزية')
                    ->maxLength(100),

                Forms\Components\TextInput::make('slug')
                    ->label('الرابط (Slug)')
                    ->maxLength(100)
                    ->helperText('اتركه فارغاً للتوليد التلقائي من الاسم.'),

                Forms\Components\TextInput::make('latitude')
                    ->label('خط العرض (Latitude)')
                    ->numeric()
                    ->step('0.0000001')
                    ->helperText('مركز المحافظة على الخريطة.'),

                Forms\Components\TextInput::make('longitude')
                    ->label('خط الطول (Longitude)')
                    ->numeric()
                    ->step('0.0000001'),

                Forms\Components\TextInput::make('sort_order')
                    ->label('الترتيب')
                    ->numeric()
                    ->integer()
                    ->default(0),

                Forms\Components\Toggle::make('is_active')
                    ->label('مفعّلة')
                    ->default(true)
                    ->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name_ar')->label('المحافظة')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('name_en')->label('بالإنجليزية')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('slug')->label('الرابط')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('areas_count')->counts('areas')->label('المناطق'),
                Tables\Columns\TextColumn::make('properties_count')->counts('properties')->label('العقارات'),
                Tables\Columns\TextColumn::make('sort_order')->label('الترتيب'),
                Tables\Columns\ToggleColumn::make('is_active')->label('مفعّلة'),
            ])
            ->filters([])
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
            'index' => Pages\ManageGovernorates::route('/'),
        ];
    }
}
