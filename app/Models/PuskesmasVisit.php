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
    'visit_date',
    'service_unit',
    'funding_type',
    'complaint',
    'diagnosis',
    'treatment',
    'blood_pressure',
    'body_temperature_c',
    'referral_status',
    'referral_target',
    'referral_notes',
    'follow_up_date',
    'officer_name',
    'created_by',
    'updated_by',
])]
class PuskesmasVisit extends Model
{
    use HasFactory;
    use HasUid;
    use SoftDeletes;

    public const SERVICE_UNITS = [
        'POLI_UMUM' => 'Poli Umum',
        'KIA_KB' => 'KIA & KB (Ibu & Anak)',
        'IMUNISASI' => 'Imunisasi',
        'GIZI_POSYANDU' => 'Gizi & Posyandu',
        'POSBINDU_LANSIA' => 'Posbindu Lansia / PTM',
        'UGD' => 'UGD / Gawat Darurat',
        'KUNJUNGAN_RUMAH' => 'Kunjungan Rumah / Homecare',
        'RUJUKAN' => 'Pelayanan Rujukan',
    ];

    public const FUNDING_TYPES = [
        'BPJS_PBI' => 'BPJS PBI (Bantuan Pemerintah)',
        'BPJS_NON_PBI' => 'BPJS Mandiri / Pekerja',
        'UMUM' => 'Umum / Mandiri',
        'GRATIS_DESA' => 'Program Gratis Desa / Pemda',
    ];

    public const REFERRAL_STATUSES = [
        'NONE' => 'Selesai di Faskes Pertama',
        'FOLLOW_UP' => 'Perlu Kontrol Ulang',
        'REFERRED_PUSKESMAS' => 'Dirujuk ke Puskesmas',
        'REFERRED_HOSPITAL' => 'Dirujuk ke RSUD / RS',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'follow_up_date' => 'date',
            'body_temperature_c' => 'decimal:1',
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
        return $this->institution?->name ?: ($this->facility_name ?: 'Puskesmas / Faskes Desa');
    }
}
