<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Support\Settings;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $hex = static function (?string $value, string $fallback): string {
            $value = trim((string) $value);

            return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? strtolower($value) : $fallback;
        };

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->profile()
            // الوضع الفاتح هو الافتراضي، مع إمكانية التبديل للوضع الداكن من قائمة المستخدم
            ->darkMode(true)
            ->defaultThemeMode(ThemeMode::Light)
            ->brandName(fn () => (string) Settings::get('office_name', 'لوحة تحكم المكتب'))
            ->brandLogo(fn () => Settings::mediaUrl(Settings::get('office_logo')) ?: null)
            ->brandLogoHeight('2.25rem')
            ->favicon(fn () => Settings::mediaUrl(Settings::get('office_logo')) ?: null)
            ->colors(fn () => [
                'primary' => Color::hex($hex(Settings::get('primary_color'), '#0b5d4e')),
                'gray' => Color::Slate,
                'info' => Color::Sky,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->font('Cairo', url: 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap')
            ->navigationGroups([
                'العقارات',
                'السيارات',
                'العملاء',
                'الإعدادات',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->userMenuItems([
                'visit_site' => MenuItem::make()
                    ->label('زيارة الموقع')
                    ->icon('heroicon-o-globe-alt')
                    ->url(fn () => \App\Support\Platform::frontendUrl())
                    ->openUrlInNewTab(),
            ])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.partials.theme'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.partials.head'))
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn () => view('filament.partials.topbar-actions'))
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn () => view('filament.partials.scripts'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.partials.sidebar-footer'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                \App\Http\Middleware\CurrentAccount::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
