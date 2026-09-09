<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'name', 'type', 'bank_name', 'account_number', 'is_active', 'created_by'])]
class VillageCashAccount extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['account_number' => 'encrypted', 'is_active' => 'boolean'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(VillageFinanceTransaction::class, 'cash_account_id');
    }
}
