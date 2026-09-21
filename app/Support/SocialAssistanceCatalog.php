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
