<?php

namespace App\Support;

use App\Enums\Currency;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * إعدادات المكتب (هوية، تواصل، نصوص الموقع) مخزّنة في جدول settings بشكل key/value.
 */
class Settings
{
    public const DEFAULTS = [
        'publish_coordinates' => '0',
        'enable_projects' => '1',
        'enable_vehicles' => '1',
        'enable_properties' => '1',
        // الهوية والعلامة البصرية
        'office_name' => 'مكتب الشام العقاري',
        'office_tagline' => 'خبرة عقارية موثوقة في سوريا',
        'office_logo' => null,
        'font_family' => '',
        'primary_color' => '#0b5d4e',
        'accent_color' => '#c8963e',
        'background_color' => '#f7f4ee',
        'dark_background_color' => '#101918',

        // العملة الافتراضية لأسعار العقارات والمشاريع والسيارات (يمكن تغييرها لكل إعلان على حدة)
        'default_currency' => 'USD',

        // التواصل
        'phone_primary' => '+963 11 234 5678',
        'phone_secondary' => '+963 933 123 456',
        'whatsapp_number' => '963933123456',
        'email' => 'info@alsham-realestate.com',
        'address_text' => 'دمشق - شارع بغداد - بناء الأمانة - طابق أول',
        'working_hours' => 'السبت - الخميس: 9:00 صباحاً - 8:00 مساءً',

        // السوشيال ميديا
        'facebook_url' => 'https://facebook.com',
        'instagram_url' => 'https://instagram.com',
        'telegram_url' => '',
        'youtube_url' => '',

        // موقع المكتب على الخريطة
        'office_latitude' => '33.5138',
        'office_longitude' => '36.2765',

        // نصوص الموقع
        'hero_title' => 'بيتك أو استثمارك القادم في سوريا... بثقة وشفافية',
        'hero_subtitle' => 'عقارات مختارة بعناية مع توضيح كامل لنوع الملكية والإكساء وتفاصيل الطاقة والخدمات، بعيداً عن المفاجآت.',
        'about_text' => "مكتب الشام العقاري هو مكتب مستقل متخصص في بيع وإيجار العقارات في دمشق وريفها منذ أكثر من 15 عاماً.\n\nنعرض كل عقار بملف واضح يوضح نوع الملكية (الفراغ)، حالة الإكساء، وتفاصيل الطاقة والخدمات، لأن الثقة هي أساس أي صفقة عقارية ناجحة.\n\nنرافق عملاءنا من المغتربين في إتمام الشراء عن بُعد عبر وكالة قانونية موثقة لدى كاتب العدل، خطوة بخطوة وبكل شفافية.",
        'experience_since' => '2008',
        'diaspora_text' => "هل تقيم خارج سوريا وترغب بشراء عقار في الوطن؟\nنوفر لك قائمة عقارات مختارة يمكن إتمام شرائها عن بُعد عبر وكالة قانونية غير قابلة للعزل لدى كاتب العدل، مع صور وفيديوهات حديثة للعقار، وإمكانية تفويض أحد أقاربك للمعاينة نيابةً عنك.\nتواصل معنا عبر واتساب وسنرسل لك ملف العقار كاملاً خلال دقائق.",

        // SEO
        'meta_title' => 'مكتب الشام العقاري | عقارات للبيع والإيجار في سوريا',
        'meta_description' => 'مكتب عقاري مستقل في دمشق. شقق ومنازل وأراضٍ للبيع والإيجار مع توضيح نوع الملكية والإكساء وتفاصيل الطاقة والخدمات. تواصل مباشرة عبر واتساب.',
    ];

    /** @var array<string, string> */
    public const GROUPS = [
        'office_name' => 'brand', 'office_tagline' => 'brand', 'office_logo' => 'brand',
        'font_family' => 'brand', 'primary_color' => 'brand', 'accent_color' => 'brand',
        'background_color' => 'brand', 'dark_background_color' => 'brand',

        'default_currency' => 'currency',

        'phone_primary' => 'contact', 'phone_secondary' => 'contact', 'whatsapp_number' => 'contact',
        'email' => 'contact', 'address_text' => 'contact', 'working_hours' => 'contact',

        'facebook_url' => 'social', 'instagram_url' => 'social', 'telegram_url' => 'social', 'youtube_url' => 'social',

        'office_latitude' => 'location', 'office_longitude' => 'location',

        'hero_title' => 'content', 'hero_subtitle' => 'content', 'about_text' => 'content',
        'experience_since' => 'content', 'diaspora_text' => 'content',

        'meta_title' => 'seo', 'meta_description' => 'seo',
    ];

    protected static ?array $loaded = null;

    public static function resetLoaded(): void
    {
        self::$loaded = null;
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$loaded !== null) {
            return self::$loaded;
        }

        try {
            $stored = Cache::rememberForever('settings.map', fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (\Throwable) {
            $stored = [];
        }

        $stored = array_filter($stored, fn ($v) => $v !== null);

        return self::$loaded = array_merge(self::DEFAULTS, $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return $all[$key] ?? $default ?? self::DEFAULTS[$key] ?? null;
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value, 'group' => self::GROUPS[$key] ?? 'general']
        );

        self::flush();
    }

    /** @param array<string, mixed> $values */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? null : (string) $value, 'group' => self::GROUPS[$key] ?? 'general']
            );
        }

        self::flush();
    }

    public static function flush(): void
    {
        self::$loaded = null;
        Cache::forget('settings.map');
        Cache::forget('api.site.payload');
        Cache::forget('api.site.payload.v2');
    }

    /** العملة الافتراضية التي اختارها صاحب المكتب (USD أو SYP). */
    public static function defaultCurrency(): Currency
    {
        return Currency::tryFrom((string) self::get('default_currency', Currency::USD->value)) ?? Currency::USD;
    }

    /**
     * تجهيز الإعدادات لإرسالها للواجهة الأمامية.
     *
     * @return array<string, mixed>
     */
    public static function forFrontend(): array
    {
        $all = self::all();

        return [
            'enable_properties' => $all['enable_properties'] ? '1' : '0',
            'enable_vehicles' => $all['enable_vehicles'] ? '1' : '0',
            'enable_projects' => $all['enable_projects'] ? '1' : '0',
            'office_name' => (string) $all['office_name'],
            'default_currency' => self::defaultCurrency()->value,
            'office_tagline' => (string) $all['office_tagline'],
            'office_logo' => self::mediaUrl($all['office_logo'] ?? null),
            'font_family' => (string) $all['font_family'],
            'primary_color' => (string) $all['primary_color'],
            'accent_color' => (string) $all['accent_color'],
            'background_color' => (string) $all['background_color'],
            'dark_background_color' => (string) $all['dark_background_color'],
            'phone_primary' => (string) $all['phone_primary'],
            'phone_secondary' => (string) $all['phone_secondary'],
            'whatsapp_number' => preg_replace('/\D+/', '', (string) $all['whatsapp_number']),
            'email' => (string) $all['email'],
            'address_text' => (string) $all['address_text'],
            'working_hours' => (string) $all['working_hours'],
            'facebook_url' => (string) $all['facebook_url'],
            'instagram_url' => (string) $all['instagram_url'],
            'telegram_url' => (string) $all['telegram_url'],
            'youtube_url' => (string) $all['youtube_url'],
            'office_latitude' => (float) $all['office_latitude'],
            'office_longitude' => (float) $all['office_longitude'],
            'hero_title' => (string) $all['hero_title'],
            'hero_subtitle' => (string) $all['hero_subtitle'],
            'about_text' => (string) $all['about_text'],
            'experience_since' => (string) $all['experience_since'],
            'diaspora_text' => (string) $all['diaspora_text'],
            'meta_title' => (string) $all['meta_title'],
            'meta_description' => (string) $all['meta_description'],
        ];
    }

    public static function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : '/storage/'.ltrim($path, '/');
    }
}
