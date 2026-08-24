<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'resident_id', 'type', 'document_number', 'issued_on', 'expires_on', 'source_type', 'source_reference', 'status', 'created_by'])]
class ResidentDocument extends Model
{
    use HasUid;

    public const TYPES = ['KTP_EL', 'KIA', 'KK', 'BIRTH_CERTIFICATE', 'DEATH_CERTIFICATE', 'MARRIAGE_CERTIFICATE', 'DIVORCE_CERTIFICATE', 'PASSPORT', 'RESIDENCE_PERMIT'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'expires_on' => 'date'];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ResidentDocumentVersion::class)->orderByDesc('version_number');
    }

    public function currentVersion(): HasMany
    {
        return $this->versions()->where('is_current', true);
    }
}
