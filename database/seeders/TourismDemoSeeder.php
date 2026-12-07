<?php

namespace Database\Seeders;

use App\Models\TourismAttraction;
use App\Models\TourismCategory;
use App\Models\TourismDailyVisit;
use App\Models\TourismDestination;
use App\Models\User;
use App\Models\Village;
use App\Support\LocalTime;
use Illuminate\Database\Seeder;

class TourismDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TourismMasterDataSeeder::class);

        $categories = TourismCategory::query()->pluck('id', 'code');
        $actor = User::query()->where('is_active', true)->first();

        if (! $actor || $categories->isEmpty()) {
            return;
        }

        $specs = [
            'Tobadak' => [
                [
                    'code' => 'WST-TBD-01',
                    'name' => 'Agrowisata Kebun Kakao & Sawit Tobadak',
                    'tagline' => 'Edukasi budidaya kakao, petik buah segar, dan kuliner kampung',
                    'category' => 'EDUCATION',
                    'description' => 'Kawasan wisata edukasi pertanian terpadu yang dikelola Pokdarwis Desa Tobadak dengan jalur jalan santai, saung keluarga, dan workshop pengolahan biji kakao.',
                    'address' => 'Dusun Sejati, Desa Tobadak, Kec. Tobadak',
                    'latitude' => -2.1452000,
                    'longitude' => 119.3365000,
                    'operating_hours' => 'Setiap hari 07.30–17.30 WITA',
                    'ticket_price' => 10000,
                    'ticket_note' => 'Anak di bawah 5 tahun gratis · Parkir motor Rp 3.000',
                    'manager_name' => 'Pokdarwis Tunas Sejati Tobadak',
                    'whatsapp_number' => '081244556601',
                    'instagram_handle' => 'agrowisata.tobadak',
                    'facilities' => ['TOILET', 'PARKING', 'PRAYER_ROOM', 'FOOD', 'INFORMATION'],
                    'is_featured' => true,
                    'attractions' => [
                        ['code' => 'ATR-TBD-01', 'name' => 'Jalur Edukasi Fermentasi Kakao', 'type' => 'AGRICULTURE', 'description' => 'Tur kebun dan praktik pengolahan kakao siap seduh.'],
                        ['code' => 'ATR-TBD-02', 'name' => 'Pasar Kuliner Saung Tobadak', 'type' => 'CULTURE', 'description' => 'Sajian kue tradisional dan kopi lokal akhir pekan.'],
                    ],
                    'visits' => [
                        ['days_ago' => 4, 'domestic' => 84, 'international' => 2, 'unclassified' => 0],
                        ['days_ago' => 2, 'domestic' => 112, 'international' => 4, 'unclassified' => 6],
                        ['days_ago' => 0, 'domestic' => 65, 'international' => 0, 'unclassified' => 3],
                    ],
                ],
                [
                    'code' => 'WST-TBD-02',
                    'name' => 'Taman Embung & Pemancingan Tobadak',
                    'tagline' => 'Rekreasi keluarga tepi air, gazebo santai, dan spot foto senja',
                    'category' => 'NATURE',
                    'description' => 'Area embung desa yang ditata menjadi taman rekreasi keluarga lengkap dengan kolam pemancingan ikan air tawar dan kuliner sore.',
                    'address' => 'Dusun Karya, Desa Tobadak, Kec. Tobadak',
                    'latitude' => -2.1518000,
                    'longitude' => 119.3442000,
                    'operating_hours' => 'Setiap hari 08.00–18.30 WITA',
                    'ticket_price' => 0,
                    'ticket_note' => 'Masuk gratis · Sewa saung mulai Rp 15.000',
                    'manager_name' => 'BUMDes & Pokdarwis Tobadak',
                    'whatsapp_number' => '081244556602',
                    'instagram_handle' => 'embung.tobadak',
                    'facilities' => ['TOILET', 'PARKING', 'FOOD', 'ACCESSIBILITY'],
                    'is_featured' => false,
                    'attractions' => [
                        ['code' => 'ATR-TBD-03', 'name' => 'Pemancingan Ikan Nila & Mas', 'type' => 'FISHERY', 'description' => 'Kolam pancing keluarga dengan hasil tangkapan bisa dibakar langsung.'],
                    ],
                    'visits' => [
                        ['days_ago' => 3, 'domestic' => 54, 'international' => 0, 'unclassified' => 0],
                        ['days_ago' => 1, 'domestic' => 78, 'international' => 0, 'unclassified' => 4],
                    ],
                ],
                [
                    'code' => 'WST-TBD-03',
                    'name' => 'Air Terjun Salu Pangi Tobadak',
                    'tagline' => 'Wisata alam air terjun bertingkat dan trekking hutan desa',
                    'category' => 'WATERFALL',
                    'description' => 'Air terjun alami di kawasan perbukitan Tobadak dengan kolam jernih dan jalur trekking ramah pemula.',
                    'address' => 'Dusun Salu Pangi, Desa Tobadak, Kec. Tobadak',
                    'latitude' => -2.1389000,
                    'longitude' => 119.3515000,
                    'operating_hours' => 'Setiap hari 07.00–16.30 WITA',
                    'ticket_price' => 5000,
                    'ticket_note' => 'Retribusi kebersihan & pemeliharaan jalur',
                    'manager_name' => 'Kelompok Sadar Wisata Salu Pangi',
                    'whatsapp_number' => '081244556603',
                    'instagram_handle' => 'salupangi.tobadak',
                    'facilities' => ['PARKING', 'TOILET', 'INFORMATION'],
                    'is_featured' => true,
                    'attractions' => [
                        ['code' => 'ATR-TBD-04', 'name' => 'Trekking Hutan & Foto Panorama', 'type' => 'EDUCATION', 'description' => 'Jalur jalan kaki 600m dengan pemandu lokal.'],
                    ],
                    'visits' => [
                        ['days_ago' => 2, 'domestic' => 92, 'international' => 3, 'unclassified' => 0],
                        ['days_ago' => 0, 'domestic' => 41, 'international' => 1, 'unclassified' => 0],
                    ],
                ],
            ],
            'Topoyo' => [
                [
                    'code' => 'WST-TPY-01',
                    'name' => 'Taman Pesisir & Kuliner Sungai Topoyo',
                    'tagline' => 'Pusat kuliner tepi sungai, perahu wisata, dan panggung seni desa',
                    'category' => 'RIVER',
                    'description' => 'Destinasi tepi sungai di pusat Desa Topoyo dengan deretan UMKM kuliner lokal dan penyewaan perahu wisata sore.',
                    'address' => 'Jl. Poros Topoyo, Desa Topoyo, Kec. Topoyo',
                    'latitude' => -2.0295000,
                    'longitude' => 119.2868000,
                    'operating_hours' => 'Setiap hari 09.00–21.30 WITA',
                    'ticket_price' => 0,
                    'ticket_note' => 'Gratis masuk kawasan · Perahu wisata Rp 15.000/orang',
                    'manager_name' => 'Pokdarwis Pesona Topoyo',
                    'whatsapp_number' => '081355667701',
                    'instagram_handle' => 'pesona.topoyo',
                    'facilities' => ['TOILET', 'PARKING', 'PRAYER_ROOM', 'FOOD', 'INFORMATION', 'ACCESSIBILITY'],
                    'is_featured' => true,
                    'attractions' => [
                        ['code' => 'ATR-TPY-01', 'name' => 'Susur Sungai Topoyo', 'type' => 'FISHERY', 'description' => 'Perjalanan perahu menyusuri muara dan hutan nipah.'],
                        ['code' => 'ATR-TPY-02', 'name' => 'Pentas Seni Malam Minggu', 'type' => 'ART', 'description' => 'Pertunjukan musik dan tari daerah setiap Sabtu malam.'],
                    ],
                    'visits' => [
                        ['days_ago' => 3, 'domestic' => 145, 'international' => 5, 'unclassified' => 8],
                        ['days_ago' => 1, 'domestic' => 168, 'international' => 2, 'unclassified' => 5],
                    ],
                ],
                [
                    'code' => 'WST-TPY-02',
                    'name' => 'Kampung Tenun & Budaya Topoyo',
                    'tagline' => 'Galeri kerajinan tenun ikat tradisional dan sanggar tari',
                    'category' => 'CULTURE',
                    'description' => 'Sentra pelestarian tenun tradisional dan kerajinan anyaman khas Mamuju Tengah dengan sesi belajar menenun bagi pengunjung.',
                    'address' => 'Dusun Budaya, Desa Topoyo, Kec. Topoyo',
                    'latitude' => -2.0334000,
                    'longitude' => 119.2924000,
                    'operating_hours' => 'Senin–Sabtu 08.30–16.30 WITA',
                    'ticket_price' => 15000,
                    'ticket_note' => 'Termasuk tur galeri & minuman sambutan',
                    'manager_name' => 'Sanggar Tenun Topoyo',
                    'whatsapp_number' => '081355667702',
                    'instagram_handle' => 'tenun.topoyo',
                    'facilities' => ['TOILET', 'PARKING', 'PRAYER_ROOM', 'INFORMATION'],
                    'is_featured' => false,
                    'attractions' => [
                        ['code' => 'ATR-TPY-03', 'name' => 'Workshop Menenun Mini', 'type' => 'CRAFT', 'description' => 'Praktik langsung membuat motif dasar bersama pengrajin.'],
                    ],
                    'visits' => [
                        ['days_ago' => 2, 'domestic' => 48, 'international' => 6, 'unclassified' => 0],
                    ],
                ],
            ],
        ];

        $now = LocalTime::now();
        $monthStart = $now->startOfMonth();

        foreach ($specs as $villageName => $destinations) {
            $village = Village::query()->where('name', $villageName)->first();
            if (! $village) {
                continue;
            }

            foreach ($destinations as $spec) {
                $categoryId = $categories[$spec['category']] ?? $categories->first();

                $destination = TourismDestination::withTrashed()->updateOrCreate(
                    ['village_id' => $village->id, 'code' => $spec['code']],
                    [
                        'tourism_category_id' => $categoryId,
                        'name' => $spec['name'],
                        'tagline' => $spec['tagline'],
                        'description' => $spec['description'],
                        'address' => $spec['address'],
                        'latitude' => $spec['latitude'],
                        'longitude' => $spec['longitude'],
                        'operating_hours' => $spec['operating_hours'],
                        'ticket_price' => $spec['ticket_price'],
                        'ticket_note' => $spec['ticket_note'],
                        'manager_name' => $spec['manager_name'],
                        'whatsapp_number' => $spec['whatsapp_number'],
                        'instagram_handle' => $spec['instagram_handle'],
                        'facilities' => $spec['facilities'],
                        'operational_status' => 'ACTIVE',
                        'is_published' => true,
                        'is_featured' => $spec['is_featured'],
                        'deleted_at' => null,
                        'created_by' => $actor->id,
                    ]
                );

                foreach ($spec['attractions'] as $attr) {
                    TourismAttraction::withTrashed()->updateOrCreate(
                        ['tourism_destination_id' => $destination->id, 'code' => $attr['code']],
                        [
                            'name' => $attr['name'],
                            'type' => $attr['type'],
                            'description' => $attr['description'],
                            'is_active' => true,
                            'deleted_at' => null,
                            'created_by' => $actor->id,
                        ]
                    );
                }

                foreach ($spec['visits'] as $visitSpec) {
                    $visitDate = $now->subDays($visitSpec['days_ago']);
                    if ($visitDate->lt($monthStart)) {
                        $visitDate = $monthStart;
                    }

                    TourismDailyVisit::query()->firstOrCreate(
                        [
                            'tourism_destination_id' => $destination->id,
                            'visit_date' => $visitDate->toDateString(),
                        ],
                        [
                            'domestic_count' => $visitSpec['domestic'],
                            'international_count' => $visitSpec['international'],
                            'unclassified_count' => $visitSpec['unclassified'],
                            'status' => 'RECORDED',
                            'source_type' => 'GUEST_BOOK',
                            'source_note' => 'Buku tamu & loket masuk Pokdarwis',
                            'notes' => 'Data kunjungan harian destinasi wisata desa',
                            'recorded_by' => $actor->id,
                            'lock_version' => 1,
                        ]
                    );
                }
            }
        }
    }
}
