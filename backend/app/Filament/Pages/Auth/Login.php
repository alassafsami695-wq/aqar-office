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

    protected function getRememberFormComponent(): \Filament\Forms\Components\Component
    {
        return \Filament\Forms\Components\TextInput::make('otp')
            ->label('رمز المصادقة أو الاستعادة إن كان مفعّلاً')->autocomplete('one-time-code')->maxLength(64);
    }

    public function authenticate(): ?\Filament\Http\Responses\Auth\Contracts\LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (\DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }
        $data = $this->form->getState();
        $credentials = $this->getCredentialsFromFormData($data) + ['is_active' => true];
        $panel = \Filament\Facades\Filament::getCurrentPanel();
        if (! \Filament\Facades\Filament::auth()->attemptWhen($credentials, fn ($user) =>
            $user->canAccessPanel($panel) && \App\Support\OfficeAccess::verify($user, $data['otp'] ?? '')
        )) {
            $this->throwFailureValidationException();
        }
        session()->regenerate();

        return app(\Filament\Http\Responses\Auth\Contracts\LoginResponse::class);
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
