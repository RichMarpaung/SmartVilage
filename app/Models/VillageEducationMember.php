<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid',
    'institution_id',
    'member_type',
    'source_type',
    'resident_id',
    'manual_name',
    'manual_nik',
    'manual_gender',
    'manual_reason',
    'role_or_class',
    'nip_or_nisn',
    'employment_or_status',
    'phone',
    'is_active',
    'notes',
    'created_by',
    'updated_by',
])]
class VillageEducationMember extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(VillageEducationInstitution::class, 'institution_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function displayName(): string
    {
        return $this->resident?->full_name ?? $this->manual_name ?? '—';
    }

    public function displayNik(): string
    {
        return $this->resident?->nik ?? $this->manual_nik ?? '—';
    }

    public function displayGender(): string
    {
        $gender = $this->resident?->gender ?? $this->manual_gender;

        return match ($gender) {
            'MALE' => 'Laki-laki',
            'FEMALE' => 'Perempuan',
            default => '—',
        };
    }
}
