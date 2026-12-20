<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum VehicleStatus: string implements HasLabel
{
    use EnumHelpers;

    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'متاحة',
            self::Reserved => 'محجوزة',
            self::Sold => 'مباعة',
        };
    }
}
