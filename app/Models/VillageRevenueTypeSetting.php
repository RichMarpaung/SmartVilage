<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'village_id', 'revenue_type_id', 'legal_basis_source',
    'village_regulation_id', 'legal_basis_reference', 'manual_reference_reason',
    'is_enabled', 'is_payable_in_village', 'review_status', 'reviewed_by',
    'reviewed_at', 'review_notes', 'activated_by', 'activated_at',
    'deactivated_by', 'deactivated_at', 'deactivation_reason',
])]
class VillageRevenueTypeSetting extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean', 'is_payable_in_village' => 'boolean',
            'reviewed_at' => 'datetime', 'activated_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function revenueType(): BelongsTo
    {
        return $this->belongsTo(VillageRevenueType::class);
    }

    public function regulation(): BelongsTo
    {
        return $this->belongsTo(VillageRegulation::class, 'village_regulation_id');
    }
}
