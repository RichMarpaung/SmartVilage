<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'agriculture_assistance_program_id', 'agriculture_farmer_id', 'agriculture_group_id', 'requested_quantity', 'proposal_notes', 'status', 'submitted_by', 'verified_by', 'verified_at', 'decided_by', 'decided_at', 'decision_notes'])]
class AgricultureAssistanceApplication extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['requested_quantity' => 'decimal:3', 'verified_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(AgricultureAssistanceProgram::class, 'agriculture_assistance_program_id');
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(AgricultureFarmer::class, 'agriculture_farmer_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AgricultureGroup::class, 'agriculture_group_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(AgricultureAssistanceDistribution::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AgricultureAssistanceEvent::class)->orderBy('occurred_at');
    }

    public function distributedQuantity(): float
    {
        return (float) $this->distributions()->sum('quantity');
    }
}
