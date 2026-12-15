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
            ['public_governance', 'Prasarana Pemerintah Desa', 'Gedung Kantor Pemerintah Desa Tobadak', 1, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Jl. Poros Tobadak Km. 2', 'Memiliki 8 ruang kerja, listrik, air bersih, dan internet', 'TBD-PEM-001'],
            ['public_governance', 'Prasarana Pemerintah Desa', 'Balai Pertemuan / Aula Desa Tobadak', 1, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', 'Kompleks Kantor Desa', 'Kapasitas 200 orang untuk Musdes', 'TBD-PEM-001'],
            ['public_governance', 'Prasarana BPD & Dusun', 'Ruang Kerja & Sekretariat BPD', 1, 0, 'ruang', 'ADA', 'BAIK', 'Pemerintah Desa', 'Kompleks Kantor Desa', 'Lengkap dengan meja rapat dan arsip BPD', 'TBD-PEM-001'],
            ['public_governance', 'Prasarana BPD & Dusun', 'Balai Pertemuan Dusun', 3, 0, 'unit', 'ADA', 'BAIK', 'Pemerintah Desa', '3 Dusun', '1 unit di tiap dusun', null],
            ['public_governance', 'Prasarana Peribadatan', 'Masjid & Mushola', 5, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Tersebar di 3 Dusun', '3 Masjid Jami dan 2 Mushola', null],
            ['public_governance', 'Prasarana Peribadatan', 'Gereja Kristen & Katolik', 2, 0, 'buah', 'ADA', 'BAIK', 'Swadaya Masyarakat', 'Dusun Tobadak II', 'Aktif digunakan jemaat', null],
            ['public_governance', 'Prasarana Olahraga', 'Lapangan Sepak Bola & Voli Desa', 3, 0, 'lokasi', 'ADA', 'BAIK', 'Pemerintah Desa', 'Lapangan Merdeka Tobadak', '1 lapangan sepak bola dan 2 lapangan voli', 'TBD-PEM-002'],
            ['public_governance', 'Hiburan & Rekreasi', 'Taman Ruang Terbuka Hijau & Bermain Anak', 1, 0, 'lokasi', 'ADA', 'BAIK', 'Pemerintah Desa', 'Pusat Desa Tobadak', 'Aktif dimanfaatkan warga sore hari', 'TBD-PEM-002'],
        ];

        foreach ($items as [$group, $sub, $name, $good, $damaged, $unit, $avail, $cond, $owner, $loc, $notes, $parcelNumber]) {
            VillageInfrastructure::updateOrCreate(
                [
                    'village_id' => $village->id,
                    'category_group' => $group,
                    'sub_category' => $sub,
                    'name' => $name,
                ],
                [
                    'good_qty' => $good,
                    'damaged_qty' => $damaged,
                    'unit' => $unit,
                    'availability_status' => $avail,
                    'condition_status' => $cond,
                    'ownership' => $owner,
                    'hamlet_id' => $hamletId,
                    'village_land_parcel_id' => $parcelNumber ? ($parcelsByNumber[$parcelNumber] ?? null) : null,
                    'location_text' => $loc,
                    'notes' => $notes,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]
            );
        }
    }
}
