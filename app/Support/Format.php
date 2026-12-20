<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class Format
{
    public static function rupiah(float|int|string|null $value, bool $withPrefix = true): string
    {
        $amount = (float) $value;
        $formatted = number_format(abs($amount), 0, ',', '.');
        $sign = $amount < 0 ? '-' : '';

        return $withPrefix ? "{$sign}Rp {$formatted}" : "{$sign}{$formatted}";
    }

    public static function percent(float|int|string|null $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, ',', '.').'%';
    }

    public static function date(CarbonInterface|string|null $value, string $format = 'd M Y'): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return ($value instanceof CarbonInterface ? $value : Carbon::parse($value))->translatedFormat($format);
    }

    public static function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = array_map(fn (string $part) => mb_substr($part, 0, 1), array_slice(array_filter($parts), 0, 2));

        return mb_strtoupper(implode('', $letters)) ?: '?';
    }
}
