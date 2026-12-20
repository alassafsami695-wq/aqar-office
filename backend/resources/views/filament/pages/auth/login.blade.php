@php
    $officeName = (string) \App\Support\Settings::get('office_name', 'مكتب الشام العقاري');
    $officeTagline = (string) \App\Support\Settings::get('office_tagline', '');
    $officeLogo = \App\Support\Settings::mediaUrl(\App\Support\Settings::get('office_logo'));
    $siteUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/');
@endphp

<div class="aq-login-shell">
<div class="aq-login">
    <aside class="aq-login-brand">
        <div class="aq-login-brand-glow" aria-hidden="true"></div>

        <div class="aq-login-brand-top">
            <a href="{{ $siteUrl }}" class="aq-login-logo">
                @if ($officeLogo)
                    <span class="aq-login-logo-mark aq-login-logo-mark--img">
                        <img src="{{ $officeLogo }}" alt="{{ $officeName }}" />
                    </span>
                @else
                    <span class="aq-login-logo-mark">
                        <x-filament::icon icon="heroicon-o-building-office-2" class="h-6 w-6" />
                    </span>
                @endif
                <span class="aq-login-logo-name">{{ $officeName }}</span>
            </a>

            @if (filled($officeTagline))
                <p class="aq-login-tagline">{{ $officeTagline }}</p>
            @endif
        </div>

        <div class="aq-login-brand-body">
            <h2>كل عقاراتك ومشاريعك<br />في مكان واحد.</h2>
            <p>
                أدر العقارات، تابع العملاء المحتملين، واطّلع على إحصائيات موقعك
                من لوحة تحكم واحدة أنيقة وسريعة.
            </p>
        </div>

        <ul class="aq-login-features">
            <li>
                <x-filament::icon icon="heroicon-m-check-circle" class="h-5 w-5" />
                إدارة كاملة للعقارات والصور والوسائط
            </li>
            <li>
                <x-filament::icon icon="heroicon-m-check-circle" class="h-5 w-5" />
                متابعة العملاء المحتملين والطلبات
            </li>
            <li>
                <x-filament::icon icon="heroicon-m-check-circle" class="h-5 w-5" />
                إحصائيات المشاهدات ونقرات التواصل
            </li>
        </ul>

        <a href="{{ $siteUrl }}" class="aq-login-back">
            <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4" />
            العودة إلى الموقع
        </a>
    </aside>

    <main class="aq-login-form">
        <div class="aq-login-form-head">
            <span class="aq-login-eyebrow">لوحة التحكم</span>
            <h1>مرحباً بعودتك 👋</h1>
            <p>سجّل الدخول للوصول إلى لوحة إدارة {{ $officeName }}</p>
        </div>

        <x-filament-panels::form id="form" wire:submit="authenticate">
            {{ $this->form }}

            <x-filament-panels::form.actions
                :actions="$this->getCachedFormActions()"
                :full-width="$this->hasFullWidthFormActions()"
            />
        </x-filament-panels::form>

        <p class="aq-login-footnote">
            محمي بتشفير آمن — جميع الحقوق محفوظة © {{ date('Y') }} {{ $officeName }}
        </p>
    </main>
</div>

<x-filament-actions::modals />
</div>
