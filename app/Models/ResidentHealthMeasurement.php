<?php

namespace App\Models;

use App\Casts\LegacyEncryptedText;
use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'uid', 'resident_id', 'measured_at', 'height_cm', 'weight_kg', 'notes', 'created_by',
    'access_village_id', 'submission_token', 'supersedes_id', 'correction_reason',
])]
class ResidentHealthMeasurement extends Model
{
    use HasUid;

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Pengukuran hanya dapat dikoreksi dengan versi baru.'));
        static::deleting(fn () => throw new \LogicException('Riwayat pengukuran tidak dapat dihapus.'));
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_id');
    }

    protected function casts(): array
    {
        return [
            'measured_at' => 'date',
            'height_cm' => 'decimal:1',
            'weight_kg' => 'decimal:1',
            'notes' => LegacyEncryptedText::class,
            'correction_reason' => LegacyEncryptedText::class,
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bmi(): ?float
    {
        $heightMeters = ((float) $this->height_cm) / 100;

        return $heightMeters > 0
            ? round(((float) $this->weight_kg) / ($heightMeters ** 2), 1)
            : null;
    }
}
