<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'bumdes_id', 'bumdes_unit_id', 'village_asset_id', 'code', 'name', 'ownership', 'acquired_at', 'acquisition_value', 'location', 'condition', 'person_in_charge', 'notes'])]
class BumdesAsset extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['acquired_at' => 'date', 'acquisition_value' => 'decimal:2'];
    }

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BumdesUnit::class, 'bumdes_unit_id');
    }

    public function villageAssetLiteral(): BelongsTo
    {
        return $this->belongsTo(VillageAsset::class, 'village_asset_id');
    }
}
