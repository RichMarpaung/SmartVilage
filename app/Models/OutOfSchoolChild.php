<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid',
    'village_id',
    'resident_id',
    'family_card_id',
    'category',
    'education_level',
    'last_grade',
    'last_school_name',
    'dropout_year',
    'reason',
    'reason_notes',
    'follow_up_status',
    'follow_up_plan',
    'target_institution_name',
    'follow_up_notes',
    'assessed_at',
    'followed_up_at',
    'created_by',
    'updated_by',
])]
class OutOfSchoolChild extends Model
{
    use HasFactory;
    use HasUid;

    public const CATEGORIES = [
        'NEVER_SCHOOLED' => 'Belum Pernah Sekolah (BPS)',
        'DROPPED_OUT' => 'Putus Sekolah / Drop Out (DO)',
        'NOT_CONTINUING' => 'Lulus Tidak Melanjutkan (LTM)',
        'ACTIVE_SCHOOL' => 'Aktif Bersekolah (Terverifikasi)',
    ];

    public const ATS_CATEGORIES = [
        'NEVER_SCHOOLED' => 'Belum Pernah Sekolah (BPS)',
        'DROPPED_OUT' => 'Putus Sekolah / Drop Out (DO)',
        'NOT_CONTINUING' => 'Lulus Tidak Melanjutkan (LTM)',
    ];

    public const EDUCATION_LEVELS = [
        'PAUD' => 'PAUD / TK (5–6 Tahun)',
        'SD' => 'SD / Sederajat (6–12 Tahun)',
        'SMP' => 'SMP / Sederajat (13–15 Tahun)',
        'SMA_SMK' => 'SMA / SMK / Sederajat (16–18 Tahun)',
    ];

    public const REASONS = [
        'ECONOMIC' => 'Kendala Ekonomi / Biaya Pendidikan',
        'WORKING' => 'Bekerja / Membantu Ekonomi Keluarga',
        'DISTANCE' => 'Jarak / Akses Transportasi Sekolah',
        'HEALTH_DISABILITY' => 'Kondisi Kesehatan / Disabilitas',
        'EARLY_MARRIAGE' => 'Pernikahan Usia Anak',
        'FAMILY_ISSUE' => 'Kondisi Keluarga / Pengasuhan',
        'LACK_OF_INTEREST' => 'Kurang Minat / Lingkungan Pergaulan',
        'DATA_UNUPDATED' => 'Pendidikan di DDK Belum Diperbarui',
        'OTHER' => 'Alasan Lainnya',
    ];

    public const FOLLOW_UP_STATUSES = [
        'IDENTIFIED' => 'Terdata · Perlu Verifikasi',
        'HOME_VISIT' => 'Kunjungan Rumah & Pendampingan',
        'REFERRED_PKBM' => 'Difasilitasi Kejar Paket (PKBM)',
        'RETURNED_FORMAL' => 'Kembali ke Sekolah Formal',
        'RESOLVED' => 'Tuntas / Aktif Belajar',
    ];

    public const FOLLOW_UP_PLANS = [
        'RETURN_FORMAL' => 'Fasilitasi Kembali ke Sekolah Formal',
        'PKBM_PAKET_A' => 'Program Kejar Paket A (Setara SD)',
        'PKBM_PAKET_B' => 'Program Kejar Paket B (Setara SMP)',
        'PKBM_PAKET_C' => 'Program Kejar Paket C (Setara SMA/SMK)',
        'EDUCATION_AID' => 'Bantuan Pendidikan Desa / PIP / Beasiswa',
        'PARENT_COUNSELING' => 'Kunjungan Rumah & Konseling Orang Tua',
        'DATA_SYNC' => 'Sinkronisasi Data Pendidikan DDK',
    ];

    public const LAST_GRADES = [
        'Belum Pernah Masuk Sekolah' => 'Belum Pernah Masuk Sekolah',
        'PAUD / TK (Belum Tamat)' => 'PAUD / TK (Belum Tamat)',
        'Kelas 1 SD (Tidak Tamat)' => 'Kelas 1 SD (Tidak Tamat)',
        'Kelas 2 SD (Tidak Tamat)' => 'Kelas 2 SD (Tidak Tamat)',
        'Kelas 3 SD (Tidak Tamat)' => 'Kelas 3 SD (Tidak Tamat)',
        'Kelas 4 SD (Tidak Tamat)' => 'Kelas 4 SD (Tidak Tamat)',
        'Kelas 5 SD (Tidak Tamat)' => 'Kelas 5 SD (Tidak Tamat)',
        'Kelas 6 SD (Tidak Tamat)' => 'Kelas 6 SD (Tidak Tamat)',
        'Tamat SD (Tidak Melanjutkan SMP)' => 'Tamat SD (Tidak Melanjutkan SMP)',
        'Kelas 1 SMP / Kelas 7 (Tidak Tamat)' => 'Kelas 1 SMP / Kelas 7 (Tidak Tamat)',
        'Kelas 2 SMP / Kelas 8 (Tidak Tamat)' => 'Kelas 2 SMP / Kelas 8 (Tidak Tamat)',
        'Kelas 3 SMP / Kelas 9 (Tidak Tamat)' => 'Kelas 3 SMP / Kelas 9 (Tidak Tamat)',
        'Tamat SMP (Tidak Melanjutkan SMA/SMK)' => 'Tamat SMP (Tidak Melanjutkan SMA/SMK)',
        'Kelas 1 SMA/SMK / Kelas 10 (Tidak Tamat)' => 'Kelas 1 SMA/SMK / Kelas 10 (Tidak Tamat)',
        'Kelas 2 SMA/SMK / Kelas 11 (Tidak Tamat)' => 'Kelas 2 SMA/SMK / Kelas 11 (Tidak Tamat)',
        'Kelas 3 SMA/SMK / Kelas 12 (Tidak Tamat)' => 'Kelas 3 SMA/SMK / Kelas 12 (Tidak Tamat)',
        'Aktif Bersekolah Sesuai Jenjang' => 'Aktif Bersekolah Sesuai Jenjang',
    ];

    public const RESIDENT_EDUCATION_LABELS = [
        'NONE' => 'Tidak / Belum Sekolah',
        'ELEMENTARY' => 'SD / Sederajat',
        'JUNIOR_HIGH' => 'SMP / Sederajat',
        'SENIOR_HIGH' => 'SMA / SMK / Sederajat',
        'DIPLOMA' => 'Diploma (D1–D3)',
        'BACHELOR' => 'Sarjana (S1/D4)',
        'POSTGRADUATE' => 'Pascasarjana (S2/S3)',
    ];

    protected function casts(): array
    {
        return [
            'dropout_year' => 'integer',
            'assessed_at' => 'date',
            'followed_up_at' => 'datetime',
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

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function expectedLevelForAge(int $age): string
    {
        return match (true) {
            $age <= 5 => 'PAUD',
            $age <= 12 => 'SD',
            $age <= 15 => 'SMP',
            default => 'SMA_SMK',
        };
    }

    public static function expectedGradeLabelForAge(int $age): string
    {
        return match (true) {
            $age <= 5 => 'PAUD / TK (Persiapan SD)',
            $age === 6 => 'Usia Masuk SD (Kelas 1 SD)',
            $age <= 11 => 'Perkiraan Kelas '.($age - 5).' SD',
            $age === 12 => 'Perkiraan Kelas 6 SD / Lulus SD',
            $age <= 15 => 'Perkiraan Kelas '.($age - 12).' SMP (Kelas '.($age - 6).')',
            default => 'Perkiraan Kelas '.min(3, max(1, $age - 15)).' SMA/SMK (Kelas '.min(12, max(10, $age - 6)).')',
        };
    }

    /**
     * Analyze a resident aged 5–18 against their recorded DDK education and any existing ATS record.
     *
     * @return array{
     *     age: int,
     *     expected_level: string,
     *     expected_level_label: string,
     *     expected_grade_label: string,
     *     recorded_education: string,
     *     recorded_education_label: string,
     *     is_mismatch: bool,
     *     suggested_category: string,
     *     suggested_grade: string,
     *     alert_level: string,
     *     summary: string
     * }
     */
    public static function analyzeResident(Resident $resident, ?self $existing = null): array
    {
        $age = max(5, min(18, (int) ($resident->birth_date?->age ?? 6)));
        $expectedLevel = self::expectedLevelForAge($age);
        $expectedGradeLabel = self::expectedGradeLabelForAge($age);
        $recorded = $resident->education ?: 'NONE';
        $recordedLabel = self::RESIDENT_EDUCATION_LABELS[$recorded] ?? $recorded;

        $isMismatch = false;
        $suggestedCategory = 'DROPPED_OUT';
        $suggestedGrade = 'Belum Pernah Masuk Sekolah';
        $alertLevel = 'normal';
        $summary = 'Pendidikan tercatat sesuai perkiraan usia.';

        if ($age === 5 && $recorded === 'NONE') {
            $isMismatch = true;
            $suggestedCategory = 'NEVER_SCHOOLED';
            $suggestedGrade = 'Belum Pernah Masuk Sekolah';
            $alertLevel = 'medium';
            $summary = 'Usia 5 tahun (jenjang PAUD/TK), belum ada riwayat pendidikan tercatat di DDK.';
        } elseif ($age >= 6 && $age <= 12 && $recorded === 'NONE') {
            $isMismatch = true;
            $suggestedCategory = 'NEVER_SCHOOLED';
            $suggestedGrade = $age === 6 ? 'Belum Pernah Masuk Sekolah' : 'Kelas '.min(6, max(1, $age - 6)).' SD (Tidak Tamat)';
            $alertLevel = $age >= 7 ? 'high' : 'medium';
            $summary = $age === 6
                ? 'Usia masuk SD (6 tahun), pendidikan masih tercatat Tidak/Belum Sekolah.'
                : "Usia {$age} tahun ({$expectedGradeLabel}), namun belum ada pendidikan tercatat (Tidak/Belum Sekolah).";
        } elseif ($age >= 13 && $age <= 15 && in_array($recorded, ['NONE', 'ELEMENTARY'], true)) {
            $isMismatch = true;
            $suggestedCategory = $recorded === 'NONE' ? 'NEVER_SCHOOLED' : 'NOT_CONTINUING';
            $suggestedGrade = $recorded === 'NONE'
                ? 'Belum Pernah Masuk Sekolah'
                : 'Tamat SD (Tidak Melanjutkan SMP)';
            $alertLevel = $recorded === 'NONE' ? 'high' : 'medium';
            $summary = $recorded === 'NONE'
                ? "Usia {$age} tahun (jenjang SMP), namun belum pernah tercatat mengenyam pendidikan."
                : "Usia {$age} tahun ({$expectedGradeLabel}), pendidikan tercatat masih SD/Sederajat (perlu konfirmasi aktif SMP, putus SMP, atau tidak melanjutkan).";
        } elseif ($age >= 16 && $age <= 18 && in_array($recorded, ['NONE', 'ELEMENTARY', 'JUNIOR_HIGH'], true)) {
            $isMismatch = true;
            $suggestedCategory = match ($recorded) {
                'NONE' => 'NEVER_SCHOOLED',
                'ELEMENTARY' => 'DROPPED_OUT',
                default => 'NOT_CONTINUING',
            };
            $suggestedGrade = match ($recorded) {
                'NONE' => 'Belum Pernah Masuk Sekolah',
                'ELEMENTARY' => 'Kelas 2 SMP / Kelas 8 (Tidak Tamat)',
                default => 'Tamat SMP (Tidak Melanjutkan SMA/SMK)',
            };
            $alertLevel = in_array($recorded, ['NONE', 'ELEMENTARY'], true) ? 'high' : 'medium';
            $summary = match ($recorded) {
                'NONE' => "Usia {$age} tahun (jenjang SMA/SMK), namun belum ada pendidikan tercatat.",
                'ELEMENTARY' => "Usia {$age} tahun (jenjang SMA/SMK), pendidikan terakhir baru SD (indikasi putus SMP atau tidak lanjut SMP).",
                default => "Usia {$age} tahun ({$expectedGradeLabel}), pendidikan tercatat baru SMP (perlu konfirmasi aktif SMA/SMK, putus SMA/SMK, atau tidak melanjutkan).",
            };
        }

        if ($existing) {
            if ($existing->category === 'ACTIVE_SCHOOL' || $existing->follow_up_status === 'RESOLVED') {
                $alertLevel = 'verified';
                $summary = 'Terverifikasi aktif bersekolah ('.(self::EDUCATION_LEVELS[$existing->education_level] ?? $existing->education_level).').';
            } else {
                $alertLevel = 'high';
                $summary = 'Tercatat ATS: '.(self::CATEGORIES[$existing->category] ?? $existing->category).' pada jenjang '.(self::EDUCATION_LEVELS[$existing->education_level] ?? $existing->education_level).'.';
            }
        }

        return [
            'age' => $age,
            'expected_level' => $expectedLevel,
            'expected_level_label' => self::EDUCATION_LEVELS[$expectedLevel] ?? $expectedLevel,
            'expected_grade_label' => $expectedGradeLabel,
            'recorded_education' => $recorded,
            'recorded_education_label' => $recordedLabel,
            'is_mismatch' => $isMismatch,
            'suggested_category' => $suggestedCategory,
            'suggested_grade' => $suggestedGrade,
            'alert_level' => $alertLevel,
            'summary' => $summary,
        ];
    }
}
