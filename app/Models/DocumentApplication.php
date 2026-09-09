<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'resident_id', 'submitted_by', 'document_type', 'status', 'external_reference', 'notes', 'completeness_notes', 'handled_by', 'submitted_at', 'sent_at', 'completed_at', 'received_at'])]
class DocumentApplication extends Model
{
    use HasUid;

    public const TYPES = ['KTP_EL', 'KIA', 'KK', 'BIRTH_CERTIFICATE', 'DEATH_CERTIFICATE', 'MARRIAGE_CERTIFICATE', 'DIVORCE_CERTIFICATE', 'PASSPORT', 'RESIDENCE_PERMIT'];

    public const STATUSES = ['DRAFT', 'DOCUMENTS_INCOMPLETE', 'DOCUMENTS_COMPLETE', 'SENT_TO_DUKCAPIL', 'IN_PROCESS', 'COMPLETED', 'DOCUMENT_RECEIVED'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'sent_at' => 'datetime', 'completed_at' => 'datetime', 'received_at' => 'datetime'];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DocumentApplicationEvent::class)->orderBy('occurred_at');
    }
}
