<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'uid', 'village_id', 'agenda_number', 'agenda_year', 'agenda_sequence',
    'letter_number', 'sender_name', 'sender_institution', 'letter_date',
    'received_date', 'subject', 'summary', 'classification_code',
    'security_level', 'priority', 'status', 'created_by', 'registered_by',
    'registered_at', 'completed_by', 'completed_at', 'archived_by', 'archived_at',
])]
class IncomingLetter extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'received_date' => 'date',
            'registered_at' => 'datetime',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(IncomingLetterAttachment::class);
    }

    public function dispositions(): HasMany
    {
        return $this->hasMany(LetterDisposition::class);
    }

    public function generalAgendaEntry(): HasOne
    {
        return $this->hasOne(GeneralAgendaEntry::class);
    }
}
