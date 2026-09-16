<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'umkm_business_id', 'period_month', 'turnover', 'expenses', 'online_sales', 'offline_sales', 'employee_count', 'notes', 'recorded_by'])]
class UmkmMonthlyMetric extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['period_month' => 'date', 'turnover' => 'decimal:2', 'expenses' => 'decimal:2', 'online_sales' => 'decimal:2', 'offline_sales' => 'decimal:2', 'employee_count' => 'integer'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(UmkmBusiness::class, 'umkm_business_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function profit(): float
    {
        return round((float) $this->turnover - (float) $this->expenses, 2);
    }
}
