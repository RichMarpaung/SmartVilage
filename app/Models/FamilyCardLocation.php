<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'family_card_id', 'village_id', 'latitude', 'longitude', 'accuracy_meters', 'source', 'privacy_consent_reference', 'notes', 'is_current', 'recorded_by', 'recorded_at'])]
class FamilyCardLocation extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'is_current' => 'boolean', 'recorded_at' => 'datetime'];
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
