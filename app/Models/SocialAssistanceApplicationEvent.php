<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'social_assistance_application_id', 'actor_id', 'from_status', 'to_status', 'action', 'notes', 'metadata', 'occurred_at'])]
class SocialAssistanceApplicationEvent extends Model
{
    use HasUid;

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Riwayat bantuan sosial bersifat append-only.'));
        static::deleting(fn () => throw new \LogicException('Riwayat bantuan sosial tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return ['metadata' => 'encrypted:array', 'occurred_at' => 'datetime'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(SocialAssistanceApplication::class, 'social_assistance_application_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
