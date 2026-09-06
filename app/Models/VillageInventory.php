<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'village_id', 'item_type', 'self_funded_qty', 'government_aid_qty',
    'province_aid_qty', 'regency_aid_qty', 'donation_qty', 'beginning_good_qty',
    'beginning_damaged_qty', 'disposed_damaged_qty', 'disposed_sold_qty',
    'disposed_donated_qty', 'disposed_at', 'ending_good_qty',
    'ending_damaged_qty', 'notes', 'created_by', 'updated_by',
])]
class VillageInventory extends Model
{
    use HasUid;

    public const QUANTITY_FIELDS = [
        'self_funded_qty', 'government_aid_qty', 'province_aid_qty',
        'regency_aid_qty', 'donation_qty', 'beginning_good_qty',
        'beginning_damaged_qty', 'disposed_damaged_qty', 'disposed_sold_qty',
        'disposed_donated_qty', 'ending_good_qty', 'ending_damaged_qty',
    ];

    protected function casts(): array
    {
        return [
            'disposed_at' => 'date',
            ...collect(self::QUANTITY_FIELDS)->mapWithKeys(fn (string $field) => [$field => 'integer'])->all(),
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function originTotal(): int
    {
        return collect(['self_funded_qty', 'government_aid_qty', 'province_aid_qty', 'regency_aid_qty', 'donation_qty'])
            ->sum(fn (string $field) => $this->{$field});
    }

    public function disposedTotal(): int
    {
        return $this->disposed_damaged_qty + $this->disposed_sold_qty + $this->disposed_donated_qty;
    }
}
