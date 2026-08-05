<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'revenue_type_id', 'resident_id', 'family_card_id', 'bill_number', 'subject_name', 'subject_identifier', 'object_number', 'tax_year', 'period', 'amount_due', 'due_date', 'status', 'notes', 'created_by', 'cancelled_by', 'cancelled_at', 'cancellation_reason'])]
class VillageRevenueBill extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['amount_due' => 'decimal:2', 'due_date' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function revenueType(): BelongsTo
    {
        return $this->belongsTo(VillageRevenueType::class, 'revenue_type_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(VillageRevenuePayment::class, 'revenue_bill_id');
    }

    public function paidAmount(): float
    {
        return (float) ($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount'));
    }

    public function outstandingAmount(): float
    {
        return max(0, (float) $this->amount_due - $this->paidAmount());
    }
}
