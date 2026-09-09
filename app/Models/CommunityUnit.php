<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'hamlet_id', 'number', 'name', 'is_active'])]
class CommunityUnit extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function neighborhoodUnits(): HasMany
    {
        return $this->hasMany(NeighborhoodUnit::class);
    }

    public function areaGeometries(): HasMany
    {
        return $this->hasMany(AdministrativeAreaGeometry::class);
    }
}
