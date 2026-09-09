<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'hamlet_id', 'community_unit_id', 'neighborhood_unit_id', 'type', 'name', 'description', 'is_active'])]
class AdministrativeAddressArea extends Model
{
    use HasUid;

    public const TYPES = ['ENVIRONMENT' => 'Lingkungan', 'BLOCK' => 'Blok', 'COMPLEX' => 'Komplek', 'HOUSING' => 'Perumahan'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function communityUnit(): BelongsTo
    {
        return $this->belongsTo(CommunityUnit::class);
    }

    public function neighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class);
    }

    public function areaGeometries(): HasMany
    {
        return $this->hasMany(AdministrativeAreaGeometry::class);
    }
}
