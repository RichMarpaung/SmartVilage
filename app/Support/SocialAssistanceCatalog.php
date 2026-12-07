<?php

namespace App\Support;

final class SocialAssistanceCatalog
{
    public const CATEGORIES = [
        'PKH' => 'Program Keluarga Harapan', 'FOOD' => 'Bantuan Pangan',
        'BLT_DD' => 'BLT Dana Desa', 'EDUCATION' => 'Bantuan Pendidikan',
        'HEALTH' => 'Bantuan Kesehatan', 'HOUSING' => 'Bantuan Perumahan',
        'DISABILITY' => 'Bantuan Disabilitas', 'ELDERLY' => 'Bantuan Lansia',
        'DISASTER' => 'Bantuan Kebencanaan', 'UMKM' => 'Bantuan UMKM',
        'AGRICULTURE' => 'Bantuan Pertanian', 'FISHERY' => 'Bantuan Perikanan',
        'OTHER' => 'Bantuan Lainnya',
    ];

    public const SOURCE_LEVELS = [
        'CENTRAL' => 'Pemerintah Pusat', 'PROVINCE' => 'Pemerintah Provinsi',
        'REGENCY' => 'Pemerintah Kabupaten/Kota', 'VILLAGE' => 'Pemerintah Desa',
        'OTHER' => 'Sumber Lainnya',
    ];

    public const BENEFIT_TYPES = ['CASH' => 'Uang', 'GOODS' => 'Barang', 'SERVICE' => 'Layanan'];

    public const SPECIAL_CATEGORIES = [
        '' => 'Tidak mensyaratkan Data Khusus', 'POVERTY' => 'Penduduk Miskin',
        'DISABILITY' => 'Disabilitas', 'ELDERLY' => 'Lansia',
    ];

    public const PROGRAM_STATUSES = ['DRAFT' => 'Draf', 'OPEN' => 'Dibuka', 'CLOSED' => 'Ditutup', 'COMPLETED' => 'Selesai'];

    public const APPLICATION_STATUSES = [
        'DRAFT' => 'Draf', 'SUBMITTED' => 'Diajukan', 'REVISION_REQUIRED' => 'Perlu Perbaikan',
        'VERIFIED' => 'Terverifikasi', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak',
        'PARTIALLY_DISTRIBUTED' => 'Disalurkan Sebagian', 'DISTRIBUTED' => 'Selesai Disalurkan',
    ];

    public const SOURCES = [
        'VILLAGE_DATA' => 'Data Desa', 'FIELD_PROPOSAL' => 'Usulan Lapangan',
        'COMMUNITY_PROPOSAL' => 'Usulan Masyarakat', 'EXTERNAL_LIST' => 'Daftar Eksternal',
        'OTHER' => 'Lainnya',
    ];

    public const DISTRIBUTION_METHODS = [
        'CASH' => 'Tunai', 'TRANSFER' => 'Transfer', 'GOODS_PICKUP' => 'Pengambilan Barang',
        'DELIVERY' => 'Diantar', 'SERVICE' => 'Pelayanan', 'OTHER' => 'Lainnya',
    ];

    public static function formatProgramCriteria(\App\Models\SocialAssistanceProgram $program): array
    {
        $list = [];
        if ($program->target_recipient_type === 'INDIVIDUAL') {
            $list[] = 'Sasaran: Perorangan/Individu';
        } else {
            $list[] = 'Sasaran: Keluarga';
        }
        if ($program->criteria_family_head_only) {
            $list[] = 'Khusus Kepala Keluarga';
        }
        if ($program->criteria_min_age && $program->criteria_max_age) {
            $list[] = "Usia {$program->criteria_min_age} - {$program->criteria_max_age} thn";
        } elseif ($program->criteria_min_age) {
            $list[] = "Usia min. {$program->criteria_min_age} thn";
        } elseif ($program->criteria_max_age) {
            $list[] = "Usia maks. {$program->criteria_max_age} thn";
        }
        if ($program->criteria_max_income) {
            $list[] = 'Penghasilan maks. Rp ' . number_format($program->criteria_max_income, 0, ',', '.');
        }
        if ($program->criteria_max_decile) {
            $list[] = "Maks. Desil {$program->criteria_max_decile}";
        }
        if ($program->criteria_gender) {
            $list[] = $program->criteria_gender === 'MALE' ? 'Laki-laki' : 'Perempuan';
        }
        if ($program->criteria_disability_only) {
            $list[] = 'Penyandang Disabilitas';
        }
        if ($program->required_special_category) {
            $list[] = 'Data Khusus: ' . (self::SPECIAL_CATEGORIES[$program->required_special_category] ?? $program->required_special_category);
        }

        return $list;
    }

    public static function all(): array
    {
        return [
            'categories' => self::CATEGORIES, 'sourceLevels' => self::SOURCE_LEVELS,
            'benefitTypes' => self::BENEFIT_TYPES, 'specialCategories' => self::SPECIAL_CATEGORIES,
            'programStatuses' => self::PROGRAM_STATUSES, 'applicationStatuses' => self::APPLICATION_STATUSES,
            'sources' => self::SOURCES, 'distributionMethods' => self::DISTRIBUTION_METHODS,
        ];
    }
}
