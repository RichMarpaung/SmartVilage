<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['uid', 'village_id', 'village_organization_id', 'code', 'chair_farmer_id'])]
class AgricultureGroup extends Model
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

    public function chair(): BelongsTo
    {
        return $this->belongsTo(AgricultureFarmer::class, 'chair_farmer_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(AgricultureFarmer::class, 'agriculture_group_members')->withPivot(['role', 'joined_at', 'is_active'])->withTimestamps();
    }

    public function getNameAttribute(): ?string
    {
        return $this->organization?->name;
    }

    public function getLegalBasisNumberAttribute(): ?string
    {
        return $this->organization?->legal_basis_number;
    }

    public function getEstablishedAtAttribute(): mixed
    {
        return $this->organization?->established_at;
    }

    public function getIsActiveAttribute(): bool
    {
        return (bool) $this->organization?->is_active;
    }

    public function getNotesAttribute(): ?string
    {
        return $this->organization?->notes;
    }
}
