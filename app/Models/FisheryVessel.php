<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'code', 'registration_number', 'name', 'type', 'gross_tonnage', 'material', 'status', 'notes'])]
class FisheryVessel extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['gross_tonnage' => 'decimal:2'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(FisheryVesselAssignment::class);
    }

    public function gears(): HasMany
    {
        return $this->hasMany(FisheryVesselGear::class);
    }
}
