<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'code', 'name', 'category', 'authority_type', 'billing_cycle', 'requires_object', 'requires_survey', 'requires_photo', 'default_due_days', 'object_number_label', 'description', 'is_system', 'is_active'])]
class VillageRevenueType extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['requires_object' => 'boolean', 'requires_survey' => 'boolean', 'requires_photo' => 'boolean', 'default_due_days' => 'integer', 'is_system' => 'boolean', 'is_active' => 'boolean'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(VillageRevenueBill::class, 'revenue_type_id');
    }

    public function settings(): HasMany
    {
        return $this->hasMany(VillageRevenueTypeSetting::class, 'revenue_type_id');
    }
}
