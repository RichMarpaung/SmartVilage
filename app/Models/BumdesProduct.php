<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'bumdes_id', 'bumdes_unit_id', 'code', 'name', 'type', 'category', 'unit', 'purchase_price', 'selling_price', 'minimum_stock', 'current_stock', 'is_active'])]
class BumdesProduct extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['purchase_price' => 'decimal:2', 'selling_price' => 'decimal:2', 'minimum_stock' => 'decimal:3', 'current_stock' => 'decimal:3', 'is_active' => 'boolean'];
    }

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BumdesUnit::class, 'bumdes_unit_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(BumdesStockMovement::class);
    }
}
