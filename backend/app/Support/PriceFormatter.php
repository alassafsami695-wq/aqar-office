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

        $decimal = is_float($amount) ? number_format($amount, 2, '.', '') : (string) $amount;
        [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '');
        $number = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);
        if (trim($fraction, '0') !== '') {
            $number .= '.'.str_pad($fraction, 2, '0');
        }

        $formatted = $currency === Currency::USD ? $number.' $' : $number.' ل.س';

        if ($period) {
            $formatted .= ' / '.$period->label();
        }

        return $formatted;
    }
}
