<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'family_card_id', 'welfare_category', 'joins_bkb', 'joins_bkr', 'joins_bkl',
    'joins_uppka', 'joins_pik_r', 'economic_resilience_status', 'social_resilience_status',
    'psychological_resilience_status', 'environmental_resilience_status',
    'resilience_notes', 'assessed_at', 'created_by',
])]
class FamilyResilienceRecord extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'joins_bkb' => 'boolean',
            'joins_bkr' => 'boolean',
            'joins_bkl' => 'boolean',
            'joins_uppka' => 'boolean',
            'joins_pik_r' => 'boolean',
            'assessed_at' => 'date',
        ];
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
