<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum BodyType: string implements HasLabel
{
    use EnumHelpers;

    case Sedan = 'sedan';
    case Suv = 'suv';
    case Hatchback = 'hatchback';
    case Pickup = 'pickup';
    case Van = 'van';
    case Coupe = 'coupe';
    case Convertible = 'convertible';
    case Wagon = 'wagon';
    case Truck = 'truck';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Sedan => 'سيدان',
            self::Suv => 'دفع رباعي / SUV',
            self::Hatchback => 'هاتشباك',
            self::Pickup => 'بيك آب',
            self::Van => 'فان',
            self::Coupe => 'كوبيه',
            self::Convertible => 'كشف',
            self::Wagon => 'ستيشن',
            self::Truck => 'شاحنة',
            self::Other => 'أخرى',
        };
    }
}
