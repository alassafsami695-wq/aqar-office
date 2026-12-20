<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ListingType: string implements HasLabel
{
    use EnumHelpers;

    case Sale = 'sale';
    case Rent = 'rent';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'للبيع',
            self::Rent => 'للإيجار',
        };
    }
}
