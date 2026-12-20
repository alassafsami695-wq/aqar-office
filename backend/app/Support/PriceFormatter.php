<?php

namespace App\Support;

use App\Enums\Currency;
use App\Enums\PricePeriod;

class PriceFormatter
{
    /**
     * تنسيق السعر حسب العملة، وإضافة الفترة للإيجارات (شهرياً / سنوياً).
     */
    public static function format(float|int|string|null $amount, Currency|string|null $currency = null, PricePeriod|string|null $period = null): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        $currency = $currency instanceof Currency ? $currency : (Currency::tryFrom((string) $currency) ?? Currency::USD);
        $period = $period instanceof PricePeriod ? $period : PricePeriod::tryFrom((string) $period);

        $amount = (float) $amount;
        $decimals = fmod($amount, 1.0) !== 0.0 ? 2 : 0;
        $number = number_format($amount, $decimals, '.', ',');

        $formatted = $currency === Currency::USD ? $number.' $' : $number.' ل.س';

        if ($period) {
            $formatted .= ' / '.$period->label();
        }

        return $formatted;
    }
}
