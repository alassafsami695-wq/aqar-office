<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum Finishing: string implements HasLabel
{
    use EnumHelpers;

    case OnSkeleton = 'on_skeleton';
    case Old = 'old';
    case Good = 'good';
    case SemiDeluxe = 'semi_deluxe';
    case SuperDeluxe = 'super_deluxe';

    public function label(): string
    {
        return match ($this) {
            self::OnSkeleton => 'على العظم',
            self::Old => 'إكساء قديم',
            self::Good => 'إكساء جيد',
            self::SemiDeluxe => 'نصف ديلوكس',
            self::SuperDeluxe => 'سوبر ديلوكس',
        };
    }
}
