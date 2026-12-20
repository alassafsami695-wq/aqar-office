<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum EventType: string implements HasLabel
{
    use EnumHelpers;

    case View = 'view';
    case WhatsappClick = 'whatsapp_click';
    case CallClick = 'call_click';
    case Share = 'share';

    public function label(): string
    {
        return match ($this) {
            self::View => 'مشاهدة',
            self::WhatsappClick => 'نقرة واتساب',
            self::CallClick => 'نقرة اتصال',
            self::Share => 'مشاركة',
        };
    }
}
