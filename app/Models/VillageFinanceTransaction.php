<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'uid', 'village_id', 'fiscal_year_id', 'cash_account_id', 'transaction_number', 'transaction_type',
    'transaction_date', 'status', 'payee_type', 'payee_id', 'payee_name_snapshot', 'manual_payee_reason',
    'description', 'notes', 'tax_type', 'tax_amount', 'tax_billing_code', 'tax_ntpn', 'tax_paid_at',
    'spj_document_path', 'spj_verified_at', 'spj_verified_by',
    'reversal_of_id', 'created_by', 'submitted_by', 'submitted_at', 'approved_by',
    'approved_at', 'posted_by', 'posted_at', 'reversed_by', 'reversed_at', 'review_notes',
])]
class VillageFinanceTransaction extends Model
{
    use HasUid;

    public const TAX_TYPES = [
        'NONE' => 'Tanpa Potongan Pajak',
        'PPN' => 'PPN (11%)',
        'PPH_21' => 'PPh Pasal 21',
        'PPH_22' => 'PPh Pasal 22',
        'PPH_23' => 'PPh Pasal 23',
        'PPH_4_2' => 'PPh Final Pasal 4(2)',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'tax_amount' => 'decimal:2',
            'tax_paid_at' => 'date',
            'spj_verified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'posted_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function scopeEffective(Builder $query): Builder
    {
        return $query->whereIn('status', ['POSTED', 'REVERSED']);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FinanceFiscalYear::class, 'fiscal_year_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(VillageCashAccount::class, 'cash_account_id');
    }

    public function payee(): MorphTo
    {
        return $this->morphTo();
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(VillageFinanceTransactionLine::class);
    }

    public function workflowEvents(): MorphMany
    {
        return $this->morphMany(FinanceWorkflowEvent::class, 'subject');
    }

    public function totalAmount(): string
    {
        return (string) $this->lines()->sum('amount');
    }

    public function sign(): int
    {
        return $this->reversal_of_id ? -1 : 1;
    }
}
