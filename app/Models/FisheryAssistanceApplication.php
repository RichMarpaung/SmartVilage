<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'fishery_assistance_program_id', 'fishery_actor_id', 'fishery_group_id', 'requested_quantity', 'approved_quantity', 'proposal_notes', 'status', 'submitted_by', 'verified_by', 'verified_at', 'decided_by', 'decided_at', 'decision_notes'])]
class FisheryAssistanceApplication extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['requested_quantity' => 'decimal:3', 'approved_quantity' => 'decimal:3', 'verified_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(FisheryAssistanceProgram::class, 'fishery_assistance_program_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(FisheryActor::class, 'fishery_actor_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FisheryGroup::class, 'fishery_group_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(FisheryAssistanceDistribution::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(FisheryAssistanceEvent::class)->orderBy('occurred_at');
    }

    public function distributedQuantity(): float
    {
        return (float) $this->distributions()->sum('quantity');
    }
}
