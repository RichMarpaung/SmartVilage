<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use App\Models\Hamlet;
use App\Models\ProductCategory;
use App\Models\Resident;
use App\Models\UmkmBusiness;
use App\Models\UmkmLegality;
use App\Models\UmkmMonthlyMetric;
use App\Models\UmkmProduct;
use App\Models\UmkmTraining;
use App\Models\UmkmTrainingParticipant;
use App\Models\User;
use App\Models\Village;
use App\Support\LocalTime;
use Illuminate\Database\Seeder;

class UmkmDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UmkmMasterDataSeeder::class);

        $bizCats = BusinessCategory::query()->pluck('id', 'code');
        $prodCats = ProductCategory::query()->pluck('id', 'code');
        $fallbackActor = User::query()->where('is_active', true)->first();

        if (! $fallbackActor) {
            return;
        }

        $villageSpecs = [
            'Tobadak' => [
                'businesses' => [
                    [
                        'code' => 'UMK-TBD-001',
                        'name' => 'Dapur Cakalang & Abon Tobadak',
                        'tagline' => 'Olahan abon ikan cakalang & sambal roa khas Mamuju Tengah tanpa pengawet',
                        'category' => 'FISHERY',
                        'type' => 'GOODS',
                        'year' => 2021,
                        'scale' => 'SMALL',
                        'upgraded_from_micro' => true,
                        'lat' => -2.1474200,
                        'lng' => 119.3395200,
                        'address' => 'Jl. Poros Tobadak Induk No. 14, Desa Tobadak',
                        'hours' => 'Senin–Sabtu 08.00–17.30',
                        'wa' => '081241200101',
                        'ig' => 'dapurcakalang.tobadak',
                        'legalities' => [
                            ['type' => 'NIB', 'number' => '8120210945101', 'status' => 'VERIFIED', 'issued' => '2024-03-10', 'expires' => null],
                            ['type' => 'HALAL', 'number' => 'ID7611000451201', 'status' => 'VERIFIED', 'issued' => '2024-06-15', 'expires' => '2028-06-15'],
                            ['type' => 'PIRT', 'number' => '2027606010124-28', 'status' => 'VERIFIED', 'issued' => '2024-05-01', 'expires' => '2026-12-25'],
                        ],
                        'products' => [
                            ['code' => 'TBD-ABN-01', 'name' => 'Abon Ikan Cakalang Original 150gr', 'cat' => 'FISHERY_PRODUCT', 'type' => 'GOODS', 'unit' => 'pack', 'price' => 38000, 'stock' => 'AVAILABLE', 'featured' => true, 'desc' => 'Abon cakalang segar hasil tangkapan lokal dengan rempah pilihan, tahan hingga 4 bulan.'],
                            ['code' => 'TBD-SBL-02', 'name' => 'Sambal Roa Pedas Gurih 180gr', 'cat' => 'FOOD', 'type' => 'GOODS', 'unit' => 'pack', 'price' => 32000, 'stock' => 'AVAILABLE', 'featured' => true, 'desc' => 'Sambal ikan asap khas Sulawesi Barat dalam kemasan botol kaca higienis.'],
                        ],
                        'turnover' => 18500000,
                        'expenses' => 11200000,
                        'online' => 7500000,
                        'offline' => 11000000,
                        'employees' => 5,
                    ],
                    [
                        'code' => 'UMK-TBD-002',
                        'name' => 'Keripik Pisang & Kopi Kebun Tobadak',
                        'tagline' => 'Camilan renyah pisang kepok & kopi bubuk robusta kebun petani lokal',
                        'category' => 'FOOD',
                        'type' => 'GOODS',
                        'year' => 2022,
                        'scale' => 'MICRO',
                        'upgraded_from_micro' => false,
                        'lat' => -2.1489100,
                        'lng' => 119.3412800,
                        'address' => 'Dusun Tobadak Timur RT 02, Desa Tobadak',
                        'hours' => 'Setiap hari 07.30–20.00',
                        'wa' => '081241200102',
                        'ig' => 'keripiktobadak',
                        'legalities' => [
                            ['type' => 'NIB', 'number' => '8120220945102', 'status' => 'VERIFIED', 'issued' => '2025-01-12', 'expires' => null],
                            ['type' => 'PIRT', 'number' => '2157606020145-29', 'status' => 'RECORDED', 'issued' => '2025-02-18', 'expires' => '2029-02-18'],
                        ],
                        'products' => [
                            ['code' => 'TBD-KRP-01', 'name' => 'Keripik Pisang Kepok Manis 200gr', 'cat' => 'FOOD', 'type' => 'GOODS', 'unit' => 'pack', 'price' => 18000, 'stock' => 'AVAILABLE', 'featured' => true, 'desc' => 'Irisan tipis pisang kepok pilihan digoreng renyah dengan balutan gula aren tipis.'],
                            ['code' => 'TBD-KPI-02', 'name' => 'Kopi Bubuk Robusta Tobadak 250gr', 'cat' => 'BEVERAGE', 'type' => 'GOODS', 'unit' => 'pack', 'price' => 42000, 'stock' => 'AVAILABLE', 'featured' => false, 'desc' => 'Biji kopi robusta petik merah disangrai medium roast dengan aroma khas.'],
                        ],
                        'turnover' => 9400000,
                        'expenses' => 5600000,
                        'online' => 3400000,
                        'offline' => 6000000,
                        'employees' => 3,
                    ],
                    [
                        'code' => 'UMK-TBD-003',
                        'name' => 'Rumah Jahit & Bordir Sejahtera',
                        'tagline' => 'Jasa jahit seragam dinas, kebaya, dan bordir komputer cepat & rapi',
                        'category' => 'FASHION',
                        'type' => 'SERVICE',
                        'year' => 2020,
                        'scale' => 'MICRO',
                        'upgraded_from_micro' => false,
                        'lat' => -2.1462500,
                        'lng' => 119.3381400,
                        'address' => 'Dusun Tobadak Sejahtera, Desa Tobadak',
                        'hours' => 'Senin–Sabtu 09.00–18.00',
                        'wa' => '081241200103',
                        'ig' => 'jahitsejahtera.tbd',
                        'legalities' => [
                            ['type' => 'NIB', 'number' => '8120200945103', 'status' => 'VERIFIED', 'issued' => '2024-08-20', 'expires' => null],
                        ],
                        'products' => [
                            ['code' => 'TBD-JHT-01', 'name' => 'Jasa Jahit Seragam Dinas / Korpri', 'cat' => 'SERVICE', 'type' => 'SERVICE', 'unit' => 'service', 'price' => 165000, 'stock' => 'PREORDER', 'featured' => false, 'desc' => 'Pengerjaan presisi sesuai ukuran tubuh, termasuk furing dan finishing setrika uap.'],
                            ['code' => 'TBD-BRD-02', 'name' => 'Bordir Nama & Logo Instansi', 'cat' => 'FASHION', 'type' => 'SERVICE', 'unit' => 'pcs', 'price' => 15000, 'stock' => 'AVAILABLE', 'featured' => false, 'desc' => 'Bordir komputer rapi untuk seragam sekolah, kantor desa, dan organisasi.'],
                        ],
                        'turnover' => 7200000,
                        'expenses' => 3100000,
                        'online' => 2200000,
                        'offline' => 5000000,
                        'employees' => 2,
                    ],
                ],
                'trainings' => [
                    [
                        'title' => 'Pelatihan Kemasan Produk & Pemasaran Digital WhatsApp Business',
                        'category' => 'DIGITAL_MARKETING',
                        'organizer' => 'Pemerintah Desa Tobadak & Dinas Koperasi UMKM',
                        'instructor' => 'Rizky Pratama, S.E. (Pendamping UMKM Kabupaten)',
                        'location' => 'Aula Kantor Desa Tobadak',
                        'date_offset' => 5,
                        'status' => 'OPEN',
                        'quota' => 30,
                        'desc' => 'Praktik foto produk menggunakan HP, pembuatan katalog WhatsApp Business, dan optimalisasi Etalase UMKM Desa.',
                    ],
                    [
                        'title' => 'Klinik Pendampingan Penerbitan NIB OSS & Sertifikasi Halal Gratis',
                        'category' => 'LEGALITY',
                        'organizer' => 'Tim Pendamping PPH & Pemerintah Desa Tobadak',
                        'instructor' => 'Hj. Rahmawati (Pendamping Produk Halal)',
                        'location' => 'Balai Pertemuan Dusun Tobadak Induk',
                        'date_offset' => -14,
                        'status' => 'COMPLETED',
                        'quota' => 25,
                        'desc' => 'Pendampingan pendaftaran NIB dan pengajuan sertifikat halal self-declare untuk pelaku usaha kuliner desa.',
                    ],
                ],
            ],
            'Topoyo' => [
                'businesses' => [
                    [
                        'code' => 'UMK-TPY-001',
                        'name' => 'Sentra VCO & Olahan Kelapa Topoyo',
                        'tagline' => 'Virgin Coconut Oil murni cold-pressed & gula semut kelapa organik',
                        'category' => 'AGRICULTURE',
                        'type' => 'GOODS',
                        'year' => 2021,
                        'scale' => 'SMALL',
                        'upgraded_from_micro' => true,
                        'lat' => -2.0521400,
                        'lng' => 119.2899100,
                        'address' => 'Dusun Topoyo, Jl. Trans Sulawesi KM 2, Desa Topoyo',
                        'hours' => 'Senin–Sabtu 08.00–17.00',
                        'wa' => '081241200201',
                        'ig' => 'vcotopoyo.official',
                        'legalities' => [
                            ['type' => 'NIB', 'number' => '8120210945201', 'status' => 'VERIFIED', 'issued' => '2024-02-15', 'expires' => null],
                            ['type' => 'HALAL', 'number' => 'ID7611000452201', 'status' => 'VERIFIED', 'issued' => '2024-09-01', 'expires' => '2028-09-01'],
                            ['type' => 'BPOM', 'number' => 'MD-0728190012045', 'status' => 'VERIFIED', 'issued' => '2025-03-10', 'expires' => '2030-03-10'],
                        ],
                        'products' => [
                            ['code' => 'TPY-VCO-01', 'name' => 'Virgin Coconut Oil (VCO) Murni 250ml', 'cat' => 'AGRICULTURE_PRODUCT', 'type' => 'GOODS', 'unit' => 'pack', 'price' => 55000, 'stock' => 'AVAILABLE', 'featured' => true, 'desc' => 'Minyak kelapa murni olahan dingin (cold-pressed) dari kelapa segar kebun Topoyo.'],
                            ['code' => 'TPY-GUL-02', 'name' => 'Gula Semut Kelapa Organik 500gr', 'cat' => 'FOOD', 'type' => 'GOODS', 'unit' => 'pack', 'price' => 35000, 'stock' => 'AVAILABLE', 'featured' => true, 'desc' => 'Pemanis alami rendah glikemik cocok untuk kopi, teh, dan kue tradisional.'],
                        ],
                        'turnover' => 24000000,
                        'expenses' => 14500000,
                        'online' => 12000000,
                        'offline' => 12000000,
                        'employees' => 6,
                    ],
                    [
                        'code' => 'UMK-TPY-002',
                        'name' => 'Anyaman Bambu & Souvenir Bambamanurung',
                        'tagline' => 'Kerajinan anyaman bambu modern, tampah, dan hampers khas Mamuju Tengah',
                        'category' => 'HANDICRAFT',
                        'type' => 'GOODS',
                        'year' => 2023,
                        'scale' => 'MICRO',
                        'upgraded_from_micro' => false,
                        'lat' => -2.0548200,
                        'lng' => 119.2932500,
                        'address' => 'Dusun Bambamanurung, Desa Topoyo',
                        'hours' => 'Senin–Sabtu 08.30–17.00',
                        'wa' => '081241200202',
                        'ig' => 'anyaman.topoyo',
                        'legalities' => [
                            ['type' => 'NIB', 'number' => '8120230945202', 'status' => 'VERIFIED', 'issued' => '2025-04-04', 'expires' => null],
                        ],
                        'products' => [
                            ['code' => 'TPY-ANY-01', 'name' => 'Keranjang Hampers Anyaman Bambu Set 3', 'cat' => 'HANDICRAFT', 'type' => 'GOODS', 'unit' => 'unit', 'price' => 85000, 'stock' => 'PREORDER', 'featured' => true, 'desc' => 'Anyaman tangan pengrajin lokal dengan finishing vernis alami anti jamur.'],
                            ['code' => 'TPY-ANY-02', 'name' => 'Tudung Saji Bambu Motif Tradisional', 'cat' => 'HOUSEHOLD', 'type' => 'GOODS', 'unit' => 'unit', 'price' => 45000, 'stock' => 'AVAILABLE', 'featured' => false, 'desc' => 'Ringan, kokoh, dan estetik untuk perlengkapan dapur rumah tangga maupun kafe.'],
                        ],
                        'turnover' => 8600000,
                        'expenses' => 4200000,
                        'online' => 4100000,
                        'offline' => 4500000,
                        'employees' => 4,
                    ],
                ],
                'trainings' => [
                    [
                        'title' => 'Workshop Pembukuan Sederhana & Strategi UMKM Naik Kelas',
                        'category' => 'FINANCE',
                        'organizer' => 'Pemerintah Desa Topoyo & BUMDes Topoyo',
                        'instructor' => 'Andi Faisal, S.Ak. (Konsultan Keuangan UMKM)',
                        'location' => 'Balai Desa Topoyo',
                        'date_offset' => 8,
                        'status' => 'OPEN',
                        'quota' => 35,
                        'desc' => 'Penyusunan laporan kas masuk/keluar, pemisahan keuangan pribadi & usaha, serta persiapan akses permodalan KUR.',
                    ],
                ],
            ],
        ];

        $monthCurrent = LocalTime::now()->startOfMonth()->toDateString();

        foreach ($villageSpecs as $villageName => $spec) {
            $village = Village::query()->where('name', $villageName)->first();
            if (! $village) {
                continue;
            }

            $actor = User::query()
                ->where('scope_type', 'village')
                ->where('scope_id', $village->id)
                ->where('is_active', true)
                ->first() ?? $fallbackActor;

            $residents = Resident::query()
                ->where('village_id', $village->id)
                ->where('life_status', 'ALIVE')
                ->orderBy('id')
                ->limit(10)
                ->get();

            if ($residents->isEmpty()) {
                continue;
            }

            $hamlets = Hamlet::query()->where('village_id', $village->id)->orderBy('id')->get();
            $createdBusinesses = [];

            foreach ($spec['businesses'] as $idx => $b) {
                $owner = $residents[$idx % $residents->count()];
                $hamlet = $hamlets->isNotEmpty() ? $hamlets[$idx % $hamlets->count()] : null;

                $business = UmkmBusiness::query()->updateOrCreate(
                    ['village_id' => $village->id, 'code' => $b['code']],
                    [
                        'owner_resident_id' => $owner->id,
                        'business_category_id' => $bizCats[$b['category']] ?? $bizCats->first(),
                        'hamlet_id' => $hamlet?->id,
                        'name' => $b['name'],
                        'tagline' => $b['tagline'],
                        'business_type' => $b['type'],
                        'established_year' => $b['year'],
                        'scale' => $b['scale'],
                        'address' => $b['address'],
                        'latitude' => $b['lat'],
                        'longitude' => $b['lng'],
                        'operating_hours' => $b['hours'],
                        'phone' => $b['wa'],
                        'whatsapp_number' => $b['wa'],
                        'instagram_handle' => $b['ig'],
                        'operational_status' => 'ACTIVE',
                        'is_published_in_storefront' => true,
                        'verification_status' => 'APPROVED',
                        'created_by' => $actor->id,
                        'submitted_by' => $actor->id,
                        'submitted_at' => now()->subDays(10),
                        'verified_by' => $actor->id,
                        'verified_at' => now()->subDays(8),
                        'approved_by' => $actor->id,
                        'approved_at' => now()->subDays(7),
                        'notes' => 'Data UMKM aktif terverifikasi desa.',
                    ]
                );

                $createdBusinesses[] = $business;

                // Scale history (support "UMKM Naik Kelas" metric)
                if ($b['upgraded_from_micro']) {
                    $business->scaleHistories()->updateOrCreate(
                        ['effective_on' => '2024-01-15'],
                        ['scale' => 'MICRO', 'basis' => 'Pendataan awal skala mikro', 'recorded_by' => $actor->id]
                    );
                    $business->scaleHistories()->updateOrCreate(
                        ['effective_on' => '2026-01-15'],
                        ['scale' => $b['scale'], 'basis' => 'Peningkatan omzet & tenaga kerja tahunan', 'recorded_by' => $actor->id]
                    );
                } else {
                    $business->scaleHistories()->updateOrCreate(
                        ['effective_on' => '2025-01-15'],
                        ['scale' => $b['scale'], 'basis' => 'Pendataan usaha desa', 'recorded_by' => $actor->id]
                    );
                }

                // Legalities
                foreach ($b['legalities'] as $leg) {
                    $hash = hash('sha256', preg_replace('/[^A-Z0-9]/', '', strtoupper($leg['number'])));
                    UmkmLegality::query()->updateOrCreate(
                        ['type' => $leg['type'], 'normalized_number_hash' => $hash],
                        [
                            'umkm_business_id' => $business->id,
                            'document_number' => $leg['number'],
                            'issued_on' => $leg['issued'],
                            'expires_on' => $leg['expires'],
                            'status' => $leg['status'],
                            'verification_method' => 'MANUAL',
                            'verified_by' => $leg['status'] === 'VERIFIED' ? $actor->id : null,
                            'verified_at' => $leg['status'] === 'VERIFIED' ? now()->subDays(5) : null,
                            'notes' => 'Dokumen fisik diperiksa oleh petugas desa.',
                            'created_by' => $actor->id,
                        ]
                    );
                }

                // Products
                foreach ($b['products'] as $p) {
                    UmkmProduct::query()->updateOrCreate(
                        ['umkm_business_id' => $business->id, 'code' => $p['code']],
                        [
                            'product_category_id' => $prodCats[$p['cat']] ?? $prodCats->first(),
                            'name' => $p['name'],
                            'type' => $p['type'],
                            'unit' => $p['unit'],
                            'price' => $p['price'],
                            'stock_status' => $p['stock'],
                            'description' => $p['desc'],
                            'is_active' => true,
                            'is_featured' => $p['featured'],
                        ]
                    );
                }

                // Monthly metric
                UmkmMonthlyMetric::query()->updateOrCreate(
                    ['umkm_business_id' => $business->id, 'period_month' => $monthCurrent],
                    [
                        'turnover' => $b['turnover'],
                        'expenses' => $b['expenses'],
                        'online_sales' => $b['online'],
                        'offline_sales' => $b['offline'],
                        'employee_count' => $b['employees'],
                        'notes' => 'Laporan perkembangan bulanan terverifikasi.',
                        'recorded_by' => $actor->id,
                    ]
                );
            }

            // Trainings & participants
            foreach ($spec['trainings'] as $t) {
                $training = UmkmTraining::query()->updateOrCreate(
                    ['village_id' => $village->id, 'title' => $t['title']],
                    [
                        'category' => $t['category'],
                        'organizer' => $t['organizer'],
                        'instructor_name' => $t['instructor'],
                        'location' => $t['location'],
                        'training_date' => LocalTime::now()->addDays($t['date_offset'])->toDateString(),
                        'start_time' => '08:30',
                        'end_time' => '12:00',
                        'quota' => $t['quota'],
                        'status' => $t['status'],
                        'description' => $t['desc'],
                        'notes' => 'Gratis bagi pelaku UMKM terdaftar di desa.',
                        'created_by' => $actor->id,
                    ]
                );

                foreach ($createdBusinesses as $bIdx => $biz) {
                    $status = $t['status'] === 'COMPLETED' ? 'COMPLETED' : 'REGISTERED';
                    UmkmTrainingParticipant::query()->updateOrCreate(
                        ['umkm_training_id' => $training->id, 'umkm_business_id' => $biz->id],
                        [
                            'participant_name' => $biz->owner?->full_name ?? $biz->name,
                            'attendance_status' => $status,
                            'certificate_number' => $status === 'COMPLETED' ? sprintf('SERT-UMKM/%s/%03d', LocalTime::now()->format('Ym'), ($training->id * 10) + $bIdx + 1) : null,
                            'registered_by' => $actor->id,
                        ]
                    );
                }
            }
        }
    }
}
