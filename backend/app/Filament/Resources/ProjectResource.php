<?php

namespace App\Filament\Resources;

use App\Enums\Currency;
use App\Enums\ProjectStatus;
use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource\RelationManagers\ImagesRelationManager;
use App\Filament\Resources\ProjectResource\RelationManagers\InstallmentsRelationManager;
use App\Models\Area;
use App\Models\Governorate;
use App\Models\Project;
use App\Models\PropertyMedia;
use App\Support\Settings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationGroup = 'العقارات';

    protected static ?string $navigationLabel = 'المشاريع قيد الإنشاء';

    protected static ?string $modelLabel = 'مشروع';

    protected static ?string $pluralModelLabel = 'المشاريع قيد الإنشاء';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['governorate', 'area', 'images']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('project_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([

                        Forms\Components\Tabs\Tab::make('البيانات الأساسية')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Forms\Components\Section::make()->schema([
                                    Forms\Components\TextInput::make('title')
                                        ->label('اسم المشروع')
                                        ->placeholder('مثال: مشروع برج الياسمين السكني')
                                        ->required()
                                        ->maxLength(190)
                                        ->columnSpanFull(),

                                    Forms\Components\TextInput::make('developer')
                                        ->label('الشركة المطورة / المنفذة')
                                        ->maxLength(190),

                                    Forms\Components\Select::make('status')
                                        ->label('حالة المشروع')
                                        ->options(ProjectStatus::options())
                                        ->default(ProjectStatus::UnderConstruction->value)
                                        ->required()
                                        ->live(),

                                    Forms\Components\TextInput::make('completion_percentage')
                                        ->label('نسبة الإنجاز (%)')
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->default(0)
                                        ->suffix('%')
                                        ->required(),

                                    Forms\Components\DatePicker::make('delivery_date')
                                        ->label('تاريخ التسليم المتوقع')
                                        ->native(false)
                                        ->displayFormat('Y-m-d'),

                                    Forms\Components\Toggle::make('is_featured')
                                        ->label('مشروع مميز'),

                                    Forms\Components\Toggle::make('is_published')
                                        ->label('منشور على الموقع')
                                        ->default(true),

                                    Forms\Components\Textarea::make('description')
                                        ->label('وصف المشروع')
                                        ->rows(8)
                                        ->columnSpanFull()
                                        ->helperText('اذكر مميزات المشروع وموقعه والخدمات المتوفرة فيه.'),
                                ])->columns(3),
                            ]),

                        Forms\Components\Tabs\Tab::make('الموقع والتسويق والأقساط')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                Forms\Components\Section::make('الموقع')->schema([
                                    Forms\Components\Select::make('governorate_id')
                                        ->label('المحافظة')
                                        ->options(fn () => Governorate::query()->orderBy('sort_order')->pluck('name_ar', 'id'))
                                        ->required()
                                        ->searchable()
                                        ->live()
                                        ->afterStateUpdated(fn (Set $set) => $set('area_id', null)),

                                    Forms\Components\Select::make('area_id')
                                        ->label('المنطقة / الحي')
                                        ->options(fn (Get $get) => Area::query()
                                            ->where('governorate_id', $get('governorate_id'))
                                            ->orderBy('sort_order')
                                            ->orderBy('name_ar')
                                            ->pluck('name_ar', 'id'))
                                        ->searchable()
                                        ->nullable(),

                                    Forms\Components\TextInput::make('address')
                                        ->label('العنوان التفصيلي')
                                        ->maxLength(255),

                                    Forms\Components\TextInput::make('latitude')
                                        ->label('خط العرض (Latitude)')
                                        ->numeric()
                                        ->step('0.0000001'),

                                    Forms\Components\TextInput::make('longitude')
                                        ->label('خط الطول (Longitude)')
                                        ->numeric()
                                        ->step('0.0000001'),
                                ])->columns(3),

                                Forms\Components\Section::make('السعر وجدول الأقساط')
                                    ->description('أضف صفوف جدول الأقساط (الدفعة الأولى، الأقساط الشهرية...) من جدول «جدول الأقساط» أسفل الصفحة بعد الحفظ.')
                                    ->schema([
                                        Forms\Components\TextInput::make('price_from')
                                            ->label('السعر يبدأ من')
                                            ->numeric()
                                            ->minValue(0)
                                            ->step('0.01')
                                            ->placeholder('اتركه فارغاً لإخفاء السعر')
                                            ->suffix(fn (Get $get) => Currency::tryFrom((string) $get('currency'))?->symbol() ?? Currency::USD->symbol()),

                                        Forms\Components\ToggleButtons::make('currency')
                                            ->label('عملة السعر')
                                            ->options(Currency::optionsWithSymbol())
                                            ->inline()
                                            ->live()
                                            ->default(fn () => Settings::defaultCurrency()->value)
                                            ->required()
                                            ->helperText('اختر دولار أمريكي أو ليرة سورية.'),

                                        Forms\Components\TextInput::make('down_payment_percent')
                                            ->label('الدفعة الأولى (%)')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->suffix('%'),

                                        Forms\Components\TextInput::make('installment_months')
                                            ->label('مدة التقسيط (بالأشهر)')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(1)
                                            ->suffix('شهر'),

                                        Forms\Components\Textarea::make('installment_notes')
                                            ->label('ملاحظات عن التقسيط')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        Forms\Components\TagsInput::make('features')
                                            ->label('مميزات المشروع')
                                            ->placeholder('أضف ميزة واضغط Enter (مثال: مسبح، موقف سيارات، حراسة 24/7)')
                                            ->columnSpanFull(),
                                    ])->columns(4),
                            ]),

                        Forms\Components\Tabs\Tab::make('الوسائط')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\Section::make('إضافة صور جديدة')
                                    ->description('تُضغط الصور وتُحوَّل تلقائياً إلى WebP. أول صورة تُضاف تصبح غلاف المشروع. الصور الحالية تُدار من جدول «معرض صور المشروع» أسفل الصفحة.')
                                    ->schema([
                                        Forms\Components\FileUpload::make('new_images')
                                            ->label('صور المشروع (تصاميم / مجسمات / صور الموقع)')
                                            ->multiple()
                                            ->image()
                                            ->storeFiles(false)
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(12288)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                \App\Filament\Columns\MediaImageColumn::make('cover_preview')
                    ->label('الغلاف')
                    ->getStateUsing(fn (Project $record) => PropertyMedia::toUrl($record->cover_image) ?? $record->images->first()?->thumbUrl())
                    ->height(52)
                    ->width(72),

                Tables\Columns\TextColumn::make('title')
                    ->label('المشروع')
                    ->limit(40)
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('developer')
                    ->label('المطور')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('governorate.name_ar')
                    ->label('المحافظة'),

                Tables\Columns\TextColumn::make('area.name_ar')
                    ->label('المنطقة')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (ProjectStatus $state) => $state->label())
                    ->color(fn (ProjectStatus $state) => $state === ProjectStatus::Completed ? 'success' : 'info'),

                Tables\Columns\TextColumn::make('completion_percentage')
                    ->label('نسبة الإنجاز')
                    ->formatStateUsing(fn (int $state) => $state.'%')
                    ->color(fn (int $state) => $state >= 100 ? 'success' : ($state >= 50 ? 'info' : 'warning'))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('delivery_date')
                    ->label('التسليم')
                    ->date('Y-m')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('price_from')
                    ->label('يبدأ من')
                    ->getStateUsing(fn (Project $record) => $record->priceFromFormatted() ?? 'عند التواصل')
                    ->weight('bold'),

                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('مميز'),

                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('منشور'),

                Tables\Columns\TextColumn::make('views_count')
                    ->label('المشاهدات')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('whatsapp_clicks')
                    ->label('نقرات واتساب')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(ProjectStatus::options()),

                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('منشور')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),

                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('مميز')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\Action::make('visit')
                    ->label('عرض في الموقع')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Project $record) => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/projects/'.$record->slug)
                    ->openUrlInNewTab(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('لا توجد مشاريع بعد')
            ->emptyStateDescription('أضف أول مشروع ليظهر في قسم المشاريع على الموقع.')
            ->emptyStateIcon('heroicon-o-building-library')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('إضافة مشروع جديد')
                    ->icon('heroicon-m-plus'),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'developer', 'address'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string | Htmlable
    {
        return $record->title;
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'المطور' => filled($record->developer) ? $record->developer : '—',
            'الحالة' => $record->status?->label() ?? '—',
            'المنطقة' => $record->area?->name_ar ?? $record->governorate?->name_ar ?? '—',
        ];
    }

    public static function getRelations(): array
    {
        return [
            InstallmentsRelationManager::class,
            ImagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
        ];
    }
}
