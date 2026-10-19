<?php

namespace App\Support;

/**
 * Formats amounts in the shop's currency: Philippine peso.
 */
class Money
{
    public const CODE = 'PHP';

    public const SYMBOL = '₱';

    public static function symbol(): string
    {
        return self::SYMBOL;
    }

    public static function format(float|int|string|null $amount, int $decimals = 2): string
    {
        $amount = (float) $amount;
        $sign = $amount < 0 ? '-' : '';

        return $sign.self::SYMBOL.number_format(abs($amount), $decimals);
    }
}
