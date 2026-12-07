<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HealthProgram extends Model
{
    use HasFactory;
    use HasUid;

    public const CATEGORIES = [
        'IMMUNIZATION' => 'Imunisasi Bayi & Balita',
        'POSYANDU' => 'Posyandu Rutin',
        'MATERNAL' => 'Pemeriksaan Ibu Hamil (ANC)',
        'ELDERLY_CHECK' => 'Posbindu & Cek Lansia',
        'VACCINATION' => 'Vaksinasi Umum / Booster',
        'FREE_CHECKUP' => 'Cek Kesehatan Gratis',
        'BLOOD_DONOR' => 'Donor Darah',
        'FOGGING_P2P' => 'Fogging & Pemberantasan DBD',
        'EDUCATION' => 'Penyuluhan Kesehatan',
    ];

    public const TARGET_GROUPS = [
        'ALL' => 'Seluruh Warga (Umum)',
        'TODDLER' => 'Bayi & Balita (0–59 Bulan)',
        'PREGNANT' => 'Ibu Hamil & Menyusui',
        'SCHOOL_CHILD' => 'Anak Usia Sekolah (BIAS)',
        'ADULT' => 'Dewasa / Usia Produktif',
        'ELDERLY' => 'Lansia (60+ Tahun)',
    ];

    public const STATUSES = [
        'DRAFT' => 'Draf (Belum Tampil ke Warga)',
        'OPEN' => 'Dibuka (Pendaftaran Aktif)',
        'ONGOING' => 'Sedang Berlangsung',
        'COMPLETED' => 'Selesai',
        'CANCELLED' => 'Dibatalkan',
    ];

    protected $fillable = [
        'uid',
        'district_id',
        'village_id',
        'hamlet_id',
        'health_facility_id',
        'institution_id',
        'title',
        'category',
        'target_group',
        'vaccine_or_service',
        'location_name',
        'location_address',
        'event_date',
        'start_time',
        'end_time',
        'quota',
        'requirements',
        'description',
        'officer_in_charge',
        'contact_phone',
        'status',
        'published_at',
        'notified_at',
        'notified_count',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'quota' => 'integer',
            'published_at' => 'datetime',
            'notified_at' => 'datetime',
            'notified_count' => 'integer',
        ];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function healthFacility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(HealthProgramRegistration::class)->orderBy('queue_number');
    }

    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(HealthProgramRegistration::class)
            ->where('status', '!=', 'CANCELLED')
            ->orderBy('queue_number');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function targetGroupLabel(): string
    {
        return self::TARGET_GROUPS[$this->target_group] ?? $this->target_group;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
