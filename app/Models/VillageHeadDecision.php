<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'village_id', 'decision_number', 'decision_at', 'title', 'summary',
    'reported_number', 'reported_at', 'notes', 'created_by', 'updated_by',
])]
class VillageHeadDecision extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'decision_at' => 'date',
            'reported_at' => 'date',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
