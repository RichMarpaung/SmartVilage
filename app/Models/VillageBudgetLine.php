<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_budget_id', 'finance_account_code_id', 'amount', 'notes'])]
class VillageBudgetLine extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(VillageBudget::class, 'village_budget_id');
    }

    public function accountCode(): BelongsTo
    {
        return $this->belongsTo(FinanceAccountCode::class, 'finance_account_code_id');
    }

    public function transactionLines(): HasMany
    {
        return $this->hasMany(VillageFinanceTransactionLine::class);
    }
}
