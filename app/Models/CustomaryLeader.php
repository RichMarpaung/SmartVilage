<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'village_id', 'resident_id',
    'is_manual_entry', 'manual_name', 'manual_nik', 'manual_reason',
    'customary_institution', 'position', 'custom_position',
    'decree_number', 'appointed_at', 'term_end_at', 'status', 'notes',
    'created_by', 'updated_by',
])]
class CustomaryLeader extends Model
{
    use HasUid;
    use SoftDeletes;

    public const POSITIONS = [
        'KETUA_ADAT' => 'Ketua Adat',
        'WAKIL_KETUA_ADAT' => 'Wakil Ketua Adat',
        'SEKRETARIS_ADAT' => 'Sekretaris Adat',
        'BENDAHARA_ADAT' => 'Bendahara Adat',
        'PEMANGKU_ADAT' => 'Pemangku Adat',
        'TOKOH_ADAT' => 'Tokoh Adat',
        'PENGURUS_LAINNYA' => 'Pengurus Adat Lainnya',
    ];

    public const STATUSES = [
        'ACTIVE' => 'Aktif',
        'INACTIVE' => 'Tidak Aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_manual_entry' => 'boolean',
            'appointed_at' => 'date',
            'term_end_at' => 'date',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function displayName(): string
    {
        return $this->resident?->full_name ?? $this->manual_name ?? '-';
    }

    public function displayNik(): ?string
    {
        return $this->resident?->nik ?? $this->manual_nik;
    }

    public function positionLabel(): string
    {
        if ($this->position === 'PENGURUS_LAINNYA' && filled($this->custom_position)) {
            return $this->custom_position;
        }

        return self::POSITIONS[$this->position] ?? $this->position;
    }
}
