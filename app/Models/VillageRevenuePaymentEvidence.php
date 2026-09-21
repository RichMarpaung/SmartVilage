<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'village_revenue_payment_id', 'disk', 'path', 'original_name', 'mime_type',
    'size_bytes', 'checksum', 'is_current', 'uploaded_by', 'inactive_at',
])]
class VillageRevenuePaymentEvidence extends Model
{
    use HasUid;

    protected $table = 'village_revenue_payment_evidences';

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'is_current' => 'boolean', 'inactive_at' => 'datetime'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(VillageRevenuePayment::class, 'village_revenue_payment_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
