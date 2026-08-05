<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'resident_id', 'measured_at', 'height_cm', 'weight_kg', 'notes', 'created_by',
])]
class ResidentHealthMeasurement extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'measured_at' => 'date',
            'height_cm' => 'decimal:1',
            'weight_kg' => 'decimal:1',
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
