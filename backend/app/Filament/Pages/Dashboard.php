<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/**
 * لوحة التحكم الرئيسية مع شريط ترحيب مخصّص.
 */
class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.pages.dashboard';

    protected static bool $isDiscovered = false;

    /**
     * إخفاء الترويسة الافتراضية للصفحة (العنوان المكرر «لوحة التحكم»)
     * لأن لوحة التحكم تعرض شريط الترحيب المخصّص بدلاً منها.
     */
    public function getHeading(): string | Htmlable
    {
        return '';
    }
}
