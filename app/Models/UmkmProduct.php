<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'umkm_business_id', 'product_category_id', 'code', 'name', 'type', 'unit', 'price',
    'description', 'photo_path', 'stock_status', 'is_active', 'is_featured',
])]
class UmkmProduct extends Model
{
    use HasUid;

    public const STOCK_STATUSES = [
        'AVAILABLE' => 'Tersedia',
        'PREORDER' => 'Pre-Order',
        'OUT_OF_STOCK' => 'Stok Habis',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(UmkmBusiness::class, 'umkm_business_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }
}
