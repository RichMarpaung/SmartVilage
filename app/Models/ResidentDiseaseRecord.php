<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid',
    'village_id',
    'resident_id',
    'institution_id',
    'facility_name',
    'facility_source',
    'disease_category',
    'disease_name',
    'icd_code',
    'severity',
    'status',
    'diagnosed_at',
    'recovered_at',
    'is_contagious',
    'is_outbreak_alert',
    'symptoms',
    'treatment_notes',
    'sync_to_resident',
    'created_by',
    'updated_by',
])]
class ResidentDiseaseRecord extends Model
{
    use HasFactory;
    use HasUid;
    use SoftDeletes;

    public const CATEGORIES = [
        'INFECTIOUS' => 'Penyakit Menular',
        'CHRONIC' => 'Penyakit Kronis / PTM',
        'OUTBREAK' => 'Potensi KLB / Wabah',
        'MATERNAL_CHILD' => 'Kesehatan Ibu & Anak',
        'MENTAL' => 'Kesehatan Jiwa',
        'OTHER' => 'Penyakit Lainnya',
    ];

    public const COMMON_DISEASES = [
        'ISPA (Infeksi Saluran Pernapasan Akut)',
        'Hipertensi (Tekanan Darah Tinggi)',
        'Diabetes Melitus',
        'Demam Berdarah Dengue (DBD)',
        'Diare / Gastroenteritis',
        'Tuberkulosis (TBC)',
        'Asma Bronkial',
        'Malaria',
        'Demam Tifoid (Tipes)',
        'Penyakit Jantung',
        'Stroke',
        'Kolesterol / Dislipidemia',
        'Gastritis / Maag Kronis',
        'Anemia',
        'Penyakit Kulit / Scabies',
        'Katarak / Gangguan Penglihatan',
        'Lainnya (Isi Manual)',
    ];

    public const SEVERITIES = [
        'MILD' => 'Ringan',
        'MODERATE' => 'Sedang',
        'SEVERE' => 'Berat',
        'CRITICAL' => 'Kritis / Darurat',
    ];

    public const STATUSES = [
        'ACTIVE' => 'Aktif Sakit',
        'UNDER_TREATMENT' => 'Dalam Pengobatan',
        'REFERRED' => 'Dirujuk ke Puskesmas/RS',
        'RECOVERED' => 'Sembuh',
        'DECEASED' => 'Meninggal Dunia',
    ];

    protected function casts(): array
    {
        return [
            'diagnosed_at' => 'date',
            'recovered_at' => 'date',
            'is_contagious' => 'boolean',
            'is_outbreak_alert' => 'boolean',
            'sync_to_resident' => 'boolean',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function resolvedFacilityName(): string
    {
        return $this->institution?->name ?: ($this->facility_name ?: 'Belum tercatat');
    }
}
