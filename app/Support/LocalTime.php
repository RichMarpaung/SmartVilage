<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;

class LocalTime
{
    public static function timezone(): string
    {
        return (string) config('app.display_timezone', 'Asia/Makassar');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    public static function fromInput(?string $value): ?CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return CarbonImmutable::parse($value, self::timezone())->utc();
    }

    public static function display(DateTimeInterface|string|null $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof CarbonInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse($value, config('app.timezone', 'UTC'));

        return $date->setTimezone(self::timezone());
    }

    public static function input(DateTimeInterface|string|null $value): string
    {
        return self::display($value)?->format('Y-m-d\TH:i') ?? '';
    }

    public static function format(DateTimeInterface|string|null $value, string $format = 'd/m/Y H:i'): string
    {
        $formatted = self::display($value)?->translatedFormat($format);

        return $formatted ? $formatted.' WITA' : '-';
    }
}
