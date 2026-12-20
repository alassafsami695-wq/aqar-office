<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * نوع الملكية (الفراغ) — حقل إلزامي في كل إعلان.
 */
enum OwnershipType: string implements HasLabel
{
    use EnumHelpers;

    case GreenTabo = 'green_tabo';
    case CourtJudgment = 'court_judgment';
    case IrrevocablePoa = 'irrevocable_poa';
    case SharesTabo = 'shares_tabo';
    case HousingTabo = 'housing_tabo';
    case Agricultural = 'agricultural';

    public function label(): string
    {
        return match ($this) {
            self::GreenTabo => 'طابو أخضر',
            self::CourtJudgment => 'حكم محكمة',
            self::IrrevocablePoa => 'وكالة كاتب عدل غير قابلة للعزل',
            self::SharesTabo => 'طابو أسهم / شيوع',
            self::HousingTabo => 'طابو إسكان',
            self::Agricultural => 'زراعي',
        };
    }
}
