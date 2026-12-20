<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum LeadSource: string implements HasLabel
{
    use EnumHelpers;

    case ContactForm = 'contact_form';
    case PropertyInquiry = 'property_inquiry';
    case ProjectInquiry = 'project_inquiry';
    case VehicleInquiry = 'vehicle_inquiry';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ContactForm => 'نموذج تواصل',
            self::PropertyInquiry => 'استفسار عن عقار',
            self::ProjectInquiry => 'استفسار عن مشروع',
            self::VehicleInquiry => 'استفسار عن سيارة',
            self::Other => 'أخرى',
        };
    }
}
