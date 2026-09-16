<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'resident_id', 'experience_years', 'is_active', 'notes'])]
class FisheryActor extends Model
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
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(FisheryActorActivity::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(FisheryGroupMembership::class);
    }
}
