<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'hamlet_id', 'community_unit_id', 'rt', 'rw', 'is_active'])]
class NeighborhoodUnit extends Model
{
    use HasFactory;
    use HasUid;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function communityUnit(): BelongsTo
    {
        return $this->belongsTo(CommunityUnit::class);
    }

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function areaGeometries(): HasMany
    {
        return $this->hasMany(AdministrativeAreaGeometry::class);
    }
}
