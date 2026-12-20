<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum TransmissionType: string implements HasLabel
{
    use EnumHelpers;

    case Automatic = 'automatic';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Automatic => 'أوتوماتيك',
            self::Manual => 'عادي (جير عادي)',
        };
    }
}
