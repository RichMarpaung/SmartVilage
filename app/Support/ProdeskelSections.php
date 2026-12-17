<?php

namespace App\Support;

/**
 * Katalog bagian/menu Prodeskel (Profil Desa & Kelurahan) yang belum memiliki
 * modul data operasional, agar tersedia di sidebar sesuai klasifikasinya.
 */
class ProdeskelSections
{
    /**
     * @var array<string, array{
     *     label: string,
     *     path: string,
     *     icon: string,
     *     section: string,
     *     group?: string,
     *     group_label?: string,
     *     group_icon?: string,
     *     prodeskel_ref: string,
     *     description: string,
     *     planned_items: array<int, string>
     * }>
     */
    public const ITEMS = [
        'prodeskel_development' => [
            'label' => 'Perkembangan & Klasifikasi',
            'path' => 'prodeskel/perkembangan-desa',
            'icon' => 'chart',
            'section' => 'PEMERINTAHAN',
            'group' => 'prodeskel',
            'group_label' => 'Prodeskel & Klasifikasi',
            'group_icon' => 'chart',
            'prodeskel_ref' => 'Prodeskel • Analisa Potensi & Tingkat Perkembangan',
            'description' => 'Rekapitulasi perbandingan data tahun ini terhadap tahun lalu serta skoring klasifikasi desa (Swadaya, Swakarsa, Swasembada).',
            'planned_items' => [
                'Perbandingan perkembangan penduduk & ekonomi (Tahun Ini vs Tahun Lalu)',
                'Skoring indeks potensi SDM, SDA, kelembagaan, dan prasarana',
                'Penetapan tipologi & klasifikasi desa (Swadaya / Swakarsa / Swasembada)',
            ],
        ],
        'prodeskel_governance_eval' => [
            'label' => 'Pembinaan & Pengawasan',
            'path' => 'prodeskel/pembinaan-pengawasan',
            'icon' => 'shield',
            'section' => 'PEMERINTAHAN',
            'group' => 'prodeskel',
            'group_label' => 'Prodeskel & Klasifikasi',
            'group_icon' => 'chart',
            'prodeskel_ref' => 'Prodeskel • Bab XIII Pemerintahan Desa/Kelurahan',
            'description' => 'Pencatatan frekuensi pembinaan dan pengawasan dari Pemerintah Pusat, Provinsi, Kabupaten/Kota, dan Kecamatan serta evaluasi LPPD.',
            'planned_items' => [
                'Pembinaan & pengawasan Pemerintah Pusat, Provinsi, Kabupaten/Kota, dan Kecamatan',
                'Evaluasi pertanggungjawaban Kepala Desa, LPMD, dan LPPD',
                'Rekap kelengkapan buku administrasi pemerintahan versi Prodeskel',
            ],
        ],
        'prodeskel_plantation' => [
            'label' => 'Perkebunan',
            'path' => 'ekonomi/perkebunan',
            'icon' => 'leaf',
            'section' => 'EKONOMI DESA',
            'group' => 'prodeskel_agribusiness',
            'group_label' => 'Perkebunan & Peternakan',
            'group_icon' => 'leaf',
            'prodeskel_ref' => 'Prodeskel • Potensi SDA I.C Perkebunan',
            'description' => 'Pendataan luas areal, produksi, dan pemasaran komoditas perkebunan rakyat maupun perkebunan besar.',
            'planned_items' => [
                'Luas lahan & kepemilikan perkebunan rakyat dan swasta/negara',
                'Produksi komoditas perkebunan (kelapa, kopi, kakao, cengkeh, dll.)',
                'Pemasaran hasil perkebunan dan nilai ekonomi sektor perkebunan',
            ],
        ],
        'prodeskel_livestock' => [
            'label' => 'Peternakan',
            'path' => 'ekonomi/peternakan',
            'icon' => 'spark',
            'section' => 'EKONOMI DESA',
            'group' => 'prodeskel_agribusiness',
            'group_label' => 'Perkebunan & Peternakan',
            'group_icon' => 'leaf',
            'prodeskel_ref' => 'Prodeskel • Potensi SDA I.E Peternakan',
            'description' => 'Pendataan populasi ternak besar, ternak kecil, dan unggas beserta produksi hasil ternak dan ketersediaan pakan.',
            'planned_items' => [
                'Populasi & pemilik ternak besar (sapi, kerbau, kuda), kecil (kambing, domba, babi), dan unggas',
                'Produksi daging, telur, susu, kulit, dan hasil ikutan ternak',
                'Ketersediaan lahan penggembalaan & pakan hijauan ternak',
            ],
        ],
        'prodeskel_economy_pdrb' => [
            'label' => 'PDRB & Pendapatan Desa',
            'path' => 'ekonomi/pdrb-pendapatan',
            'icon' => 'chart',
            'section' => 'EKONOMI DESA',
            'prodeskel_ref' => 'Prodeskel • Bab III–V Perkembangan Ekonomi & Lembaga Ekonomi',
            'description' => 'Matriks Produk Domestik Desa/Kelurahan (nilai produksi & biaya produksi), pendapatan per kapita sektoral, serta lembaga ekonomi non-BUMDes.',
            'planned_items' => [
                'Nilai produksi & biaya produksi (bibit, pupuk, obat) per komoditas/sektor',
                'Pendapatan per kapita sektoral dan pendapatan riil keluarga',
                'Lembaga ekonomi non-BUMDes (koperasi, BPR, lembaga keuangan mikro, pasar)',
            ],
        ],
        'prodeskel_forestry_mining' => [
            'label' => 'Kehutanan & Bahan Galian',
            'path' => 'sumber-daya-alam/kehutanan-galian',
            'icon' => 'map',
            'section' => 'SUMBER DAYA ALAM',
            'prodeskel_ref' => 'Prodeskel • Potensi SDA I.D Kehutanan & I.G Bahan Galian',
            'description' => 'Pendataan luas kawasan hutan, produksi hasil hutan, dampak ekologis hutan, serta potensi dan pengelolaan bahan galian/pertambangan.',
            'planned_items' => [
                'Luas hutan menurut fungsi (lindung, produksi, konservasi, hutan rakyat)',
                'Produksi hasil hutan kayu & non-kayu serta kondisi/dampak ekologis',
                'Jenis bahan galian/tambang (pasir, batu, tanah urug, dll.) dan pengelolaannya',
            ],
        ],
        'prodeskel_environment' => [
            'label' => 'Iklim, Tanah & Lingkungan',
            'path' => 'sumber-daya-alam/iklim-lingkungan',
            'icon' => 'leaf',
            'section' => 'SUMBER DAYA ALAM',
            'prodeskel_ref' => 'Prodeskel • Potensi SDA I.A & I.H–K Lingkungan',
            'description' => 'Data iklim, jenis dan kesuburan tanah, topografi/orbitasi wilayah, sumber daya air, kualitas udara, kebisingan, serta ruang publik.',
            'planned_items' => [
                'Iklim, curah hujan, suhu, jenis & tingkat kesuburan tanah, serta topografi',
                'Orbitasi (jarak & waktu tempuh ke kecamatan, kabupaten, dan provinsi)',
                'Sumber daya air (sungai, danau, mata air), kualitas udara, kebisingan, & taman/ruang publik',
            ],
        ],
        'prodeskel_infra_transport' => [
            'label' => 'Transportasi & Komunikasi',
            'path' => 'prasarana/transportasi-komunikasi',
            'icon' => 'map',
            'section' => 'PRASARANA & SARANA',
            'group' => 'prodeskel_infrastructure',
            'group_label' => 'Prasarana & Sarana',
            'group_icon' => 'building',
            'prodeskel_ref' => 'Prodeskel • Bab IV.A–B Prasarana Transportasi & Komunikasi',
            'description' => 'Pendataan panjang dan kondisi jalan, jembatan, angkutan darat/air/udara, serta sarana pos, telekomunikasi, menara BTS, dan media lokal.',
            'planned_items' => [
                'Panjang & kondisi jalan (aspal, makadam, tanah, konblok) dan jembatan',
                'Sarana transportasi darat, sungai/danau, laut, dan udara',
                'Jaringan telekomunikasi, sinyal/BTS, kantor pos, dan media informasi desa',
            ],
        ],
        'prodeskel_infra_utilities' => [
            'label' => 'Energi, Air & Kebersihan',
            'path' => 'prasarana/energi-air-kebersihan',
            'icon' => 'spark',
            'section' => 'PRASARANA & SARANA',
            'group' => 'prodeskel_infrastructure',
            'group_label' => 'Prasarana & Sarana',
            'group_icon' => 'building',
            'prodeskel_ref' => 'Prodeskel • Bab IV.C–D, K, M Air Bersih, Irigasi, Energi & Kebersihan',
            'description' => 'Pendataan prasarana energi/listrik, air bersih, jaringan irigasi, sanitasi lingkungan, dan pengelolaan sampah (TPS/TPA).',
            'planned_items' => [
                'Prasarana energi & penerangan (PLN, genset, tenaga surya, PJU)',
                'Prasarana air bersih (PAM, sumur gali/bor, embung) & saluran irigasi',
                'Sanitasi lingkungan, TPS/TPA, gerobak/armada sampah, dan pengelola kebersihan',
            ],
        ],
        'prodeskel_infra_public' => [
            'label' => 'Sarana Pemerintahan & Publik',
            'path' => 'prasarana/pemerintahan-publik',
            'icon' => 'building',
            'section' => 'PRASARANA & SARANA',
            'group' => 'prodeskel_infrastructure',
            'group_label' => 'Prasarana & Sarana',
            'group_icon' => 'building',
            'prodeskel_ref' => 'Prodeskel • Bab IV.E–J, L Prasarana Pemerintahan, Ibadah & Olahraga',
            'description' => 'Pendataan kondisi gedung kantor desa/BPD/dusun, tempat peribadatan, sarana olahraga, dan fasilitas hiburan/rekreasi.',
            'planned_items' => [
                'Kondisi gedung & inventaris kantor desa, BPD, dan balai dusun/LKD',
                'Daftar & kondisi tempat peribadatan (masjid, mushola, gereja, pura, vihara)',
                'Sarana olahraga (lapangan sepak bola, voli, GOR) & sarana hiburan/rekreasi',
            ],
        ],
        'prodeskel_education' => [
            'label' => 'Sarana & Lembaga Pendidikan',
            'path' => 'masyarakat/lembaga-pendidikan',
            'icon' => 'folder',
            'section' => 'PRASARANA & SARANA',
            'group' => 'prodeskel_infrastructure',
            'group_label' => 'Prasarana & Sarana',
            'group_icon' => 'building',
            'prodeskel_ref' => 'Prodeskel • Bab III.E & Bab VIII Pendidikan Masyarakat',
            'description' => 'Pendataan lembaga pendidikan formal (PAUD/TK/SD/SMP/SMA), keagamaan, non-formal/kursus, serta rasio guru dan murid.',
            'planned_items' => [
                'Daftar sekolah formal (PAUD, TK, SD/MI, SMP/MTs, SMA/MA/SMK) & kondisinya',
                'Jumlah tenaga pendidik (guru) vs peserta didik serta program wajib belajar 9 tahun',
                'Lembaga pendidikan keagamaan, pesantren, dan kursus/pelatihan keterampilan',
            ],
        ],
        'prodeskel_security' => [
            'label' => 'Ketenteraman & Ketertiban',
            'path' => 'masyarakat/ketenteraman-ketertiban',
            'icon' => 'shield',
            'section' => 'MASYARAKAT',
            'prodeskel_ref' => 'Prodeskel • Bab III.G & Bab X Keamanan dan Ketertiban',
            'description' => 'Pendataan kekuatan Linmas/Hansip, poskamling, kejadian konflik SARA, kriminalitas, miras/narkoba, KDRT, dan penyelesaiannya.',
            'planned_items' => [
                'Kelembagaan keamanan (Hansip/Linmas, poskamling, satpam, babinsa/bhabinkamtibmas)',
                'Rekap kejadian konflik sosial/SARA, perkelahian, pencurian, dan sengketa',
                'Kasus miras/narkoba, KDRT, kejahatan seksual, serta status penyelesaian kasus',
            ],
        ],
        'prodeskel_politics' => [
            'label' => 'Politik, Adat & Partisipasi',
            'path' => 'masyarakat/politik-adat-partisipasi',
            'icon' => 'users',
            'section' => 'MASYARAKAT',
            'prodeskel_ref' => 'Prodeskel • Bab III.C, III.F & Bab XI Kedaulatan Politik & Adat',
            'description' => 'Pendataan lembaga politik/parpol, lembaga adat istiadat, partisipasi pemilu/pilkada, pelaksanaan Musrenbangdes, dan gotong royong.',
            'planned_items' => [
                'Pengurus & anggota partai politik serta organisasi kemasyarakatan/adat',
                'Partisipasi pemilih pada Pemilu, Pilpres, Pilkada, dan Pilkades',
                'Pelaksanaan Musrenbangdes, peran aktif masyarakat, dan kegiatan gotong royong',
            ],
        ],
    ];

    /**
     * @return array<string, string>
     */
    public static function paths(): array
    {
        $paths = [];
        foreach (self::ITEMS as $key => $item) {
            $paths[$key] = $item['path'];
        }

        return $paths;
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::ITEMS);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $key): ?array
    {
        return self::ITEMS[$key] ?? null;
    }

    /**
     * Susun item menu sidebar (standalone maupun terkelompok).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function sidebarMenus(): array
    {
        $menus = [];
        $grouped = [];

        foreach (self::ITEMS as $key => $item) {
            $child = [
                'key' => $key,
                'label' => $item['label'],
                'icon' => $item['icon'],
            ];

            if (isset($item['group'])) {
                $groupKey = $item['group'];
                if (! isset($grouped[$groupKey])) {
                    $grouped[$groupKey] = [
                        'key' => $groupKey,
                        'label' => $item['group_label'] ?? $item['label'],
                        'icon' => $item['group_icon'] ?? $item['icon'],
                        'section' => $item['section'],
                        'children' => [],
                    ];
                }
                $grouped[$groupKey]['children'][] = $child;
            } else {
                $menus[] = [
                    ...$child,
                    'section' => $item['section'],
                ];
            }
        }

        return array_merge($menus, array_values($grouped));
    }

    /**
     * Susun item menu berdasarkan section sidebar agar posisinya rapi sesuai klasifikasi.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function menusForSection(string $section): array
    {
        return array_values(array_filter(
            self::sidebarMenus(),
            fn (array $menu): bool => ($menu['section'] ?? '') === $section
        ));
    }
}
