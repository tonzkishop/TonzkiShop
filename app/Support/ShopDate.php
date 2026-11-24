<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;

final class ShopDate
{
    public const TIMEZONE = 'Asia/Manila';

    public static function localDate(?CarbonInterface $timestamp): ?string
    {
        return $timestamp?->copy()->setTimezone(self::TIMEZONE)->toDateString();
    }

    public static function parse(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, self::TIMEZONE)->setTimezone(self::TIMEZONE)->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
