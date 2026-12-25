<?php

namespace App\Filament\Resources;

use App\Enums\BodyType;
use App\Enums\Currency;
use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Filament\Resources\VehicleResource\Pages;
use App\Filament\Resources\VehicleResource\RelationManagers\VehicleMediaRelationManager;
use App\Models\Area;
use App\Models\Governorate;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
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

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'السيارات';

    protected static ?string $navigationLabel = 'السيارات';

    protected static ?string $modelLabel = 'سيارة';

    protected static ?string $pluralModelLabel = 'السيارات';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = Vehicle::query()->listed()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['brand', 'vehicleModel', 'media', 'governorate', 'area']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('vehicle_tabs')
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
                                            ->placeholder('مثال: تويوتا كورولا 2022 فل كامل')
                                            ->required()
                                            ->maxLength(190)
                                            ->columnSpanFull(),

                                        Forms\Components\Select::make('vehicle_brand_id')
                                            ->label('الماركة')
                                            ->options(fn () => VehicleBrand::query()->orderBy('name_ar')->pluck('name_ar', 'id'))
                                            ->searchable()
                                            ->required()
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set) => $set('vehicle_model_id', null))
                                            ->createOptionForm([
                                                Forms\Components\TextInput::make('name_ar')
                                                    ->label('اسم الماركة بالعربية')
                                                    ->placeholder('مثال: تويوتا')
                                                    ->required()
                                                    ->maxLength(100),
                                                Forms\Components\TextInput::make('name_en')
                                                    ->label('الاسم بالإنجليزية (اختياري)')
                                                    ->placeholder('Toyota')
                                                    ->maxLength(100),
                                                Forms\Components\Toggle::make('is_active')
                                                    ->label('مفعّلة')
                                                    ->default(true),
                                            ])
                                            ->createOptionUsing(fn (array $data) => VehicleBrand::query()->create($data + ['is_active' => true])->getKey())
                                            ->createOptionAction(fn (Forms\Components\Actions\Action $action) => $action->label('إضافة ماركة جديدة')),

                                        Forms\Components\Select::make('vehicle_model_id')
                                            ->label('الموديل')
                                            ->options(fn (Get $get) => VehicleModel::query()
                                                ->where('vehicle_brand_id', $get('vehicle_brand_id'))
                                                ->orderBy('sort_order')
                                                ->orderBy('name_ar')
                                                ->pluck('name_ar', 'id'))
                                            ->searchable()
                                            ->nullable()
                                            ->placeholder('اختر الماركة أولاً ثم الموديل')
                                            ->createOptionForm([
                                                Forms\Components\TextInput::make('name_ar')
                                                    ->label('اسم الموديل بالعربية')
                                                    ->placeholder('مثال: كورولا')
                                                    ->required()
                                                    ->maxLength(100),
                                                Forms\Components\TextInput::make('name_en')
                                                    ->label('الاسم بالإنجليزية (اختياري)')
                                                    ->placeholder('Corolla')
                                                    ->maxLength(100),
                                            ])
                                            ->createOptionUsing(function (array $data, Get $get) {
                                                $brandId = $get('vehicle_brand_id');

                                                if (blank($brandId)) {
                                                    Notification::make()->title('اختر الماركة أولاً قبل إضافة موديل جديد')->warning()->send();

                                                    return null;
                                                }

                                                return VehicleModel::query()->create($data + [
                                                    'vehicle_brand_id' => $brandId,
                                                    'is_active' => true,
                                                ])->getKey();
                                            }),

                                        Forms\Components\Select::make('condition')
                                            ->label('حالة السيارة')
                                            ->options(VehicleCondition::options())
                                            ->default(VehicleCondition::Used->value)
                                            ->required(),

                                        Forms\Components\Select::make('status')
                                            ->label('حالة التوفر')
                                            ->options(fn (Get $get) => $get('listing_type') === 'rent'
                                                ? array_diff_key(VehicleStatus::options(), ['sold' => true]) : VehicleStatus::options())
                                            ->default(VehicleStatus::Available->value)
                                            ->required()
                                            ->live()
                                            ->helperText('تظهر السيارة في القوائم عندما تكون حالتها «متاحة» أو «محجوزة» وغير مؤرشفة.'),

                                        Forms\Components\TextInput::make('code')
                                            ->label('الكود المرجعي')
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->placeholder('يُولَّد تلقائياً بعد الحفظ (CAR-1001 ...)')
                                            ->helperText('كود فريد لكل سيارة يُستخدم في المحادثات وزر واتساب.'),

                                        Forms\Components\Toggle::make('is_featured')
                                            ->label('سيارة مميزة')
                                            ->helperText('تظهر في قسم «السيارات» المميز على الصفحة الرئيسية.'),

                                        Forms\Components\Toggle::make('is_published')
                                            ->label('منشورة على الموقع')
                                            ->default(true),

                                        Forms\Components\Toggle::make('is_archived')
                                            ->label('أرشفة ضمن «سيارات مُباعة»')
                                            ->helperText('فعّلها للسيارات المباعة التي تريد إبرازها في صفحة أرشيف السيارات المباعة.')
                                            ->visible(fn (Get $get) => $get('status') === VehicleStatus::Sold->value)
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('description')
                                            ->label('وصف السيارة')
                                            ->rows(9)
                                            ->columnSpanFull()
                                            ->helperText('اذكر المواصفات، حالة السيارة، الممشى، سبب البيع، وأي ملاحظات مهمة. يمكنك استخدام الأسطر الجديدة.'),
                                    ])
                                    ->columns(3),
                            ]),

                        // =====================================================
                        // 2) المواصفات والموقع
                        // =====================================================
                        Forms\Components\Tabs\Tab::make('المواصفات والموقع')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->schema([
                                Forms\Components\Section::make('المحرك وناقل الحركة')
                                    ->schema([
                                        Forms\Components\TextInput::make('year')
                                            ->label('سنة الصنع')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(1950)
                                            ->maxValue((int) now()->year + 1)
                                            ->placeholder('2022')
                                            ->required(),

                                        Forms\Components\Select::make('transmission')
                                            ->label('ناقل الحركة (الجير)')
                                            ->options(TransmissionType::options())
                                            ->nullable(),

                                        Forms\Components\Select::make('fuel_type')
                                            ->label('نوع الوقود')
                                            ->options(FuelType::options())
                                            ->nullable(),

                                        Forms\Components\Select::make('body_type')
                                            ->label('نوع الهيكل')
                                            ->options(BodyType::options())
                                            ->nullable(),

                                        Forms\Components\TextInput::make('engine_capacity')
                                            ->label('سعة المحرك (CC)')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->suffix('سي سي')
                                            ->placeholder('1600'),

                                        Forms\Components\TextInput::make('color')
                                            ->label('اللون')
                                            ->maxLength(60)
                                            ->placeholder('أبيض لؤلؤي'),

                                        Forms\Components\TextInput::make('mileage')
                                            ->label('الممشى (كم)')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->suffix('كم')
                                            ->default(0)
                                            ->helperText('اكتب 0 للسيارات الجديدة.'),
                                    ])
                                    ->columns(4),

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
                                            ->placeholder('مثال: المزة - أوتوستراد المزة')
                                            ->maxLength(255),

                                        Forms\Components\TextInput::make('latitude')
                                            ->label('خط العرض (Latitude)')
                                            ->numeric()
                                            ->step('0.0000001')
                                            ->placeholder('33.5138000'),

                                        Forms\Components\TextInput::make('longitude')
                                            ->label('خط الطول (Longitude)')
                                            ->numeric()
                                            ->step('0.0000001')
                                            ->placeholder('36.2765000'),
                                    ])
                                    ->columns(3),
                            ]),

                        // =====================================================
                        // 3) السعر (كاش فقط)
                        // =====================================================
                        Forms\Components\Tabs\Tab::make('السعر والغرض')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\Section::make('السعر')
                                    ->description('حدد سعر الإيجار لكل فترة. يمكن إخفاء سعر البيع.')
                                    ->schema([
                                        Forms\Components\Select::make('listing_type')
                                            ->label('الغرض')->options(['sale' => 'بيع', 'rent' => 'إيجار'])
                                            ->default('sale')->required()->live(),
                                        Forms\Components\Select::make('rent_period')
                                            ->label('فترة الإيجار')->options(Vehicle::PERIODS)
                                            ->visible(fn (Get $get) => $get('listing_type') === 'rent')->required(),
                                        Forms\Components\Group::make([
                                            Forms\Components\TextInput::make('min_rental_duration')
                                                ->label('أقل مدة بعدد الفترات')->integer()->minValue(1)->maxValue(1000000),
                                            Forms\Components\TextInput::make('deposit_amount')
                                                ->label('التأمين بعملة الإعلان')->numeric()->minValue(0)->step('0.01'),
                                            Forms\Components\TextInput::make('mileage_limit')
                                                ->label('حد المسافة لكل فترة (كم)')->integer()->minValue(1)->maxValue(1000000),
                                            Forms\Components\Toggle::make('is_rented')
                                                ->label('مؤجّرة حالياً')->helperText('يُوقَف النشر. أعد نشر المسودة بعد انتهاء الإيجار.'),
                                        ])->visible(fn (Get $get) => $get('listing_type') === 'rent')->columns(2)->columnSpanFull(),
                                        Forms\Components\TextInput::make('price')
                                            ->label('السعر')
                                            ->required(fn (Get $get) => $get('listing_type') === 'rent')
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

                                        Forms\Components\Toggle::make('negotiable')
                                            ->label('قابل للتفاوض')
                                            ->helperText('تظهر شارة «قابل للتفاوض» على الإعلان.'),

                                        Forms\Components\Placeholder::make('payment_note')
                                            ->label('طريقة الدفع')
                                            ->content(fn (Get $get) => $get('listing_type') === 'rent' ? 'حسب فترة الإيجار' : 'كاش فقط — عند التسليم.'),
                                    ])
                                    ->columns(4),
                            ]),

                        // =====================================================
                        // 4) الوسائط (صور)
                        // =====================================================
                        Forms\Components\Tabs\Tab::make('الوسائط')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\Section::make('إضافة صور جديدة')
                                    ->description('الصور تُضغط تلقائياً وتُحوَّل إلى WebP بمقاسين لسرعة التحميل على الموبايل. الصور الحالية تُدار من جدول «وسائط السيارة» أسفل الصفحة بعد الحفظ.')
                                    ->schema([
                                        Forms\Components\FileUpload::make('new_images')
                                            ->label('صور السيارة')
                                            ->multiple()
                                            ->image()
                                            ->storeFiles(false)
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(12288)
                                            ->helperText('يمكنك اختيار عدة صور دفعة واحدة. أول صورة تُضاف ستصبح صورة الغلاف تلقائياً.')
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
                    ->label('الصورة')
                    ->getStateUsing(fn (Vehicle $record) => $record->coverImage()?->thumbUrl())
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
                    ->tooltip(fn (Vehicle $record) => $record->title)
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('brand.name_ar')
                    ->label('الماركة')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('vehicleModel.name_ar')
                    ->label('الموديل')
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('year')
                    ->label('السنة')
                    ->sortable(),

                Tables\Columns\TextColumn::make('condition')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (VehicleCondition $state) => $state->label())
                    ->color(fn (VehicleCondition $state) => $state === VehicleCondition::New ? 'success' : 'info'),

                Tables\Columns\TextColumn::make('price_display')
                    ->label('السعر')
                    ->getStateUsing(fn (Vehicle $record) => $record->priceFormatted() ?? 'السعر عند التواصل')
                    ->color(fn (Vehicle $record) => $record->isPriceHidden() ? 'warning' : 'gray')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('status')
                    ->label('التوفر')
                    ->badge()
                    ->formatStateUsing(fn (VehicleStatus $state) => $state->label())
                    ->color(fn (VehicleStatus $state) => match ($state) {
                        VehicleStatus::Available => 'success',
                        VehicleStatus::Reserved => 'warning',
                        VehicleStatus::Sold => 'gray',
                    }),

                Tables\Columns\TextColumn::make('mileage')
                    ->label('الممشى (كم)')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('governorate.name_ar')
                    ->label('المحافظة')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('transmission')
                    ->label('الجير')
                    ->formatStateUsing(fn (?TransmissionType $state) => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('fuel_type')
                    ->label('الوقود')
                    ->formatStateUsing(fn (?FuelType $state) => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('مميزة'),

                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('منشورة'),

                Tables\Columns\IconColumn::make('is_archived')
                    ->label('مؤرشفة')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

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
                    ->label('أُضيفت')
                    ->dateTime('Y-m-d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vehicle_brand_id')
                    ->label('الماركة')
                    ->relationship('brand', 'name_ar')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('vehicle_model_id')
                    ->label('الموديل')
                    ->relationship('vehicleModel', 'name_ar')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('condition')
                    ->label('الحالة (جديد/مستعمل)')
                    ->options(VehicleCondition::options()),

                Tables\Filters\SelectFilter::make('status')
                    ->label('التوفر')
                    ->options(VehicleStatus::options()),

                Tables\Filters\SelectFilter::make('governorate_id')
                    ->label('المحافظة')
                    ->relationship('governorate', 'name_ar')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('transmission')
                    ->label('ناقل الحركة')
                    ->options(TransmissionType::options()),

                Tables\Filters\SelectFilter::make('fuel_type')
                    ->label('نوع الوقود')
                    ->options(FuelType::options()),

                Tables\Filters\SelectFilter::make('body_type')
                    ->label('نوع الهيكل')
                    ->options(BodyType::options()),

                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('منشورة')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),

                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('مميزة')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),

                Tables\Filters\TernaryFilter::make('is_archived')
                    ->label('مؤرشفة (سيارات مُباعة)')
                    ->trueLabel('نعم')
                    ->falseLabel('لا')
                    ->placeholder('الكل'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make()->label('تعديل'),

                    Tables\Actions\Action::make('markAvailable')
                        ->label('تعيين كـ «متاحة»')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Vehicle $record) => $record->status !== VehicleStatus::Available)
                        ->action(function (Vehicle $record) {
                            $record->update(['status' => VehicleStatus::Available, 'is_archived' => false]);
                            Notification::make()->title("تم تعيين السيارة {$record->code} كمتاحة")->success()->send();
                        }),

                    Tables\Actions\Action::make('markReserved')
                        ->label('تعيين كـ «محجوزة»')
                        ->icon('heroicon-o-clock')
                        ->color('warning')
                        ->visible(fn (Vehicle $record) => $record->status !== VehicleStatus::Reserved)
                        ->action(function (Vehicle $record) {
                            $record->update(['status' => VehicleStatus::Reserved]);
                            Notification::make()->title("تم تعيين السيارة {$record->code} كمحجوزة")->success()->send();
                        }),

                    Tables\Actions\Action::make('markSold')
                        ->label('تعيين كـ «مباعة»')
                        ->icon('heroicon-o-banknotes')
                        ->color('gray')
                        ->visible(fn (Vehicle $record) => $record->listing_type === 'sale' && $record->status !== VehicleStatus::Sold)
                        ->form([
                            Forms\Components\Toggle::make('archive')
                                ->label('أرشفتها وعرضها في صفحة «سيارات مُباعة»')
                                ->default(false),
                        ])
                        ->action(function (Vehicle $record, array $data) {
                            $record->update([
                                'status' => VehicleStatus::Sold,
                                'is_archived' => (bool) ($data['archive'] ?? false),
                            ]);
                            Notification::make()->title("تم بيع السيارة {$record->code}".(! empty($data['archive']) ? ' وأرشفتها في سيارات مُباعة' : ''))->success()->send();
                        }),

                    Tables\Actions\Action::make('toggleArchive')
                        ->label(fn (Vehicle $record) => $record->is_archived ? 'إلغاء الأرشفة (إخفاء من سيارات مُباعة)' : 'أرشفة وعرض في «سيارات مُباعة»')
                        ->icon('heroicon-o-archive-box')
                        ->visible(fn (Vehicle $record) => $record->status === VehicleStatus::Sold)
                        ->action(function (Vehicle $record) {
                            $record->update(['is_archived' => ! $record->is_archived]);
                            Notification::make()
                                ->title($record->is_archived ? 'تمت أرشفة السيارة وعرضها في سيارات مُباعة' : 'تم إلغاء الأرشفة')
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\Action::make('visit')
                        ->label('عرض في الموقع')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Vehicle $record) => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/car/'.$record->code)
                        ->openUrlInNewTab(),
                ])->label('إجراءات')->icon('heroicon-m-ellipsis-vertical'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulkStatus')
                        ->label('تغيير حالة التوفر')
                        ->icon('heroicon-o-arrow-path')
                        ->form([
                            Forms\Components\Select::make('status')
                                ->label('الحالة الجديدة')
                                ->options(VehicleStatus::options())
                                ->required(),
                            Forms\Components\Toggle::make('archive')
                                ->label('أرشفة وعرض في «سيارات مُباعة» (للمباعة فقط)')
                                ->default(false),
                        ])
                        ->action(function ($records, array $data) {
                            $status = VehicleStatus::from($data['status']);
                            foreach ($records as $record) {
                                $record->update([
                                    'status' => $status,
                                    'is_archived' => $status === VehicleStatus::Sold ? (bool) ($data['archive'] ?? false) : false,
                                ]);
                            }
                            Notification::make()->title('تم تحديث حالة '.$records->count().' سيارة')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('لا توجد سيارات بعد')
            ->emptyStateDescription('أضف أول سيارة للبيع لتظهر في الموقع وفي قوائم لوحة التحكم.')
            ->emptyStateIcon('heroicon-o-truck')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('إضافة سيارة جديدة')
                    ->icon('heroicon-m-plus'),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'code', 'color'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string | Htmlable
    {
        return $record->title.' — '.$record->code;
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'الماركة' => $record->brand?->name_ar ?? '—',
            'السنة' => (string) ($record->year ?? '—'),
            'التوفر' => $record->status?->label() ?? '—',
        ];
    }

    public static function getRelations(): array
    {
        return [
            VehicleMediaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }
}
