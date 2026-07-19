<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'name'])]
class Hamlet extends Model
{
    use HasFactory;
    use HasUid;

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function neighborhoodUnits(): HasMany
    {
        return $this->hasMany(NeighborhoodUnit::class);
    }

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }
}
