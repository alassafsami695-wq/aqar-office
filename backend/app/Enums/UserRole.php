<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum UserRole: string implements HasLabel
{
    use EnumHelpers;

    case Admin = 'admin';
    case Agent = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'مدير المكتب',
            self::Agent => 'موظف',
        };
    }
}
