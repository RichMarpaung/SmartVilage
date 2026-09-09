<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    public static function toCents(int|float|string|null $value): int
    {
        $normalized = str_replace(['Rp', ' '], '', trim((string) $value));
        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (str_contains($normalized, ',')) {
            $normalized = str_replace(',', '.', $normalized);
        } elseif (substr_count($normalized, '.') > 1 || (str_contains($normalized, '.') && ! preg_match('/\.\d{1,2}$/', $normalized))) {
            $normalized = str_replace('.', '', $normalized);
        }
        if (! preg_match('/^-?\d+(?:\.\d{1,2})?$/', $normalized)) {
            throw new InvalidArgumentException('Nilai uang tidak valid.');
        }

        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '-');
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '');
        if (strlen(ltrim($whole, '0')) > 16) {
            throw new InvalidArgumentException('Nilai uang terlalu besar.');
        }
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        return $negative ? -$cents : $cents;
    }

    public static function decimal(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
