<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'agriculture_cultivation_id', 'harvested_at', 'quantity', 'unit', 'quality_grade', 'farmgate_price', 'notes', 'recorded_by'])]
class AgricultureHarvest extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['harvested_at' => 'date', 'quantity' => 'decimal:3', 'farmgate_price' => 'decimal:2'];
    }

    public function cultivation(): BelongsTo
    {
        return $this->belongsTo(AgricultureCultivation::class, 'agriculture_cultivation_id');
    }
}
