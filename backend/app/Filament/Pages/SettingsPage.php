<?php

namespace App\Filament\Pages;

use App\Enums\Currency;
use App\Services\ImageService;
use App\Support\Settings;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;

/**
 * إعدادات هوية المكتب وبيانات التواصل ونصوص الموقع.
 *
 * @property Form $form
 */
class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'إعدادات الموقع';

    protected static ?string $title = 'إعدادات الموقع والمكتب';

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.settings-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $all = Settings::all();

        $this->form->fill([
            'enable_properties' => (bool) $all['enable_properties'],
            'enable_vehicles' => (bool) $all['enable_vehicles'],
            'enable_projects' => (bool) $all['enable_projects'],
            'office_name' => $all['office_name'] ?? null,
            'office_tagline' => $all['office_tagline'] ?? null,
            'office_logo' => $all['office_logo'] ?? null,
            'default_currency' => $all['default_currency'] ?? Currency::USD->value,
            'primary_color' => $all['primary_color'] ?? '#0b5d4e',
            'accent_color' => $all['accent_color'] ?? '#c8963e',
            'background_color' => $all['background_color'],
            'dark_background_color' => $all['dark_background_color'],
            'phone_primary' => $all['phone_primary'] ?? null,
            'phone_secondary' => $all['phone_secondary'] ?? null,
            'whatsapp_number' => $all['whatsapp_number'] ?? null,
            'email' => $all['email'] ?? null,
            'address_text' => $all['address_text'] ?? null,
            'working_hours' => $all['working_hours'] ?? null,
            'facebook_url' => $all['facebook_url'] ?? null,
            'instagram_url' => $all['instagram_url'] ?? null,
            'telegram_url' => $all['telegram_url'] ?? null,
            'youtube_url' => $all['youtube_url'] ?? null,
            'office_latitude' => $all['office_latitude'] ?? null,
            'office_longitude' => $all['office_longitude'] ?? null,
            'hero_title' => $all['hero_title'] ?? null,
            'hero_subtitle' => $all['hero_subtitle'] ?? null,
            'about_text' => $all['about_text'] ?? null,
            'experience_since' => $all['experience_since'] ?? null,
            'diaspora_text' => $all['diaspora_text'] ?? null,
            'meta_title' => $all['meta_title'] ?? null,
            'meta_description' => $all['meta_description'] ?? null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('settings_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([

                        Forms\Components\Tabs\Tab::make('الهوية البصرية')
                            ->icon('heroicon-o-paint-brush')
                            ->schema([
                                Forms\Components\TextInput::make('office_name')
                                    ->label('اسم المكتب')
                                    ->required()
                                    ->maxLength(120)
                                    ->helperText('يظهر في الترويسة والتذييل ولوحة التحكم وعناوين الصفحات.'),

                                Forms\Components\TextInput::make('office_tagline')
                                    ->label('الشعار النصي (Tagline)')
                                    ->maxLength(190),

                                Forms\Components\FileUpload::make('office_logo')
                                    ->label('شعار المكتب (Logo)')
                                    ->disk('public')
                                    ->directory('settings')
                                    ->image()
                                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                    ->maxSize(2048)
                                    ->helperText('يفضل شعار بخلفية شفافة PNG بمقاس صغير. يظهر في الموقع ولوحة التحكم. اتركه فارغاً لاستخدام اسم المكتب فقط.'),

                                Forms\Components\ColorPicker::make('primary_color')
                                    ->label('اللون الأساسي')
                                    ->required()
                                    ->extraInputAttributes([
                                        'dir' => 'ltr',
                                        'lang' => 'en',
                                        'spellcheck' => 'false',
                                        'style' => 'direction: ltr; text-align: left; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: 0.02em;',
                                    ])
                                    ->helperText(new HtmlString('رمز HEX بصيغة إنجليزية، مثال: <span dir="ltr">#1e2754</span>')),

                                Forms\Components\ColorPicker::make('accent_color')
                                    ->label('اللون الثانوي (الذهبي)')
                                    ->required()
                                    ->extraInputAttributes([
                                        'dir' => 'ltr',
                                        'lang' => 'en',
                                        'spellcheck' => 'false',
                                        'style' => 'direction: ltr; text-align: left; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: 0.02em;',
                                    ])
                                    ->helperText(new HtmlString('رمز HEX بصيغة إنجليزية، مثال: <span dir="ltr">#f7d393</span>')),
                                Forms\Components\ColorPicker::make('background_color')
                                    ->label('خلفية الموقع النهارية')
                                    ->required()->regex('/^#[a-fA-F0-9]{6}$/D'),
                                Forms\Components\ColorPicker::make('dark_background_color')
                                    ->label('خلفية الموقع الليلية')
                                    ->required()->regex('/^#[a-fA-F0-9]{6}$/D'),
                            ])
                            ->columns(2),

                        Forms\Components\Tabs\Tab::make('العملة والأسعار')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\ToggleButtons::make('default_currency')
                                    ->label('العملة الافتراضية للأسعار')
                                    ->options(Currency::optionsWithSymbol())
                                    ->inline()
                                    ->required()
                                    ->helperText('تُقترح تلقائياً عند إضافة عقار أو مشروع أو سيارة جديدة، وتُستخدم كعملة افتراضية في فلترة الأسعار. يمكنك تغيير عملة أي إعلان على حدة من نموذجه (دولار أمريكي أو ليرة سورية).'),
                            ]),

                        Forms\Components\Tabs\Tab::make('بيانات التواصل')
                            ->icon('heroicon-o-phone')
                            ->schema([
                                Forms\Components\TextInput::make('phone_primary')
                                    ->label('الهاتف الأساسي')
                                    ->tel()
                                    ->maxLength(30),

                                Forms\Components\TextInput::make('phone_secondary')
                                    ->label('الهاتف الثانوي / واتساب')
                                    ->tel()
                                    ->maxLength(30),

                                Forms\Components\TextInput::make('whatsapp_number')
                                    ->label('رقم واتساب المكتب')
                                    ->tel()
                                    ->maxLength(25)
                                    ->required()
                                    ->helperText('أرقام فقط مع رمز الدولة وبدون + أو أصفار، مثال: 963933123456'),

                                Forms\Components\TextInput::make('email')
                                    ->label('البريد الإلكتروني')
                                    ->email()
                                    ->maxLength(190),

                                Forms\Components\TextInput::make('address_text')
                                    ->label('عنوان المكتب')
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('working_hours')
                                    ->label('ساعات العمل')
                                    ->maxLength(190)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Forms\Components\Tabs\Tab::make('السوشيال ميديا')
                            ->icon('heroicon-o-share')
                            ->schema([
                                Forms\Components\TextInput::make('facebook_url')->label('فيسبوك')->url()->maxLength(255),
                                Forms\Components\TextInput::make('instagram_url')->label('إنستغرام')->url()->maxLength(255),
                                Forms\Components\TextInput::make('telegram_url')->label('تيليغرام')->url()->maxLength(255),
                                Forms\Components\TextInput::make('youtube_url')->label('يوتيوب')->url()->maxLength(255),
                            ])
                            ->columns(2),

                        Forms\Components\Tabs\Tab::make('موقع المكتب على الخريطة')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                Forms\Components\TextInput::make('office_latitude')
                                    ->label('خط العرض (Latitude)')
                                    ->numeric()
                                    ->step('0.0000001')
                                    ->helperText('من خرائط جوجل: اضغط بزر الفأرة الأيمن على موقع المكتب ثم انسخ الإحداثيات.'),

                                Forms\Components\TextInput::make('office_longitude')
                                    ->label('خط الطول (Longitude)')
                                    ->numeric()
                                    ->step('0.0000001'),
                            ])
                            ->columns(2),

                        Forms\Components\Tabs\Tab::make('نصوص الموقع')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\TextInput::make('hero_title')
                                    ->label('العنوان الرئيسي (Hero)')
                                    ->maxLength(190)
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('hero_subtitle')
                                    ->label('النص التعريفي تحت العنوان الرئيسي')
                                    ->rows(2)
                                    ->maxLength(500)
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('about_text')
                                    ->label('نبذة «من نحن»')
                                    ->rows(7)
                                    ->helperText('كل سطر جديد يظهر كفقرة منفصلة.')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('experience_since')
                                    ->label('سنة تأسيس المكتب')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1950)
                                    ->maxValue(2100)
                                    ->helperText('تُستخدم لحساب سنوات الخبرة تلقائياً.'),

                                Forms\Components\Textarea::make('diaspora_text')
                                    ->label('نص «دليل شراء المغتربين»')
                                    ->rows(5)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Forms\Components\Tabs\Tab::make('تحسين محركات البحث (SEO)')
                            ->icon('heroicon-o-magnifying-glass')
                            ->schema([
                                Forms\Components\Toggle::make('enable_properties')->label('العقارات'),
                                Forms\Components\Toggle::make('enable_vehicles')->label('السيارات'),
                                Forms\Components\Toggle::make('enable_projects')->label('المشاريع'),
                                Forms\Components\TextInput::make('meta_title')
                                    ->label('عنوان الصفحة الرئيسية (Meta Title)')
                                    ->maxLength(190)
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('meta_description')
                                    ->label('وصف الصفحة الرئيسية (Meta Description)')
                                    ->rows(3)
                                    ->maxLength(320)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        // الشعار: Filament يخزّنه مباشرة على القرص public/settings ويضع المسار في الحالة
        $oldLogo = Settings::get('office_logo');
        $newLogo = $state['office_logo'] ?? null;

        if (is_array($newLogo)) {
            $newLogo = reset($newLogo) ?: null;
        }

        $newLogo = is_string($newLogo) && $newLogo !== '' ? $newLogo : null;

        if ($oldLogo && $oldLogo !== $newLogo) {
            app(ImageService::class)->delete($oldLogo);
        }

        $state['office_logo'] = $newLogo;
        $state['default_currency'] = Currency::tryFrom((string) ($state['default_currency'] ?? ''))?->value ?? Settings::defaultCurrency()->value;
        $state['whatsapp_number'] = preg_replace('/\D+/', '', (string) ($state['whatsapp_number'] ?? '')) ?: (string) Settings::get('whatsapp_number');

        Settings::setMany($state);

        Notification::make()
            ->title('تم حفظ الإعدادات بنجاح')
            ->body('ستظهر التعديلات على الموقع خلال لحظات.')
            ->success()
            ->send();
    }
}
