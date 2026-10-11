<?php

namespace App\Support;

use App\Models\StoreSetting;

/**
 * Formats amounts in the store's configured currency (Settings → Currency).
 */
class Money
{
    private const SYMBOLS = [
        'USD' => '$',
        'EUR' => '€',
        'PHP' => '₱',
    ];

    /**
     * Currency symbol for the current store, looked up once per request.
     */
    public static function symbol(): string
    {
        $attributes = request()->attributes;

        if (! $attributes->has('currency_symbol')) {
            $code = StoreSetting::getSettings()->currency;
            $attributes->set('currency_symbol', self::SYMBOLS[$code] ?? '$');
        }

        return $attributes->get('currency_symbol');
    }

    public static function format(float|int|string|null $amount, int $decimals = 2): string
    {
        $amount = (float) $amount;
        $sign = $amount < 0 ? '-' : '';

        return $sign.self::symbol().number_format(abs($amount), $decimals);
    }
}
