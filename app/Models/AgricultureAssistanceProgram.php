<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'name', 'type', 'distribution_unit', 'period', 'opens_at', 'closes_at', 'eligibility_notes', 'status'])]
class AgricultureAssistanceProgram extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['opens_at' => 'date', 'closes_at' => 'date'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(AgricultureAssistanceApplication::class);
    }
}
