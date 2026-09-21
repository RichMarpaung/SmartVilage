<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uid', 'revenue_bill_id', 'receipt_number', 'paid_at', 'amount', 'payment_method', 'reference_number', 'proof_disk', 'proof_path', 'proof_original_name', 'notes', 'status', 'received_by', 'verified_by', 'verified_at', 'voided_by', 'voided_at', 'void_reason', 'village_finance_transaction_id', 'version'])]
class VillageRevenuePayment extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['paid_at' => 'date', 'amount' => 'decimal:2', 'verified_at' => 'datetime', 'voided_at' => 'datetime'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(VillageRevenueBill::class, 'revenue_bill_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(VillageRevenuePaymentEvidence::class);
    }

    public function currentEvidence(): HasOne
    {
        return $this->hasOne(VillageRevenuePaymentEvidence::class)->where('is_current', true)->latestOfMany();
    }
}
