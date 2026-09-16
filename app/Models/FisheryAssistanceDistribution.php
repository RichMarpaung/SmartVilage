<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'fishery_assistance_application_id', 'distributed_at', 'quantity', 'notes', 'distributed_by'])]
class FisheryAssistanceDistribution extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['distributed_at' => 'date', 'quantity' => 'decimal:3'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(FisheryAssistanceApplication::class, 'fishery_assistance_application_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }
}
