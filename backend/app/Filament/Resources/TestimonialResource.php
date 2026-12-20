<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'العملاء';

    protected static ?string $navigationLabel = 'آراء العملاء';

    protected static ?string $modelLabel = 'رأي عميل';

    protected static ?string $pluralModelLabel = 'آراء العملاء';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\TextInput::make('name')
                    ->label('اسم العميل')
                    ->required()
                    ->maxLength(120),

                Forms\Components\TextInput::make('area')
                    ->label('المنطقة / الصفة')
                    ->placeholder('مثال: مشتري شقة - المزة')
                    ->maxLength(120),

                Forms\Components\Select::make('rating')
                    ->label('التقييم')
                    ->options([5 => '5 نجوم', 4 => '4 نجوم', 3 => '3 نجوم', 2 => 'نجمتان', 1 => 'نجمة'])
                    ->default(5)
                    ->required(),

                Forms\Components\TextInput::make('sort_order')
                    ->label('الترتيب')
                    ->numeric()
                    ->integer()
                    ->default(0),

                Forms\Components\Textarea::make('content')
                    ->label('نص الرأي')
                    ->rows(4)
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('is_active')
                    ->label('منشور على الموقع')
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
                Tables\Columns\TextColumn::make('name')->label('العميل')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('area')->label('المنطقة / الصفة')->placeholder('—'),
                Tables\Columns\TextColumn::make('rating')->label('التقييم')->formatStateUsing(fn (int $state) => str_repeat('★', $state).str_repeat('☆', max(0, 5 - $state)))->color('warning'),
                Tables\Columns\TextColumn::make('content')->label('الرأي')->limit(60)->wrap(),
                Tables\Columns\TextColumn::make('sort_order')->label('الترتيب'),
                Tables\Columns\ToggleColumn::make('is_active')->label('منشور'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('منشور')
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTestimonials::route('/'),
        ];
    }
}
