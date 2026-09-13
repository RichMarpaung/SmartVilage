<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uid', 'bumdes_id', 'bumdes_unit_id', 'bumdes_party_id', 'bumdes_cash_account_id', 'number', 'type', 'transaction_date', 'due_date', 'status', 'description', 'total_amount', 'paid_amount', 'reversal_of_id', 'settlement_of_id', 'village_integration_type', 'village_reference_number', 'created_by', 'posted_by', 'posted_at', 'notes'])]
class BumdesTransaction extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'due_date' => 'date', 'posted_at' => 'datetime', 'total_amount' => 'decimal:2', 'paid_amount' => 'decimal:2'];
    }

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BumdesUnit::class, 'bumdes_unit_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(BumdesParty::class, 'bumdes_party_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(BumdesCashAccount::class, 'bumdes_cash_account_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BumdesTransactionLine::class);
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(BumdesJournalLine::class);
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    public function settlementOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'settlement_of_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(self::class, 'settlement_of_id');
    }

    public function outstandingAmount(): float
    {
        return max(0, (float) $this->total_amount - (float) $this->paid_amount);
    }
}
