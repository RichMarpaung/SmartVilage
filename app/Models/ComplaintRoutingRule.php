<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'complaint_category_id', 'urgency', 'response_sla_minutes', 'resolution_sla_minutes', 'is_active', 'updated_by'])]
class ComplaintRoutingRule extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'complaint_category_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(ComplaintRoutingRecipient::class);
    }
}
