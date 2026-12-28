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
        'prodeskel_politics' => [
            'label' => 'Politik & Adat',
            'path' => 'masyarakat/politik-adat-partisipasi',
            'icon' => 'users',
            'section' => 'MASYARAKAT',
            'prodeskel_ref' => 'Prodeskel • Bab III.C & III.F Politik & Adat',
            'description' => 'Pendataan partai politik beserta daftar kadernya serta pencatatan ketua adat, pemangku adat, dan pengurus lembaga adat desa.',
            'planned_items' => [
                'Daftar partai politik dan kepengurusan/kader tingkat desa',
                'Pencatatan ketua adat, pemangku adat, tokoh adat, dan pengurus adat lainnya',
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
