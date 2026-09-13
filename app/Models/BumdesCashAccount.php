<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'bumdes_id', 'bumdes_unit_id', 'name', 'type', 'bank_name', 'account_number', 'is_active'])]
class BumdesCashAccount extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BumdesUnit::class, 'bumdes_unit_id');
    }
}
