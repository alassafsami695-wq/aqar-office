<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class ListingPrice
{
    public static function filter(Builder $query, Request $request): void
    {
        $amount = ['nullable', 'regex:/^[0-9]{1,16}(\.[0-9]{1,2})?$/D'];
        $request->validate([
            'min_price' => $amount, 'max_price' => $amount,
            'currency' => 'nullable|in:USD,SYP',
            'listing_type' => 'nullable|in:sale,rent',
        ]);
        $min = $request->query('min_price');
        $max = $request->query('max_price');
        if ($min !== null && $max !== null && strcmp(self::cents($min), self::cents($max)) > 0) {
            throw ValidationException::withMessages(['max_price' => 'Maximum price is below minimum price.']);
        }
        if ($min !== null || $max !== null) {
            $query->where('currency', $request->query('currency') ?: Settings::defaultCurrency()->value);
            if ($min !== null) {
                $query->where('price', '>=', $min);
            }
            if ($max !== null) {
                $query->where('price', '<=', $max);
            }
        } elseif ($request->filled('currency')) {
            $query->where('currency', $request->query('currency'));
        }
    }

    private static function cents(string $value): string
    {
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '');

        return str_pad($whole, 16, '0', STR_PAD_LEFT).str_pad($fraction, 2, '0');
    }
}
