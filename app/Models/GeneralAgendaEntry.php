<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'year', 'sequence', 'direction', 'incoming_letter_id', 'outgoing_letter_id', 'event_date'])]
class GeneralAgendaEntry extends Model
{
    use HasUid;

    protected static function booted(): void
    {
        static::saving(function (self $entry): void {
            $hasIncoming = filled($entry->incoming_letter_id);
            $hasOutgoing = filled($entry->outgoing_letter_id);
            if ($hasIncoming === $hasOutgoing) {
                throw new \LogicException('Entri Buku Agenda harus memiliki tepat satu sumber surat.');
            }

            $source = $hasIncoming
                ? IncomingLetter::query()->findOrFail($entry->incoming_letter_id)
                : OutgoingLetter::query()->findOrFail($entry->outgoing_letter_id);
            if ((int) $source->village_id !== (int) $entry->village_id) {
                throw new \LogicException('Desa sumber surat tidak sesuai dengan desa Buku Agenda.');
            }
            $expectedDirection = $hasIncoming ? 'INCOMING' : 'OUTGOING';
            if ($entry->direction !== $expectedDirection) {
                throw new \LogicException('Jenis arah Buku Agenda tidak sesuai dengan sumber surat.');
            }
        });
    }

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function incomingLetter(): BelongsTo
    {
        return $this->belongsTo(IncomingLetter::class);
    }

    public function outgoingLetter(): BelongsTo
    {
        return $this->belongsTo(OutgoingLetter::class);
    }
}
