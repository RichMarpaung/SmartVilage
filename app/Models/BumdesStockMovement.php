<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'bumdes_id', 'bumdes_product_id', 'bumdes_transaction_id', 'type', 'quantity', 'balance_after', 'movement_date', 'notes', 'created_by'])]
class BumdesStockMovement extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'balance_after' => 'decimal:3', 'movement_date' => 'date'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(BumdesProduct::class, 'bumdes_product_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(BumdesTransaction::class, 'bumdes_transaction_id');
    }
}
