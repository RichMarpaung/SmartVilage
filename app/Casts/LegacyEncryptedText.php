<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/** Allows a rolling deployment before the legacy backfill is run. */
class LegacyEncryptedText implements CastsAttributes
{
    public const PREFIX = 'encrypted:v1:';

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return str_starts_with($value, self::PREFIX) ? Crypt::decryptString(substr($value, strlen(self::PREFIX))) : $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::PREFIX.Crypt::encryptString((string) $value);
    }
}
