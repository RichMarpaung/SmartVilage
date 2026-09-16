<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'umkm_business_id', 'actor_id', 'from_status', 'to_status', 'notes', 'occurred_at'])]
class UmkmBusinessEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(UmkmBusiness::class, 'umkm_business_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
