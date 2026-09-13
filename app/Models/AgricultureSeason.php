<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'name', 'year', 'starts_at', 'ends_at', 'status', 'notes'])]
class AgricultureSeason extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'year' => 'integer'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }
}
