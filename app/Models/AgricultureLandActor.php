<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'agriculture_land_id', 'agriculture_farmer_id', 'role', 'valid_from', 'valid_until', 'share_percentage', 'is_active', 'notes'])]
class AgricultureLandActor extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_until' => 'date', 'share_percentage' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function land(): BelongsTo
    {
        return $this->belongsTo(AgricultureLand::class, 'agriculture_land_id');
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(AgricultureFarmer::class, 'agriculture_farmer_id');
    }
}
