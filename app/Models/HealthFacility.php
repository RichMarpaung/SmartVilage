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
    'hamlet_id',
    'institution_id',
    'name',
    'facility_type',
    'address',
    'phone',
    'operating_hours',
    'has_igd',
    'bpjs_partner',
    'ambulance_count',
    'bed_count',
    'doctor_count',
    'midwife_count',
    'nurse_count',
    'has_inpatient',
    'has_maternity',
    'has_lab',
    'has_pharmacy',
    'available_services',
    'is_active',
    'latitude',
    'longitude',
    'notes',
    'created_by',
    'updated_by',
])]
class HealthFacility extends Model
{
    use HasFactory;
    use HasUid;
    use SoftDeletes;

    public const TYPES = [
        'PUSKESMAS' => 'Puskesmas',
        'PUSTU' => 'Puskesmas Pembantu (Pustu)',
        'POSKESDES' => 'Poskesdes',
        'POLINDES' => 'Polindes',
        'POSYANDU' => 'Posyandu',
        'KLINIK' => 'Klinik / Praktik Dokter',
        'RUMAH_SAKIT' => 'Rumah Sakit',
        'APOTEK' => 'Apotek / Farmasi',
    ];

    public const SERVICE_OPTIONS = [
        'POLI_UMUM' => 'Poli Umum',
        'POLI_GIGI' => 'Poli Gigi',
        'KIA_KB' => 'KIA & KB',
        'IMUNISASI' => 'Imunisasi',
        'GIZI_STUNTING' => 'Layanan Gizi & Stunting',
        'USG' => 'USG Kehamilan',
        'EKG' => 'EKG Jantung',
        'OKSIGEN' => 'Tabung Oksigen',
        'VAKSINASI' => 'Vaksinasi',
        'HOME_VISIT' => 'Kunjungan Rumah / Pusling',
    ];

    protected function casts(): array
    {
        return [
            'has_igd' => 'boolean',
            'bpjs_partner' => 'boolean',
            'ambulance_count' => 'integer',
            'bed_count' => 'integer',
            'doctor_count' => 'integer',
            'midwife_count' => 'integer',
            'nurse_count' => 'integer',
            'has_inpatient' => 'boolean',
            'has_maternity' => 'boolean',
            'has_lab' => 'boolean',
            'has_pharmacy' => 'boolean',
            'available_services' => 'array',
            'is_active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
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

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->facility_type] ?? $this->facility_type;
    }

    /**
     * @return array<int, string>
     */
    public function serviceLabels(): array
    {
        $codes = is_array($this->available_services) ? $this->available_services : [];

        return collect($codes)
            ->map(fn ($code) => self::SERVICE_OPTIONS[$code] ?? (string) $code)
            ->filter()
            ->values()
            ->all();
    }

    public function resourceSummary(): string
    {
        $parts = [];
        if ($this->ambulance_count > 0) {
            $parts[] = $this->ambulance_count.' Ambulans';
        }
        if ($this->bed_count > 0) {
            $parts[] = $this->bed_count.' Tempat Tidur';
        }
        if ($this->doctor_count > 0) {
            $parts[] = $this->doctor_count.' Dokter';
        }
        if ($this->midwife_count > 0) {
            $parts[] = $this->midwife_count.' Bidan';
        }
        if ($this->nurse_count > 0) {
            $parts[] = $this->nurse_count.' Perawat';
        }
        if ($this->has_inpatient) {
            $parts[] = 'Rawat Inap';
        }
        if ($this->has_maternity) {
            $parts[] = 'Persalinan/PONED';
        }
        if ($this->has_lab) {
            $parts[] = 'Lab';
        }
        if ($this->has_pharmacy) {
            $parts[] = 'Apotek';
        }

        return implode(' · ', $parts);
    }
}
