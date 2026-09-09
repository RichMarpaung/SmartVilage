<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uid', 'outgoing_letter_id', 'channel', 'destination', 'notes', 'proof_disk', 'proof_path', 'distributed_by', 'distributed_at'])]
class LetterDistribution extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['distributed_at' => 'datetime'];
    }

    public function outgoingLetter(): BelongsTo
    {
        return $this->belongsTo(OutgoingLetter::class);
    }

    public function expeditionRegisterEntry(): HasOne
    {
        return $this->hasOne(ExpeditionRegisterEntry::class);
    }
}
