<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum MediaType: string implements HasLabel
{
    use EnumHelpers;

    case Image = 'image';
    case Video = 'video';
    case Blueprint = 'blueprint';
    case Tour = 'tour';

    public function label(): string
    {
        return match ($this) {
            self::Image => 'صورة',
            self::Video => 'فيديو',
            self::Blueprint => 'مخطط معماري',
            self::Tour => 'جولة افتراضية',
        };
    }
}
