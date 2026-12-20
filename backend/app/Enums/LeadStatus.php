<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum LeadStatus: string implements HasLabel
{
    use EnumHelpers;

    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Contacted => 'تم التواصل',
            self::Qualified => 'عميل جدي',
            self::Closed => 'مغلق',
        };
    }
}
