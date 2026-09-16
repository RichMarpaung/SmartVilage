<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'fishery_actor_id', 'type', 'valid_from', 'valid_until', 'is_active'])]
class FisheryActorActivity extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_until' => 'date', 'is_active' => 'boolean'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(FisheryActor::class, 'fishery_actor_id');
    }
}
