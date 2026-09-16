<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StuntingEnrollment extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'expected_delivery_at' => 'date', 'notes' => 'encrypted', 'birth_date_snapshot' => 'date'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(StuntingSubject::class, 'subject_id');
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class, 'family_card_id');
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(VillageOrganization::class, 'posyandu_id');
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(StuntingRecord::class, 'enrollment_id');
    }
}
