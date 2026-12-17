<?php

namespace App\Support;

/** Decimal-safe helpers on numeric strings. Money never passes through floats. */
class Decimal
{
    /** Round half away from zero. */
    public static function round(string $value, int $scale = 2): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';
        $sign = bccomp($value, '0', 12) < 0 ? '-' : '';

        return bcadd($value, $sign.$half, $scale);
    }

    /** Thousands-grouped money, e.g. "PKR 12,500.00". */
    public static function money(string|int|null $value, ?string $currency = 'PKR'): string
    {
        $value = self::round((string) ($value ?? '0'));
        $negative = str_starts_with($value, '-');
        [$whole, $fraction] = explode('.', ltrim($value, '-'));
        $whole = preg_replace('/\B(?=(\d{3})+$)/', ',', $whole);

        return trim(($currency ?? '').' '.($negative ? '-' : '').$whole.'.'.$fraction);
    }

    /** Drop trailing zeros: "2.500" => "2.5", "10.000" => "10". */
    public static function trim(string|int|null $value): string
    {
        $value = (string) ($value ?? '0');

        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
