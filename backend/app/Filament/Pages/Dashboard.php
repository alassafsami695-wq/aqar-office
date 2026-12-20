<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * لوحة التحكم الرئيسية مع شريط ترحيب مخصّص.
 */
class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.pages.dashboard';

    protected static bool $isDiscovered = false;
}
