<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'resident_id', 'livelihood_type', 'experience_years', 'is_active', 'notes'])]
class AgricultureFarmer extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['experience_years' => 'integer', 'is_active' => 'boolean'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function landAssignments(): HasMany
    {
        return $this->hasMany(AgricultureLandActor::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(AgricultureGroup::class, 'agriculture_group_members')
            ->withPivot(['role', 'joined_at', 'is_active'])->withTimestamps();
    }
}
