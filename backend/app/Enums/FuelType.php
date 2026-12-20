<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum FuelType: string implements HasLabel
{
    use EnumHelpers;

    case Gasoline = 'gasoline';
    case Diesel = 'diesel';
    case Hybrid = 'hybrid';
    case Electric = 'electric';

    public function label(): string
    {
        return match ($this) {
            self::Gasoline => 'بنزين',
            self::Diesel => 'مازوت (ديزل)',
            self::Hybrid => 'هايبرد',
            self::Electric => 'كهربائي',
        };
    }
}
