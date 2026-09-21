<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'village_id', 'code', 'name', 'category', 'source_level', 'source_name',
    'benefit_type', 'distribution_unit', 'default_benefit_value', 'recipient_quota',
    'period_label', 'starts_at', 'ends_at', 'application_opens_at', 'application_closes_at',
    'eligibility_notes', 'requires_musdes', 'required_special_category', 'status',
    'created_by', 'updated_by',
])]
class SocialAssistanceProgram extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'default_benefit_value' => 'decimal:2', 'recipient_quota' => 'integer',
            'starts_at' => 'date', 'ends_at' => 'date', 'application_opens_at' => 'date',
            'application_closes_at' => 'date', 'requires_musdes' => 'boolean',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(SocialAssistanceApplication::class);
    }
}
