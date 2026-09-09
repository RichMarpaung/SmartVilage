<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'letter_distribution_id', 'year', 'sequence'])]
class ExpeditionRegisterEntry extends Model
{
    use HasUid;

    protected static function booted(): void
    {
        static::saving(function (self $entry): void {
            $distribution = LetterDistribution::query()->with('outgoingLetter')->findOrFail($entry->letter_distribution_id);
            if ((int) $distribution->outgoingLetter?->village_id !== (int) $entry->village_id) {
                throw new \LogicException('Desa distribusi surat tidak sesuai dengan desa Buku Ekspedisi.');
            }
        });
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(LetterDistribution::class, 'letter_distribution_id');
    }
}
