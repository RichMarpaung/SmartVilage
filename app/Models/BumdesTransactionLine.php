<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bumdes_transaction_id', 'bumdes_product_id', 'description', 'quantity', 'unit_price', 'subtotal', 'cost_amount'])]
class BumdesTransactionLine extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2', 'cost_amount' => 'decimal:2'];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(BumdesTransaction::class, 'bumdes_transaction_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(BumdesProduct::class, 'bumdes_product_id');
    }
}
