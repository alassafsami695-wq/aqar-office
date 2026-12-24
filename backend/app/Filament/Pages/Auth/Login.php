<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

/**
 * صفحة تسجيل الدخول المخصّصة للوحة التحكم (تصميم مقسوم بهوية المكتب).
 */
class Login extends BaseLogin
{
    protected static string $view = 'filament.pages.auth.login';

    public function mount(): void
    {
        if (request()->boolean('office')) {
            session()->put('url.intended', url('/office-api/enter'));
        }

        parent::mount();
    }

    public function getHeading(): string | Htmlable
    {
        return '';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return null;
    }

    public function hasLogo(): bool
    {
        return false;
    }
}
