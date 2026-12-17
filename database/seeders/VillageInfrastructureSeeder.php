<?php

namespace Database\Seeders;

use App\Models\Hamlet;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageInfrastructure;
use Illuminate\Database\Seeder;

class VillageInfrastructureSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::where('name', 'like', '%Tobadak%')->first() ?? Village::first();
        if (! $village) {
            return;
        }

        $actorId = User::where('scope_id', $village->id)->value('id') ?? User::value('id');
        $hamletId = Hamlet::where('village_id', $village->id)->value('id');
        $parcelsByNumber = \App\Models\VillageLandParcel::where('village_id', $village->id)
            ->pluck('id', 'parcel_number');

        VillageInfrastructure::where('village_id', $village->id)
            ->whereIn('name', [
                'Masjid & Mushola',
                'Gereja Kristen & Katolik',
                'Lapangan Sepak Bola & Voli Desa',
            ])
            ->delete();

        $items = [
            // Transportasi & Komunikasi
            ['transport_comm', 'Jalan Desa', 'Jalan Aspal Desa Tobadak', 6.5, 1.2, 'km', 'ADA', 'BAIK', 'Pemerintah Desa', 'Poros Dusun Tobadak Induk', 'Jalan utama antar dusun beraspal hotmix', null],
            ['transport_comm', 'Jalan Desa', 'Jalan Rabat Beton / Konblok Lingkungan', 12.4, 0.5, 'km', 'ADA', 'BAIK', 'Pemerintah Desa', 'Seluruh RT', 'Dibangun melalui Dana Desa', null],
            ['transport_comm', 'Jalan Antar Desa & Kabupaten', 'Jalan Kabupaten Melintasi Desa', 8.2, 0.8, 'km', 'ADA', 'BAIK', 'Pemerintah Kabupaten/Kota', 'Jalan Trans Sulawesi - Tobadak', 'Akses utama menuju ibu kota kecamatan', null],
            ['transport_comm', 'Jembatan', 'Jembatan Beton Penghubung Dusun', 2, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Dusun Salubiro', 'Kapasitas beban 10 ton', null],
            ['transport_comm', 'Angkutan Darat', 'Angkutan Pedesaan & Pick-up Barang', 14, 0, 'unit', 'ADA', 'BAIK', 'Swasta', 'Pasar Tobadak', 'Melayani trayek Tobadak - Topoyo', null],
            ['transport_comm', 'Telekomunikasi & Pos', 'Menara BTS & Jaringan Seluler 4G', 2, 0, 'unit', 'ADA', 'BAIK', 'Swasta', 'Bukit Tobadak', 'Jangkauan sinyal 4G merata di 3 dusun', null],
            ['transport_comm', 'Media Informasi', 'Papan Pengumuman & Informasi Desa', 4, 0, 'buah', 'ADA', 'BAIK', 'Pemerintah Desa', 'Kantor Desa & Balai Dusun', 'Media pengumuman APBDes dan layanan publik', null],

            // Energi, Air Bersih, Irigasi & Kebersihan
            ['utilities_sanitation', 'Energi & Penerangan', 'Jaringan Listrik PLN Rumah Tangga', 920, 0, 'KK', 'ADA', 'BAIK', 'Pemerintah Provinsi/Pusat', 'Seluruh Wilayah Desa', 'Rasio elektrifikasi 98%', null],
            ['utilities_sanitation', 'Energi & Penerangan', 'Lampu Penerangan Jalan Umum (PJU) Tenaga Surya', 42, 3, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Jalan Poros Desa', '3 titik memerlukan penggantian baterai', null],
            ['utilities_sanitation', 'Air Bersih', 'Jaringan Pipa Air Bersih (PAMDes / SPAMS)', 2, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Dusun Tobadak Induk & Salubiro', 'Melayani 410 KK', null],
            ['utilities_sanitation', 'Air Bersih', 'Sumur Bor & Sumur Gali Warga', 85, 4, 'unit', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Seluruh Dusun', 'Kualitas air baik dan tidak berbau', null],
            ['utilities_sanitation', 'Saluran Irigasi', 'Saluran Irigasi Primer & Sekunder', 3850, 420, 'meter', 'ADA', 'RUSAK_RINGAN', 'Pemerintah Kabupaten/Kota', 'Area Persawahan Tobadak', 'Normalisasi sedimen dijadwalkan tahun berjalan', null],
            ['utilities_sanitation', 'Sanitasi & Drainase', 'Saluran Drainase Lingkungan Permukiman', 2400, 150, 'meter', 'ADA', 'BAIK', 'Pemerintah Desa', 'Dusun Tobadak Induk', 'Kondisi lancar', null],
            ['utilities_sanitation', 'Kebersihan & Persampahan', 'Tempat Pembuangan Sampah Sementara (TPS) & Gerobak', 3, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Pasar & Dusun Induk', 'Dikelola unit kebersihan BUMDes', null],

            // Sarana Pemerintahan, Ibadah, Olahraga & Publik
            ['public_governance', 'Prasarana Pemerintah Desa', 'Gedung Kantor Pemerintah Desa Tobadak', 1, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Jl. Poros Tobadak Km. 2', 'Memiliki 8 ruang kerja, listrik, air bersih, dan internet', 'TBD-PEM-001', ['facility_type' => 'Kantor Pemerintah Desa', 'manager_name' => 'Sekretariat Desa Tobadak', 'leader_name' => 'Kepala Desa Tobadak', 'leader_role' => 'Penanggung Jawab', 'capacity' => '8 Ruang Kerja', 'latitude' => -2.1476500, 'longitude' => 119.3398500]],
            ['public_governance', 'Prasarana Pemerintah Desa', 'Balai Pertemuan / Aula Desa Tobadak', 1, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Kompleks Kantor Desa', 'Kapasitas 200 orang untuk Musdes', 'TBD-PEM-001', ['facility_type' => 'Gedung Serbaguna', 'manager_name' => 'Kaur Umum & TU', 'capacity' => '200 Orang', 'latitude' => -2.1478000, 'longitude' => 119.3401000]],
            ['public_governance', 'Prasarana BPD & Dusun', 'Ruang Kerja & Sekretariat BPD', 1, 0, 'ruang', 'ADA', 'BAIK', 'Pemerintah Desa', 'Kompleks Kantor Desa', 'Lengkap dengan meja rapat dan arsip BPD', 'TBD-PEM-001'],
            ['public_governance', 'Prasarana BPD & Dusun', 'Balai Pertemuan Dusun', 3, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', '3 Dusun', '1 unit di tiap dusun', null],
            ['public_governance', 'Prasarana Peribadatan', 'Masjid Besar Al-Ikhlas Tobadak', 1, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Tobadak Induk', 'Masjid induk desa dengan kegiatan pengajian rutin', null, ['facility_type' => 'Masjid', 'religion_type' => 'Islam', 'manager_name' => 'Takmir Masjid Al-Ikhlas', 'leader_name' => 'Ust. H. Darwis', 'leader_role' => 'Ustadz / Imam Masjid', 'leader_phone' => '081342001122', 'capacity' => '450 Jamaah', 'latitude' => -2.0859000, 'longitude' => 119.3409000]],
            ['public_governance', 'Prasarana Peribadatan', 'Masjid Nurul Huda Salubiro', 1, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Salubiro', 'Masjid jami wilayah Dusun Salubiro', null, ['facility_type' => 'Masjid', 'religion_type' => 'Islam', 'manager_name' => 'Takmir Masjid Nurul Huda', 'leader_name' => 'Ust. Mansur Rahman', 'leader_role' => 'Ustadz / Imam Masjid', 'leader_phone' => '081342001133', 'capacity' => '250 Jamaah', 'latitude' => -2.0872000, 'longitude' => 119.3385000]],
            ['public_governance', 'Prasarana Peribadatan', 'Masjid Babussalam Tobadak II', 1, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Tobadak II', 'Masjid lingkungan Dusun Tobadak II', null, ['facility_type' => 'Masjid', 'religion_type' => 'Islam', 'manager_name' => 'Takmir Masjid Babussalam', 'leader_name' => 'Ust. Syahrir', 'leader_role' => 'Ustadz / Imam Masjid', 'capacity' => '200 Jamaah', 'latitude' => -2.0848000, 'longitude' => 119.3422000]],
            ['public_governance', 'Prasarana Peribadatan', 'Mushola Al-Amin Kantor Desa', 1, 0, 'buah', 'ADA', 'BAIK', 'Pemerintah Desa', 'Kompleks Kantor Desa', 'Mushola pelayanan aparatur dan warga', 'TBD-PEM-001', ['facility_type' => 'Mushola / Langgar', 'religion_type' => 'Islam', 'manager_name' => 'Pengurus Mushola Al-Amin', 'leader_name' => 'Ust. Imran', 'leader_role' => 'Ustadz / Imam Masjid', 'capacity' => '60 Jamaah', 'latitude' => -2.0863500, 'longitude' => 119.3399500]],
            ['public_governance', 'Prasarana Peribadatan', 'Mushola Baiturrahman Dusun Induk', 1, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Tobadak Induk RT 03', 'Mushola warga dan TPA anak-anak', null, ['facility_type' => 'Mushola / Langgar', 'religion_type' => 'Islam', 'manager_name' => 'Pengurus Mushola Baiturrahman', 'leader_name' => 'Ust. Fadli', 'leader_role' => 'Ustadz / Imam Masjid', 'capacity' => '80 Jamaah', 'latitude' => -2.0853000, 'longitude' => 119.3392000]],
            ['public_governance', 'Prasarana Peribadatan', 'Gereja Toraja Jemaat Tobadak', 1, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Tobadak II', 'Aktif melaksanakan ibadah minggu dan persekutuan', null, ['facility_type' => 'Gereja Kristen', 'religion_type' => 'Kristen', 'manager_name' => 'Majelis Gereja Jemaat Tobadak', 'leader_name' => 'Pdt. Yohanis Mangape, S.Th', 'leader_role' => 'Pendeta', 'leader_phone' => '081342003344', 'capacity' => '250 Jemaat', 'latitude' => -2.0879000, 'longitude' => 119.3418000]],
            ['public_governance', 'Prasarana Peribadatan', 'Gereja GPdI Bukit Zaitun Tobadak', 1, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Tobadak II RT 02', 'Ibadah jemaat GPdI Tobadak', null, ['facility_type' => 'Gereja Kristen', 'religion_type' => 'Kristen', 'manager_name' => 'Majelis GPdI Bukit Zaitun', 'leader_name' => 'Pdt. Daniel Rante', 'leader_role' => 'Pendeta', 'capacity' => '150 Jemaat', 'latitude' => -2.0884000, 'longitude' => 119.3426000]],
            ['public_governance', 'Prasarana Peribadatan', 'Gereja Katolik St. Yoseph Tobadak', 1, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Salubiro', 'Aktif melayani umat Katolik wilayah Tobadak', null, ['facility_type' => 'Gereja Katolik', 'religion_type' => 'Katolik', 'manager_name' => 'Dewan Pastoral Stasi Tobadak', 'leader_name' => 'Pastor Yohanes, Pr', 'leader_role' => 'Pastor / Romo', 'capacity' => '180 Umat', 'latitude' => -2.0891000, 'longitude' => 119.3382000]],
            ['public_governance', 'Prasarana Olahraga', 'Lapangan Sepak Bola Merdeka Tobadak', 1, 0, 'lokasi', 'ADA', 'BAIK', 'Pemerintah Desa', 'Pusat Desa Tobadak', 'Lapangan utama desa untuk turnamen dan upacara', 'TBD-PEM-002', ['facility_type' => 'Lapangan Sepak Bola', 'manager_name' => 'Karang Taruna Tunas Tobadak', 'leader_name' => 'Rahmat Hidayat', 'leader_role' => 'Ketua Pengelola', 'leader_phone' => '085242005566', 'capacity' => '105 x 68 meter', 'latitude' => -2.0869000, 'longitude' => 119.3392000]],
            ['public_governance', 'Prasarana Olahraga', 'Lapangan Voli Dusun Induk', 1, 0, 'lokasi', 'ADA', 'BAIK', 'Pemerintah Desa', 'Dusun Tobadak Induk', 'Lapangan voli pemuda dusun induk', 'TBD-PEM-002', ['facility_type' => 'Lapangan Voli / Basket', 'manager_name' => 'Karang Taruna Dusun Induk', 'leader_name' => 'Ardiansyah', 'leader_role' => 'Ketua Pengelola', 'capacity' => '18 x 9 meter', 'latitude' => -2.0866000, 'longitude' => 119.3396000]],
            ['public_governance', 'Prasarana Olahraga', 'Lapangan Voli Dusun Salubiro', 1, 0, 'lokasi', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Salubiro', 'Lapangan voli warga Salubiro', null, ['facility_type' => 'Lapangan Voli / Basket', 'manager_name' => 'Pemuda Salubiro', 'leader_name' => 'Hendrik', 'leader_role' => 'Ketua Pengelola', 'capacity' => '18 x 9 meter', 'latitude' => -2.0875000, 'longitude' => 119.3379000]],
            ['public_governance', 'Hiburan & Rekreasi', 'Taman Ruang Terbuka Hijau & Bermain Anak', 1, 0, 'lokasi', 'ADA', 'BAIK', 'Pemerintah Desa', 'Pusat Desa Tobadak', 'Aktif dimanfaatkan warga sore hari', 'TBD-PEM-002', ['facility_type' => 'Taman Desa', 'manager_name' => 'BUMDes Tunas Mandiri Tobadak', 'leader_name' => 'Kasi Kesejahteraan', 'leader_role' => 'Penanggung Jawab', 'latitude' => -2.1480500, 'longitude' => 119.3394500]],
        ];

        foreach ($items as $row) {
            [$group, $sub, $name, $good, $damaged, $unit, $avail, $cond, $owner, $loc, $notes, $parcelNumber] = $row;
            $extra = $row[12] ?? [];
            VillageInfrastructure::updateOrCreate(
                [
                    'village_id' => $village->id,
                    'category_group' => $group,
                    'sub_category' => $sub,
                    'name' => $name,
                ],
                [
                    'facility_type' => $extra['facility_type'] ?? null,
                    'religion_type' => $extra['religion_type'] ?? null,
                    'good_qty' => $good,
                    'damaged_qty' => $damaged,
                    'unit' => $unit,
                    'availability_status' => $avail,
                    'condition_status' => $cond,
                    'ownership' => $owner,
                    'manager_name' => $extra['manager_name'] ?? null,
                    'leader_name' => $extra['leader_name'] ?? null,
                    'leader_role' => $extra['leader_role'] ?? null,
                    'leader_phone' => $extra['leader_phone'] ?? null,
                    'capacity' => $extra['capacity'] ?? null,
                    'hamlet_id' => $hamletId,
                    'village_land_parcel_id' => $parcelNumber ? ($parcelsByNumber[$parcelNumber] ?? null) : null,
                    'location_text' => $loc,
                    'latitude' => $extra['latitude'] ?? null,
                    'longitude' => $extra['longitude'] ?? null,
                    'notes' => $notes,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]
            );
        }
    }
}
