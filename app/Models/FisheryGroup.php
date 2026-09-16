<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'village_organization_id', 'code'])]
class FisheryGroup extends Model
{
    use HasUid;

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(VillageOrganization::class, 'village_organization_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(FisheryGroupMembership::class);
    }

    public function chairMembership(): HasMany
    {
        return $this->memberships()->where('role', 'CHAIR')->where('is_active', true);
    }

    public function getNameAttribute(): ?string
    {
        return $this->organization?->name;
    }

    public function getIsActiveAttribute(): bool
    {
        return (bool) $this->organization?->is_active;
    }
}
