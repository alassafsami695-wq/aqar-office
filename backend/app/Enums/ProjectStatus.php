<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProjectStatus: string implements HasLabel
{
    use EnumHelpers;

    case UnderConstruction = 'under_construction';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::UnderConstruction => 'قيد الإنشاء',
            self::Completed => 'مكتمل',
        };
    }
}
