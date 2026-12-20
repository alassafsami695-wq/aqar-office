<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyTypeResource\Pages;
use App\Models\PropertyType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PropertyTypeResource extends Resource
{
    protected static ?string $model = PropertyType::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'أنواع العقارات';

    protected static ?string $modelLabel = 'نوع عقار';

    protected static ?string $pluralModelLabel = 'أنواع العقارات';

    protected static ?int $navigationSort = 12;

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
                    ->helperText('اتركه فارغاً للتوليد التلقائي.'),

                Forms\Components\TextInput::make('icon')
                    ->label('الأيقونة (اختياري)')
                    ->maxLength(50)
                    ->helperText('اسم أيقونة من Heroicons مثل: home, building-office, squares-2x2'),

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
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name_ar')->label('النوع')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('name_en')->label('بالإنجليزية')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('slug')->label('الرابط')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('properties_count')->counts('properties')->label('عدد العقارات'),
                Tables\Columns\TextColumn::make('sort_order')->label('الترتيب'),
                Tables\Columns\ToggleColumn::make('is_active')->label('مفعّل'),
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
            'index' => Pages\ManagePropertyTypes::route('/'),
        ];
    }
}
