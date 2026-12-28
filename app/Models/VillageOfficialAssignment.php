<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'village_id', 'position_id', 'hamlet_id', 'community_unit_id', 'neighborhood_unit_id', 'village_organization_id', 'resident_id', 'source_type',
    'official_name', 'position_name', 'niap', 'nip', 'gender', 'birth_place',
    'birth_date', 'religion', 'rank_grade', 'last_education', 'appointment_type',
    'appointment_decision_number', 'appointment_decision_date', 'appointment_document_path', 'started_at',
    'dismissal_decision_number', 'dismissal_decision_date', 'dismissal_document_path', 'ended_at', 'status',
    'external_reason', 'photo_path', 'notes', 'cv_profile', 'created_by', 'updated_by',
])]
class VillageOfficialAssignment extends Model
{
    use HasUid;

    public const APPOINTMENT_TYPES = [
        'DEFINITIVE' => 'Definitif',
        'PJ' => 'Penjabat (Pj.)',
        'PLT' => 'Pelaksana Tugas (Plt.)',
        'PLH' => 'Pelaksana Harian (Plh.)',
    ];

    public const STATUSES = [
        'ACTIVE' => 'Aktif',
        'ENDED' => 'Berakhir',
    ];

    public const RELIGIONS = [
        'ISLAM' => 'Islam',
        'CHRISTIAN' => 'Kristen',
        'CATHOLIC' => 'Katolik',
        'HINDU' => 'Hindu',
        'BUDDHIST' => 'Buddha',
        'CONFUCIAN' => 'Konghucu',
        'OTHER' => 'Lainnya',
    ];

    public const EDUCATIONS = [
        'NO_SCHOOL' => 'Tidak/Belum Sekolah',
        'ELEMENTARY' => 'SD/Sederajat',
        'JUNIOR_HIGH' => 'SMP/Sederajat',
        'SENIOR_HIGH' => 'SMA/SMK/Sederajat',
        'DIPLOMA' => 'Diploma',
        'BACHELOR' => 'S1',
        'MASTER' => 'S2',
        'DOCTORATE' => 'S3',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'appointment_decision_date' => 'date',
            'started_at' => 'date',
            'dismissal_decision_date' => 'date',
            'ended_at' => 'date',
            'cv_profile' => 'array',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(VillageOrganization::class, 'village_organization_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function hasPhoto(): bool
    {
        return (bool) ($this->photo_path || $this->resident?->photo_path);
    }

    public function photoUrl(): ?string
    {
        return $this->hasPhoto() ? route('village-officials.photo', $this->uid) : null;
    }

    public function appointmentDocumentUrl(): ?string
    {
        return $this->appointment_document_path
            ? route('village-officials.sk-document', ['uid' => $this->uid, 'type' => 'appointment'])
            : null;
    }

    public function dismissalDocumentUrl(): ?string
    {
        return $this->dismissal_document_path
            ? route('village-officials.sk-document', ['uid' => $this->uid, 'type' => 'dismissal'])
            : null;
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function communityUnit(): BelongsTo
    {
        return $this->belongsTo(CommunityUnit::class);
    }

    public function neighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class);
    }

    public function villageOrganization(): BelongsTo
    {
        return $this->belongsTo(VillageOrganization::class);
    }

    public function accessGrants(): HasMany
    {
        return $this->hasMany(OfficialAccessGrant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function appointmentTypeLabel(): string
    {
        return self::APPOINTMENT_TYPES[$this->appointment_type] ?? $this->appointment_type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function religionLabel(): string
    {
        return self::RELIGIONS[$this->religion] ?? ($this->religion ?: '—');
    }

    public function educationLabel(): string
    {
        return self::EDUCATIONS[$this->last_education] ?? ($this->last_education ?: '—');
    }
}
