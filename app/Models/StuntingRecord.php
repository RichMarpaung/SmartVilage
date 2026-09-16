<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StuntingRecord extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['recorded_at' => 'date', 'payload' => 'encrypted:array', 'review_note' => 'encrypted', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StuntingEnrollment::class, 'enrollment_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(StuntingSession::class, 'session_id');
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(StuntingIntervention::class, 'intervention_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_id');
    }

    protected static function booted(): void
    {
        static::updating(function (self $record) {
            foreach (array_keys($record->getDirty()) as $key) {
                if (! in_array($key, ['status', 'submitted_by', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note', 'updated_at'], true)) {
                    throw new \LogicException('Koreksi wajib membuat versi baru.');
                }
            }
        });
        static::deleting(fn () => throw new \LogicException('Riwayat pelayanan tidak dapat dihapus.'));
    }
}
