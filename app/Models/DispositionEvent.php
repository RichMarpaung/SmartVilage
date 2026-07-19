<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'letter_disposition_id', 'actor_id', 'event_type', 'notes', 'payload', 'occurred_at'])]
class DispositionEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['payload' => 'array', 'occurred_at' => 'datetime'];
    }

    public function disposition(): BelongsTo
    {
        return $this->belongsTo(LetterDisposition::class, 'letter_disposition_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
