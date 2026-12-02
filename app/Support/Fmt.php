<?php

namespace App\Support;

class Fmt
{
    public static function rp(float|int|string|null $value, int $decimals = 0): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return 'Rp '.number_format((float) $value, $decimals, ',', '.');
    }

    /** Angka tanpa nol di belakang koma: 1.500 / 0,25 / 208,33 */
    public static function qty(float|int|string|null $value, int $maxDecimals = 2): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        $s = number_format((float) $value, $maxDecimals, ',', '.');

        return str_contains($s, ',') ? rtrim(rtrim($s, '0'), ',') : $s;
    }

    public static function pct(float|int|string|null $value, int $decimals = 1): string
    {
        return $value === null ? '-' : number_format((float) $value, $decimals, ',', '.').' %';
    }
}
