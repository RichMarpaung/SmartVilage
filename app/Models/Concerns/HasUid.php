<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasUid
{
    public function initializeHasUid(): void
    {
        $this->usesUniqueIds = true;
    }

    /**
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uid'];
    }

    public function newUniqueId(): string
    {
        return (string) Str::ulid();
    }

    protected static function bootHasUid(): void
    {
        static::creating(function (Model $model): void {
            if (! $model->getAttribute('uid')) {
                $model->setAttribute('uid', (string) Str::ulid());
            }
        });
    }
}
