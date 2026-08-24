<?php

namespace App\Support;

final class SafeCsv
{
    public static function write($stream, array $row, string $separator = ';'): void
    {
        fputcsv($stream, array_map(self::sanitize(...), $row), $separator, '"', '');
    }

    public static function sanitize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/u', $value) === 1 ? "'".$value : $value;
    }
}
