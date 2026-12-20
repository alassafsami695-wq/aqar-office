<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PricePeriod: string implements HasLabel
{
    use EnumHelpers;

    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'شهرياً',
            self::Yearly => 'سنوياً',
        };
    }
}
