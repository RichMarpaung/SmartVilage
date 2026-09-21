<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'revenue_type_id', 'fiscal_year_id', 'village_budget_line_id', 'is_active', 'valid_from', 'valid_until', 'created_by', 'approved_by', 'approved_at'])]
class VillageRevenueFinanceMapping extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'valid_from' => 'date', 'valid_until' => 'date', 'approved_at' => 'datetime'];
    }

    public function revenueType(): BelongsTo
    {
        return $this->belongsTo(VillageRevenueType::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FinanceFiscalYear::class);
    }

    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(VillageBudgetLine::class, 'village_budget_line_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
