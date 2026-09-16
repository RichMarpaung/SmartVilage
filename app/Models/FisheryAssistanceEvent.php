<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'fishery_assistance_application_id', 'actor_id', 'from_status', 'to_status', 'notes', 'occurred_at'])]
class FisheryAssistanceEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(FisheryAssistanceApplication::class, 'fishery_assistance_application_id');
    }
}
