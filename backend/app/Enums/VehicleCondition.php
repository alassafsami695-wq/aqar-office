<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum VehicleCondition: string implements HasLabel
{
    use EnumHelpers;

    case New = 'new';
    case Used = 'used';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Used => 'مستعمل',
        };
    }
}
