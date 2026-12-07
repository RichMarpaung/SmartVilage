<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'family_card_id', 'is_pus', 'is_acceptor', 'contraceptive_type',
    'service_date', 'service_place', 'living_children_count', 'deceased_children_count',
    'first_marriage_age', 'notes', 'assessed_at', 'created_by',
])]
class FamilyPlanningRecord extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'is_pus' => 'boolean',
            'is_acceptor' => 'boolean',
            'service_date' => 'date',
            'assessed_at' => 'date',
            'living_children_count' => 'integer',
            'deceased_children_count' => 'integer',
            'first_marriage_age' => 'integer',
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
