<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'village_id', 'political_party_id', 'resident_id',
    'is_manual_entry', 'manual_name', 'manual_nik', 'manual_reason',
    'role', 'kta_number', 'sk_document_path', 'sk_document_name', 'sk_document_mime',
    'joined_at', 'status', 'notes',
    'created_by', 'updated_by',
])]
class PoliticalPartyCadre extends Model
{
    use HasUid;
    use SoftDeletes;

    public const ROLES = [
        'KETUA' => 'Ketua',
        'SEKRETARIS' => 'Sekretaris',
        'BENDAHARA' => 'Bendahara',
        'PENGURUS' => 'Pengurus',
        'KADER' => 'Kader / Anggota',
    ];

    public const STATUSES = [
        'ACTIVE' => 'Aktif',
        'INACTIVE' => 'Tidak Aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_manual_entry' => 'boolean',
            'joined_at' => 'date',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(PoliticalParty::class, 'political_party_id');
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
}
