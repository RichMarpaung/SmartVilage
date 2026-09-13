<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bumdes_transaction_id', 'account_code', 'account_name', 'debit', 'credit'])]
class BumdesJournalLine extends Model
{
    protected function casts(): array
    {
        return ['debit' => 'decimal:2', 'credit' => 'decimal:2'];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(BumdesTransaction::class, 'bumdes_transaction_id');
    }
}
