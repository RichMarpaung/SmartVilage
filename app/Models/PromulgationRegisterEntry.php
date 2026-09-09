<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'village_regulation_id', 'publication_type', 'year', 'sequence', 'promulgated_at'])]
class PromulgationRegisterEntry extends Model
{
    use HasUid;

    protected static function booted(): void
    {
        static::saving(function (self $entry): void {
            if (! in_array($entry->publication_type, ['GAZETTE', 'NEWS'], true)) {
                throw new \LogicException('Jenis publikasi register tidak valid.');
            }
            $regulation = VillageRegulation::query()->findOrFail($entry->village_regulation_id);
            if ((int) $regulation->village_id !== (int) $entry->village_id) {
                throw new \LogicException('Desa peraturan tidak sesuai dengan desa buku pengundangan.');
            }
        });
    }

    protected function casts(): array
    {
        return ['promulgated_at' => 'date'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function regulation(): BelongsTo
    {
        return $this->belongsTo(VillageRegulation::class, 'village_regulation_id');
    }
}
