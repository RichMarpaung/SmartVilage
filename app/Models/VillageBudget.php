<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['uid', 'village_id', 'fiscal_year_id', 'status', 'notes', 'created_by', 'submitted_by', 'submitted_at', 'approved_by', 'approved_at', 'review_notes'])]
class VillageBudget extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FinanceFiscalYear::class, 'fiscal_year_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(VillageBudgetLine::class);
    }

    public function workflowEvents(): MorphMany
    {
        return $this->morphMany(FinanceWorkflowEvent::class, 'subject');
    }

    public function totalFor(string $type): string
    {
        return (string) $this->lines()->whereHas('accountCode', fn ($query) => $query->where('type', $type))->sum('amount');
    }
}
