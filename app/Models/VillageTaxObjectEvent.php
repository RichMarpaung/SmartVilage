<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'tax_object_id', 'actor_id', 'action', 'from_status', 'to_status', 'notes', 'metadata', 'occurred_at'])]
class VillageTaxObjectEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['metadata' => 'array', 'occurred_at' => 'datetime'];
    }

    public function taxObject(): BelongsTo
    {
        return $this->belongsTo(VillageTaxObject::class, 'tax_object_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
