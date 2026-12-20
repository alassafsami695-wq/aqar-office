<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PaymentMethod: string implements HasLabel
{
    use EnumHelpers;

    case Cash = 'cash';
    case Installment = 'installment';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'كاش',
            self::Installment => 'تقسيط',
            self::Both => 'كاش أو تقسيط',
        };
    }
}
