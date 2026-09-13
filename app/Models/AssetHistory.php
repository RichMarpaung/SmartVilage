<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_asset_id', 'village_id', 'actor_id', 'event', 'before_payload', 'after_payload', 'notes', 'occurred_at'])]
class AssetHistory extends Model
{
    use HasUid;

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Riwayat aset bersifat append-only.'));
        static::deleting(fn () => throw new \LogicException('Riwayat aset tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return ['before_payload' => 'array', 'after_payload' => 'array', 'occurred_at' => 'datetime'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(VillageAsset::class, 'village_asset_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
