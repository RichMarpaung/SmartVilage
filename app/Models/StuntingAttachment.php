<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StuntingAttachment extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    public function record(): BelongsTo
    {
        return $this->belongsTo(StuntingRecord::class, 'record_id');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Dokumen bukti tidak dapat ditimpa.'));
        static::deleting(fn () => throw new \LogicException('Dokumen bukti tidak dapat dihapus melalui aplikasi.'));
    }
}
