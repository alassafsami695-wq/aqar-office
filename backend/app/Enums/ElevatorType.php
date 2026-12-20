<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ElevatorType: string implements HasLabel
{
    use EnumHelpers;

    case None = 'none';
    case Normal = 'normal';
    case Battery = 'battery';

    public function label(): string
    {
        return match ($this) {
            self::None => 'لا يوجد مصعد',
            self::Normal => 'مصعد يعمل',
            self::Battery => 'مصعد يعمل بالبطارية',
        };
    }
}
