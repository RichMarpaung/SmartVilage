<?php

namespace App\Support;

/**
 * Katalog standar Sarana & Lembaga Pendidikan (Prodeskel Bab III.E & Bab VIII).
 */
class VillageEducationCatalog
{
    public const CATEGORIES = [
        'FORMAL' => 'Pendidikan Formal',
        'KEAGAMAAN' => 'Pendidikan Formal Keagamaan',
        'NON_FORMAL' => 'Pendidikan Non-Formal / Kursus',
    ];

    public const LEVELS = [
        'PAUD / Playgroup' => 'PAUD / Playgroup',
        'TK / RA' => 'TK / Raudhatul Athfal',
        'SD / MI' => 'SD / MI Sederajat',
        'SMP / MTs' => 'SMP / MTs Sederajat',
        'SMA / MA / SMK' => 'SMA / MA / SMK Sederajat',
        'Perguruan Tinggi' => 'Perguruan Tinggi (PTN / PTS)',
        'SLB' => 'Sekolah Luar Biasa (SLB)',
        'Pondok Pesantren' => 'Pondok Pesantren / Madrasah Diniyah',
        'Kursus / Pelatihan' => 'Lembaga Kursus & Keterampilan',
    ];

    public const ACCREDITATIONS = [
        'TERAKREDITASI_A' => 'Terakreditasi A',
        'TERAKREDITASI_B' => 'Terakreditasi B',
        'TERAKREDITASI_C' => 'Terakreditasi C',
        'TERDAFTAR' => 'Terdaftar',
        'BELUM_TERAKREDITASI' => 'Belum Terakreditasi',
    ];

    public const OWNERSHIPS = [
        'Pemerintah' => 'Pemerintah (Negeri)',
        'Desa/Kelurahan' => 'Pemerintah Desa',
        'Swasta' => 'Swasta',
        'Yayasan' => 'Yayasan / Keagamaan',
    ];

    public const CONDITIONS = [
        'BAIK' => 'Baik',
        'RUSAK_RINGAN' => 'Rusak Ringan',
        'RUSAK_BERAT' => 'Rusak Berat',
    ];
}
