<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PropertyStatus: string implements HasLabel
{
    use EnumHelpers;

    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'متاح',
            self::Reserved => 'محجوز',
            self::Sold => 'مباع',
        };
    }
}
