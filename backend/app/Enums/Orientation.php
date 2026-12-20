<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum Orientation: string implements HasLabel
{
    use EnumHelpers;

    case Qibli = 'qibli';
    case Bahri = 'bahri';
    case Sharqi = 'sharqi';
    case Gharbi = 'gharbi';

    public function label(): string
    {
        return match ($this) {
            self::Qibli => 'قبلي',
            self::Bahri => 'بحري',
            self::Sharqi => 'شرقي',
            self::Gharbi => 'غربي',
        };
    }
}
