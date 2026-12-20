<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum Currency: string implements HasLabel
{
    use EnumHelpers;

    case USD = 'USD';
    case SYP = 'SYP';

    public function label(): string
    {
        return match ($this) {
            self::USD => 'دولار أمريكي',
            self::SYP => 'ليرة سورية',
        };
    }

    public static function optionsWithSymbol(): array
    {
        $out = [];

        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label().' ('.$case->symbol().')';
        }

        return $out;
    }

    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::SYP => 'ل.س',
        };
    }
}
