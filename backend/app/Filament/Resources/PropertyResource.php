<?php

namespace App\Filament\Resources;

use App\Enums\Currency;
use App\Enums\ElevatorType;
use App\Enums\Finishing;
use App\Enums\ListingType;
use App\Enums\Orientation;
use App\Enums\OwnershipType;
use App\Enums\PaymentMethod;
use App\Enums\PricePeriod;
use App\Enums\PropertyStatus;
use App\Filament\Resources\PropertyResource\Pages;
use App\Filament\Resources\PropertyResource\RelationManagers\MediaRelationManager;
use App\Models\Area;
use App\Models\Governorate;
use App\Models\Property;
use App\Models\PropertyType;
use App\Support\Settings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'العقارات';

    protected static ?string $navigationLabel = 'العقارات';

    protected static ?string $modelLabel = 'عقار';

    protected static ?string $pluralModelLabel = 'العقارات';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = Property::query()->listed()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['media', 'propertyType', 'governorate', 'area']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('property_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([

                        // =====================================================
                        // 1) البيانات الأساسية
                        // =====================================================
                        Forms\Components\Tabs\Tab::make('البيانات الأساسية')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Forms\Components\Section::make()
                                    ->schema([
                                        Forms\Components\TextInput::make('title')
                                            ->label('عنوان الإعلان')
                                            ->placeholder('مثال: شقة سوبر ديلوكس 120م² للبيع في المزة')
                                            ->required()
                                            ->maxLength(190)
                                            ->columnSpanFull(),

                                        Forms\Components\Select::make('listing_type')
                                            ->label('نوع العرض')
                                            ->options(ListingType::options())
                                            ->default(ListingType::Sale->value)
                                            ->required()
                                            ->live(),

                                        Forms\Components\Select::make('property_type_id')
                                            ->label('نوع العقار')
                                            ->options(fn () => PropertyType::query()->orderBy('sort_order')->pluck('name_ar', 'id'))
                                            ->required()
                                            ->searchable(),

                                        Forms\Components\Select::make('status')
                                            ->label('حالة العقار')
                                            ->options(PropertyStatus::options())
                                            ->default(PropertyStatus::Available->value)
                                            ->required()
                                            ->live()
                                            ->helperText('يظهر العقار في القوائم عندما تكون حالته «متاح» أو «محجوز».'),

                                        Forms\Components\TextInput::make('code')
                                            ->label('الكود المرجعي')
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->placeholder('يُولَّد تلقائياً بعد الحفظ (AQ-1001 ...)')
                                            ->helperText('كود فريد لكل عقار يُستخدم في المحادثات وزر واتساب.'),

                                        Forms\Components\Toggle::make('is_featured')
                                            ->label('عقار مميز')
                                            ->helperText('يظهر في قسم «عقارات مختارة» بالصفحة الرئيسية.'),

                                        Forms\Components\Toggle::make('is_rented')
                                            ->label('مؤجّر حالياً')->visible(fn (Get $get) => $get('listing_type') === 'rent')
                                            ->helperText('يُوقَف النشر. أعد نشر المسودة بعد انتهاء الإيجار.'),
                                        Forms\Components\Toggle::make('is_published')
                                            ->label('منشور على الموقع')
                                            ->default(true),

                                        Forms\Components\Toggle::make('suitable_for_diaspora')
                                            ->label('مناسب للمغتربين (شراء عن بُعد)')
                                            ->helperText('يُعرض في قسم «دليل شراء المغتربين» مع شارة خاصة.')
                                            ->columnSpanFull(),

                                        Forms\Components\Toggle::make('is_archived')
                                            ->label('أرشفة ضمن «إنجازاتنا / أرشيف المبيعات»')
                                            ->helperText('فعّلها للعقارات المباعة التي تريد إبرازها في صفحة أرشيف المبيعات، أو اتركها مغلقة لإخفائها.')
                                            ->visible(fn (Get $get) => $get('status') === PropertyStatus::Sold->value)
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('description')
                                            ->label('وصف العقار')
                                            ->rows(9)
                                            ->columnSpanFull()
                                            ->helperText('اكتب وصفاً واضحاً: الموقع، القرب من الخدمات، تفاصيل الملكية والإكساء، وأي ملاحظات مهمة. يمكنك استخدام الأسطر الجديدة.'),
                                    ])
                                    ->columns(3),
                            ]),

                        // =====================================================
                        // 2) الموقع الجغرافي والسعر
                        // =====================================================
                        Forms\Components\Tabs\Tab::make('الموقع والسعر')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                Forms\Components\Section::make('الموقع')
                                    ->schema([
                                        Forms\Components\Select::make('governorate_id')
                                            ->label('المحافظة')
                                            ->options(fn () => Governorate::query()->orderBy('sort_order')->orderBy('name_ar')->pluck('name_ar', 'id'))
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
                                            ->label('العنوان التفصيلي (اختياري)')
                                            ->placeholder('مثال: قرب جامع ... / الشارع الرئيسي')
                                            ->maxLength(255),

                                        Forms\Components\TextInput::make('latitude')
                                            ->label('خط العرض (Latitude)')
                                            ->numeric()
                                            ->step('0.0000001')
                                            ->placeholder('33.5138000')
                                            ->helperText('اختياري — من خرائط جوجل (اضغط على الموقع بزر الفأرة الأيمن ثم انسخ الإحداثيات).'),

                                        Forms\Components\TextInput::make('longitude')
                                            ->label('خط الطول (Longitude)')
                                            ->numeric()
                                            ->step('0.0000001')
                                            ->placeholder('36.2765000'),
                                    ])
                                    ->columns(3),

                                Forms\Components\Section::make('السعر وشروط الدفع')
                                    ->description('حقل السعر اختياري بالكامل: إذا تُرك فارغاً سيظهر للزائر «السعر عند التواصل» مع زر واتساب لمعرفة السعر.')
                                    ->schema([
                                        Forms\Components\TextInput::make('price')
                                            ->label('السعر')
                                            ->numeric()
                                            ->minValue(0.01)
                                            ->step('0.01')
                                            ->nullable()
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

                                        Forms\Components\Select::make('price_period')
                                            ->label('فترة الدفع (للإيجار فقط)')
                                            ->options(PricePeriod::options())
                                            ->nullable()
                                            ->visible(fn (Get $get) => $get('listing_type') === ListingType::Rent->value),

                                        Forms\Components\Select::make('payment_method')
                                            ->label('طريقة الدفع')
                                            ->options(PaymentMethod::options())
                                            ->default(PaymentMethod::Cash->value)
                                            ->required(),
                                    ])
                                    ->columns(4),
                            ]),

                        // =====================================================
                        // 3) المواصفات والإكساء والطاقة والخدمات
                        // =====================================================
                        Forms\Components\Tabs\Tab::make('المواصفات والخدمات')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->schema([
                                Forms\Components\Section::make('المساحة والغرف')
                                    ->schema([
                                        Forms\Components\TextInput::make('area_sqm')
                                            ->label('المساحة (م²)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->step('0.01')
                                            ->suffix('م²'),

                                        Forms\Components\TextInput::make('floor')
                                            ->label('الطابق')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->helperText('0 = أرضي'),

                                        Forms\Components\TextInput::make('floors_count')
                                            ->label('عدد طوابق البناء')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0),

                                        Forms\Components\TextInput::make('bedrooms')
                                            ->label('عدد غرف النوم')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0),

                                        Forms\Components\TextInput::make('bathrooms')
                                            ->label('عدد الحمامات')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0),

                                        Forms\Components\Toggle::make('furnished')
                                            ->label('مفروش')
                                            ->helperText('فعّله إذا كان العقار مفروشاً.'),
                                    ])
                                    ->columns(4),

                                Forms\Components\Section::make('نوع الملكية (الفراغ) — إلزامي')
                                    ->description('حقل أساسي في كل إعلان يوضح الوضع القانوني للعقار ويختصر عشرات الاتصالات.')
                                    ->schema([
                                        Forms\Components\Select::make('ownership_type')
                                            ->label('نوع الملكية (الفراغ)')
                                            ->options(OwnershipType::options())
                                            ->required()
                                            ->placeholder('اختر نوع الملكية'),

                                        Forms\Components\Select::make('finishing')
                                            ->label('حالة الإكساء')
                                            ->options(Finishing::options())
                                            ->nullable()
                                            ->placeholder('اتركه فارغاً للأراضي'),

                                        Forms\Components\Select::make('orientation')
                                            ->label('اتجاه الشقة')
                                            ->options(Orientation::options())
                                            ->nullable()
                                            ->placeholder('اختياري'),
                                    ])
                                    ->columns(3),

                                Forms\Components\Section::make('الطاقة والخدمات')
                                    ->schema([
                                        Forms\Components\Toggle::make('has_solar')
                                            ->label('طاقة شمسية')
                                            ->live(),

                                        Forms\Components\TextInput::make('solar_amps')
                                            ->label('عدد الأمبيرات')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->suffix('أمبير')
                                            ->visible(fn (Get $get) => (bool) $get('has_solar')),

                                        Forms\Components\Toggle::make('has_water_well')
                                            ->label('بئر ماء'),

                                        Forms\Components\Toggle::make('has_mains_water')
                                            ->label('خط مياه (شبكة)'),

                                        Forms\Components\Select::make('elevator')
                                            ->label('المصعد')
                                            ->options(ElevatorType::options())
                                            ->default(ElevatorType::None->value)
                                            ->required(),
                                    ])
                                    ->columns(3),
                            ]),

                        // =====================================================
                        // 4) الوسائط (صور، فيديو قصير، مخطط معماري، جولة افتراضية)
                        // =====================================================
                        Forms\Components\Tabs\Tab::make('الوسائط')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\Section::make('إضافة وسائط جديدة')
                                    ->description('الصور تُضغط تلقائياً وتُحوَّل إلى WebP بمقاسين لسرعة التحميل على الموبايل. الوسائط الحالية تُدار من جدول «وسائط العقار» أسفل الصفحة بعد الحفظ.')
                                    ->schema([
                                        Forms\Components\FileUpload::make('new_images')
                                            ->label('صور العقار')
                                            ->multiple()
                                            ->image()
                                            ->storeFiles(false)
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(12288)
                                            ->helperText('يمكنك اختيار عدة صور دفعة واحدة. أول صورة تُضاف ستصبح صورة الغلاف تلقائياً.')
                                            ->columnSpanFull(),

                                        Forms\Components\FileUpload::make('new_video')
                                            ->label('فيديو قصير للعقار (Reels / Tour)')
                                            ->storeFiles(false)
                                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                                            ->maxSize(61440)
                                            ->helperText('اختياري — ملف MP4 أو WebM بحد أقصى 60 ميغابايت.'),

                                        Forms\Components\FileUpload::make('new_blueprint')
                                            ->label('المخطط المعماري (Blueprint)')
                                            ->storeFiles(false)
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(10240)
                                            ->helperText('اختياري — صورة المخطط المعماري للشقة بحد أقصى 10 ميغابايت.'),

                                        Forms\Components\TextInput::make('new_tour_url')
                                            ->label('رابط الجولة الافتراضية (360° / 3D)')
                                            ->url()
                                            ->maxLength(500)
                                            ->helperText('اختياري — رابط خارجي مثل Matterport أو Kuula.'),
                                    ])
                                    ->columns(2),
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
                    ->label('الصورة')
                    ->getStateUsing(fn (Property $record) => $record->coverImage()?->thumbUrl())
                    ->height(52)
                    ->width(72),

                Tables\Columns\TextColumn::make('code')
                    ->label('الكود')
                    ->badge()
                    ->color('gray')
                    ->copyable()
                    ->copyMessage('تم نسخ الكود')
                    ->searchable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('العنوان')
                    ->limit(42)
                    ->tooltip(fn (Property $record) => $record->title)
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('listing_type')
                    ->label('العرض')
                    ->badge()
                    ->formatStateUsing(fn (ListingType $state) => $state->label())
                    ->color(fn (ListingType $state) => $state === ListingType::Rent ? 'info' : 'success'),

                Tables\Columns\TextColumn::make('propertyType.name_ar')
                    ->label('النوع')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('governorate.name_ar')
                    ->label('المحافظة')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('area.name_ar')
                    ->label('المنطقة')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('price_display')
                    ->label('السعر')
                    ->getStateUsing(fn (Property $record) => $record->priceFormatted() ?? 'السعر عند التواصل')
                    ->color(fn (Property $record) => $record->isPriceHidden() ? 'warning' : 'gray')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (PropertyStatus $state) => $state->label())
                    ->color(fn (PropertyStatus $state) => match ($state) {
                        PropertyStatus::Available => 'success',
                        PropertyStatus::Reserved => 'warning',
                        PropertyStatus::Sold => 'gray',
                    }),

                Tables\Columns\TextColumn::make('ownership_type')
                    ->label('نوع الملكية')
                    ->formatStateUsing(fn (OwnershipType $state) => $state->label())
                    ->toggleable(isToggledHiddenByDefault: true),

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

                Tables\Columns\TextColumn::make('call_clicks')
                    ->label('نقرات الاتصال')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُضيف')
                    ->dateTime('Y-m-d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('listing_type')
                    ->label('نوع العرض')
                    ->options(ListingType::options()),

                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(PropertyStatus::options()),

                Tables\Filters\SelectFilter::make('governorate_id')
                    ->label('المحافظة')
                    ->relationship('governorate', 'name_ar')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('property_type_id')
                    ->label('نوع العقار')
                    ->relationship('propertyType', 'name_ar'),

                Tables\Filters\SelectFilter::make('ownership_type')
                    ->label('نوع الملكية')
                    ->options(OwnershipType::options()),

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

                Tables\Filters\TernaryFilter::make('suitable_for_diaspora')
                    ->label('مناسب للمغتربين')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),

                Tables\Filters\TernaryFilter::make('is_archived')
                    ->label('مؤرشف (إنجازاتنا)')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make()->label('تعديل'),

                    Tables\Actions\Action::make('markAvailable')
                        ->label('تعيين كـ «متاح»')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Property $record) => $record->status !== PropertyStatus::Available)
                        ->action(function (Property $record) {
                            $record->update(['status' => PropertyStatus::Available, 'is_archived' => false]);
                            Notification::make()->title("تم تعيين العقار {$record->code} كمتاح")->success()->send();
                        }),

                    Tables\Actions\Action::make('markReserved')
                        ->label('تعيين كـ «محجوز»')
                        ->icon('heroicon-o-clock')
                        ->color('warning')
                        ->visible(fn (Property $record) => $record->status !== PropertyStatus::Reserved)
                        ->action(function (Property $record) {
                            $record->update(['status' => PropertyStatus::Reserved]);
                            Notification::make()->title("تم تعيين العقار {$record->code} كمحجوز")->success()->send();
                        }),

                    Tables\Actions\Action::make('markSold')
                        ->label('تعيين كـ «مباع»')
                        ->icon('heroicon-o-banknotes')
                        ->color('gray')
                        ->visible(fn (Property $record) => $record->listing_type !== ListingType::Rent && $record->status !== PropertyStatus::Sold)
                        ->form([
                            Forms\Components\Toggle::make('archive')
                                ->label('أرشفته وعرضه في صفحة «إنجازاتنا / أرشيف المبيعات»')
                                ->default(true),
                        ])
                        ->action(function (Property $record, array $data) {
                            $record->update([
                                'status' => PropertyStatus::Sold,
                                'is_archived' => (bool) ($data['archive'] ?? false),
                            ]);
                            Notification::make()->title("تم بيع العقار {$record->code}".(! empty($data['archive']) ? ' وأرشفته في إنجازاتنا' : ''))->success()->send();
                        }),

                    Tables\Actions\Action::make('toggleArchive')
                        ->label(fn (Property $record) => $record->is_archived ? 'إلغاء الأرشفة (إخفاء من إنجازاتنا)' : 'أرشفة وعرض في إنجازاتنا')
                        ->icon('heroicon-o-archive-box')
                        ->visible(fn (Property $record) => $record->status === PropertyStatus::Sold)
                        ->action(function (Property $record) {
                            $record->update(['is_archived' => ! $record->is_archived]);
                            Notification::make()
                                ->title($record->is_archived ? 'تمت أرشفة العقار وعرضه في إنجازاتنا' : 'تم إلغاء الأرشفة')
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\Action::make('visit')
                        ->label('عرض في الموقع')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Property $record) => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/property/'.$record->code)
                        ->openUrlInNewTab(),
                ])->label('إجراءات')->icon('heroicon-m-ellipsis-vertical'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulkStatus')
                        ->label('تغيير الحالة')
                        ->icon('heroicon-o-arrow-path')
                        ->form([
                            Forms\Components\Select::make('status')
                                ->label('الحالة الجديدة')
                                ->options(PropertyStatus::options())
                                ->required(),
                            Forms\Components\Toggle::make('archive')
                                ->label('أرشفة وعرض في «إنجازاتنا» (للمباع فقط)')
                                ->default(false),
                        ])
                        ->action(function ($records, array $data) {
                            $status = PropertyStatus::from($data['status']);
                            foreach ($records as $record) {
                                $record->update([
                                    'status' => $status,
                                    'is_archived' => $status === PropertyStatus::Sold ? (bool) ($data['archive'] ?? false) : false,
                                ]);
                            }
                            Notification::make()->title('تم تحديث حالة '.$records->count().' عقار')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('لا توجد عقارات بعد')
            ->emptyStateDescription('أضف أول عقار ليظهر في الموقع وفي قوائم لوحة التحكم.')
            ->emptyStateIcon('heroicon-o-building-office-2')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('إضافة عقار جديد')
                    ->icon('heroicon-m-plus'),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'code', 'address'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string | Htmlable
    {
        return $record->title.' — '.$record->code;
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'النوع' => $record->propertyType?->name_ar ?? '—',
            'الحالة' => $record->status?->label() ?? '—',
            'المنطقة' => $record->area?->name_ar ?? $record->governorate?->name_ar ?? '—',
        ];
    }

    public static function getRelations(): array
    {
        return [
            MediaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'edit' => Pages\EditProperty::route('/{record}/edit'),
        ];
    }
}
