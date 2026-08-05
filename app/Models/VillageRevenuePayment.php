<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'revenue_bill_id', 'receipt_number', 'paid_at', 'amount', 'payment_method', 'reference_number', 'proof_disk', 'proof_path', 'proof_original_name', 'notes', 'received_by'])]
class VillageRevenuePayment extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['paid_at' => 'date', 'amount' => 'decimal:2'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(VillageRevenueBill::class, 'revenue_bill_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
