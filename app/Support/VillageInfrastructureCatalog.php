<?php

namespace App\Support;

/**
 * Katalog kategori dan pilihan standar modul Prasarana & Sarana Desa (Prodeskel Bab IV).
 */
class VillageInfrastructureCatalog
{
    public const AVAILABILITY = [
        'ADA' => 'Ada / Tersedia',
        'TIDAK_ADA' => 'Tidak Ada',
    ];

    public const CONDITIONS = [
        'BAIK' => 'Baik',
        'RUSAK_RINGAN' => 'Rusak Ringan',
        'RUSAK_BERAT' => 'Rusak Berat',
        'KURANG_MEMADAI' => 'Kurang Memadai',
    ];

    public const UNITS = [
        'unit' => 'Unit',
        'buah' => 'Buah',
        'km' => 'Km',
        'meter' => 'Meter',
        'ruang' => 'Ruang',
        'lokasi' => 'Lokasi',
        'kelompok' => 'Kelompok',
        'orang' => 'Orang',
        'KK' => 'KK',
    ];

    public const OWNERSHIPS = [
        'Pemerintah Desa' => 'Pemerintah Desa',
        'Pemerintah Kabupaten/Kota' => 'Pemerintah Kabupaten/Kota',
        'Pemerintah Provinsi/Pusat' => 'Pemerintah Provinsi/Pusat',
        'Swasta' => 'Swasta',
        'Swadaya Masyarakat' => 'Swadaya Masyarakat',
        'Adat / Perorangan' => 'Adat / Perorangan',
    ];

    public const RELIGIONS = [
        'Islam' => 'Islam',
        'Kristen' => 'Kristen Protestan',
        'Katolik' => 'Katolik',
        'Hindu' => 'Hindu',
        'Buddha' => 'Buddha',
        'Konghucu' => 'Konghucu',
    ];

    public const WORSHIP_TYPES = [
        'Masjid' => 'Masjid',
        'Mushola / Langgar' => 'Mushola / Langgar',
        'Gereja Kristen' => 'Gereja Kristen',
        'Gereja Katolik' => 'Gereja Katolik',
        'Pura' => 'Pura',
        'Vihara' => 'Vihara',
        'Klenteng' => 'Klenteng',
    ];

    public const LEADER_ROLES = [
        'Ustadz / Imam Masjid' => 'Ustadz / Imam Masjid',
        'Pendeta' => 'Pendeta',
        'Pastor / Romo' => 'Pastor / Romo',
        'Pemangku / Pinandita' => 'Pemangku / Pinandita',
        'Biksu / Pandita' => 'Biksu / Pandita',
        'Ketua Pengelola' => 'Ketua Pengelola / Koordinator',
        'Penanggung Jawab' => 'Penanggung Jawab Operasional',
    ];

    /**
     * @return array<string, array{
     *     group_key: string,
     *     title: string,
     *     subtitle: string,
     *     prodeskel_ref: string,
     *     sub_categories: array<string, string>
     * }>
     */
    public static function sections(): array
    {
        return [
            'prodeskel_infra_transport' => [
                'group_key' => 'transport_comm',
                'title' => 'Prasarana Transportasi & Komunikasi',
                'subtitle' => 'Pendataan panjang/kondisi jalan, jembatan, angkutan darat/air/udara, telekomunikasi, pos, dan media informasi desa.',
                'prodeskel_ref' => 'Prodeskel • Bab IV.A–B',
                'sub_categories' => [
                    'Jalan Desa' => 'Jalan Desa / Kelurahan',
                    'Jalan Antar Desa & Kabupaten' => 'Jalan Antar Desa / Kabupaten / Provinsi',
                    'Jembatan' => 'Jembatan Desa (Beton / Besi / Kayu)',
                    'Angkutan Darat' => 'Sarana & Prasarana Angkutan Darat',
                    'Angkutan Air & Udara' => 'Sarana Angkutan Sungai / Laut / Udara',
                    'Telekomunikasi & Pos' => 'Telekomunikasi, Sinyal/BTS & Kantor Pos',
                    'Media Informasi' => 'Radio / TV / Papan Pengumuman & Media Lokal',
                ],
            ],
            'prodeskel_infra_utilities' => [
                'group_key' => 'utilities_sanitation',
                'title' => 'Prasarana Energi, Air Bersih, Irigasi & Kebersihan',
                'subtitle' => 'Pendataan sumber listrik/penerangan, air bersih, jaringan irigasi, sanitasi lingkungan, dan pengelolaan sampah.',
                'prodeskel_ref' => 'Prodeskel • Bab IV.C–D, K, M',
                'sub_categories' => [
                    'Energi & Penerangan' => 'Prasarana Energi & Penerangan (PLN / Genset / PJU)',
                    'Air Bersih' => 'Prasarana Air Bersih (PAM / Sumur / Mata Air / Embung)',
                    'Saluran Irigasi' => 'Prasarana & Kondisi Jaringan Irigasi',
                    'Sanitasi & Drainase' => 'Sanitasi, Drainase & MCK Umum',
                    'Kebersihan & Persampahan' => 'Persampahan (TPS / TPA / Armada / Satgas)',
                ],
            ],
            'prodeskel_infra_public' => [
                'group_key' => 'public_governance',
                'title' => 'Sarana Pemerintahan, Ibadah, Olahraga & Publik',
                'subtitle' => 'Pendataan gedung kantor desa/BPD/dusun, tempat peribadatan, sarana olahraga, dan fasilitas hiburan/rekreasi.',
                'prodeskel_ref' => 'Prodeskel • Bab IV.E–J, L',
                'sub_categories' => [
                    'Prasarana Pemerintah Desa' => 'Gedung Kantor, Balai Desa & Inventaris Kantor',
                    'Prasarana BPD & Dusun' => 'Kantor/Balai BPD & Balai Dusun/Lingkungan',
                    'Prasarana LKD' => 'Kantor & Sarana Lembaga Kemasyarakatan Desa',
                    'Prasarana Peribadatan' => 'Tempat Peribadatan (Masjid, Mushola, Gereja, Pura, Vihara)',
                    'Prasarana Olahraga' => 'Sarana & Lapangan Olahraga',
                    'Hiburan & Rekreasi' => 'Sarana Hiburan, Penginapan & Rekreasi',
                ],
            ],
        ];
    }

    public static function forSection(string $sectionKey): array
    {
        return self::sections()[$sectionKey] ?? self::sections()['prodeskel_infra_transport'];
    }
}
