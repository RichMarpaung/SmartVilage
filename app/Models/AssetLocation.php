<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'code', 'name', 'description', 'is_active', 'created_by', 'updated_by'])]
class AssetLocation extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(VillageAsset::class);
    }
}
