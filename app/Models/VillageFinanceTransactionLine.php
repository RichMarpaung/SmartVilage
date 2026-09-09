<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_finance_transaction_id', 'village_budget_line_id', 'amount', 'notes'])]
class VillageFinanceTransactionLine extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(VillageFinanceTransaction::class, 'village_finance_transaction_id');
    }

    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(VillageBudgetLine::class, 'village_budget_line_id');
    }
}
