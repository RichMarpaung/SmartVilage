<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\InstitutionDivision;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ComplaintInstitutionSeeder extends Seeder
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function mamujuTengahOpds(): array
    {
        return [
            [
                'code' => 'dinas_pupr',
                'name' => 'Dinas Pekerjaan Umum dan Penataan Ruang',
                'short' => 'pupr',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'bina_marga', 'name' => 'Bidang Bina Marga'],
                    ['code' => 'cipta_karya', 'name' => 'Bidang Cipta Karya'],
                    ['code' => 'sumber_daya_air', 'name' => 'Bidang Sumber Daya Air & Penataan Ruang'],
                ],
            ],
            [
                'code' => 'dinas_kesehatan',
                'name' => 'Dinas Kesehatan',
                'short' => 'dinkes',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'pelayanan_kesehatan', 'name' => 'Bidang Pelayanan Kesehatan'],
                    ['code' => 'kesmas_gizi', 'name' => 'Bidang Kesehatan Masyarakat & Gizi'],
                    ['code' => 'p2p', 'name' => 'Bidang Pencegahan & Pengendalian Penyakit'],
                ],
            ],
            [
                'code' => 'dinas_pendidikan_kebudayaan',
                'name' => 'Dinas Pendidikan dan Kebudayaan',
                'short' => 'disdikbud',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'paud_dikdas', 'name' => 'Bidang Pembinaan PAUD & Pendidikan Dasar'],
                    ['code' => 'kebudayaan_ketenagaan', 'name' => 'Bidang Kebudayaan & Tenaga Pendidik'],
                ],
            ],
            [
                'code' => 'dinas_ketahanan_pangan_pertanian',
                'name' => 'Dinas Ketahanan Pangan dan Pertanian',
                'short' => 'dkpp',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'tanaman_perkebunan', 'name' => 'Bidang Tanaman Pangan, Hortikultura & Perkebunan'],
                    ['code' => 'pangan_peternakan', 'name' => 'Bidang Ketahanan Pangan & Peternakan'],
                ],
            ],
            [
                'code' => 'dinas_pmptsp',
                'name' => 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu',
                'short' => 'dpmptsp',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'perizinan_berusaha', 'name' => 'Bidang Pelayanan Perizinan Berusaha'],
                    ['code' => 'penanaman_modal', 'name' => 'Bidang Penanaman Modal & Pengaduan Layanan'],
                ],
            ],
            [
                'code' => 'dinas_pmd',
                'name' => 'Dinas Pemberdayaan Masyarakat dan Desa',
                'short' => 'pmd',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'pemerintahan_desa', 'name' => 'Bidang Pemerintahan & Administrasi Desa'],
                    ['code' => 'pemberdayaan_masyarakat', 'name' => 'Bidang Kelembagaan & Pemberdayaan Masyarakat'],
                ],
            ],
            [
                'code' => 'dinas_sosial',
                'name' => 'Dinas Sosial',
                'short' => 'dinsos',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'linjamsos', 'name' => 'Bidang Perlindungan & Jaminan Sosial'],
                    ['code' => 'rehsos', 'name' => 'Bidang Rehabilitasi & Pemberdayaan Sosial'],
                ],
            ],
            [
                'code' => 'dinas_lingkungan_hidup',
                'name' => 'Dinas Lingkungan Hidup',
                'short' => 'dlh',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'persampahan_limbah', 'name' => 'Bidang Pengelolaan Sampah & Limbah B3'],
                    ['code' => 'tata_lingkungan', 'name' => 'Bidang Tata Lingkungan & Pengendalian Pencemaran'],
                ],
            ],
            [
                'code' => 'dinas_perkimtan',
                'name' => 'Dinas Perumahan Rakyat dan Kawasan Permukiman serta Pertanahan',
                'short' => 'perkimtan',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'perumahan_permukiman', 'name' => 'Bidang Perumahan & Kawasan Permukiman'],
                    ['code' => 'pertanahan_psu', 'name' => 'Bidang Pertanahan & Prasarana Sarana Utilitas'],
                ],
            ],
            [
                'code' => 'dinas_pora',
                'name' => 'Dinas Kepemudaan, Olahraga dan Pariwisata',
                'short' => 'dispora',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'kepemudaan_olahraga', 'name' => 'Bidang Kepemudaan & Olahraga'],
                    ['code' => 'pariwisata_ekraf', 'name' => 'Bidang Destinasi & Ekonomi Kreatif Pariwisata'],
                ],
            ],
            [
                'code' => 'dinas_perhubungan',
                'name' => 'Dinas Perhubungan',
                'short' => 'dishub',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'lalu_lintas', 'name' => 'Bidang Lalu Lintas & Angkutan Jalan'],
                    ['code' => 'keselamatan_perlengkapan', 'name' => 'Bidang Keselamatan, Perlengkapan Jalan & Parkir'],
                ],
            ],
            [
                'code' => 'dinas_perikanan',
                'name' => 'Dinas Perikanan',
                'short' => 'perikanan',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'perikanan_tangkap', 'name' => 'Bidang Perikanan Tangkap & Kenelayanan'],
                    ['code' => 'perikanan_budidaya', 'name' => 'Bidang Perikanan Budidaya & Pengolahan Hasil'],
                ],
            ],
            [
                'code' => 'dinas_dukcapil',
                'name' => 'Dinas Kependudukan dan Pencatatan Sipil',
                'short' => 'dukcapil',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'pendaftaran_penduduk', 'name' => 'Bidang Pelayanan Pendaftaran Penduduk'],
                    ['code' => 'pencatatan_sipil', 'name' => 'Bidang Pelayanan Pencatatan Sipil'],
                ],
            ],
            [
                'code' => 'dinas_kominfopers',
                'name' => 'Dinas Komunikasi, Informatika, Statistik dan Persandian',
                'short' => 'kominfo',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'egov_telekomunikasi', 'name' => 'Bidang E-Government, Jaringan & Telekomunikasi'],
                    ['code' => 'ikp_statistik', 'name' => 'Bidang Informasi Publik, Statistik & Persandian'],
                ],
            ],
            [
                'code' => 'dinas_p3ap2kb',
                'name' => 'Dinas Pemberdayaan Perempuan dan Perlindungan Anak serta Pengendalian Penduduk dan Keluarga Berencana',
                'short' => 'p3ap2kb',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'ppa', 'name' => 'Bidang Pemberdayaan Perempuan & Perlindungan Anak'],
                    ['code' => 'dalduk_kb', 'name' => 'Bidang Pengendalian Penduduk & Keluarga Berencana'],
                ],
            ],
            [
                'code' => 'dinas_perpustakaan_kearsipan',
                'name' => 'Dinas Perpustakaan dan Kearsipan',
                'short' => 'perpustakaan',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'perpustakaan_literasi', 'name' => 'Bidang Layanan Perpustakaan & Literasi Desa'],
                    ['code' => 'kearsipan', 'name' => 'Bidang Pengelolaan & Pembinaan Kearsipan'],
                ],
            ],
            [
                'code' => 'dinas_transnaker',
                'name' => 'Dinas Transmigrasi dan Tenaga Kerja',
                'short' => 'transnaker',
                'type' => 'dinas',
                'divisions' => [
                    ['code' => 'tenaga_kerja', 'name' => 'Bidang Penempatan Tenaga Kerja & Pelatihan Vokasi'],
                    ['code' => 'transmigrasi', 'name' => 'Bidang Pembinaan Kawasan Transmigrasi'],
                ],
            ],
        ];
    }

    public function run(): void
    {
        foreach (self::mamujuTengahOpds() as $opd) {
            $institution = Institution::query()->updateOrCreate(
                ['code' => $opd['code']],
                [
                    'uid' => Institution::query()->where('code', $opd['code'])->value('uid') ?? (string) Str::ulid(),
                    'name' => $opd['name'],
                    'type' => $opd['type'],
                    'is_active' => true,
                ],
            );

            foreach ($opd['divisions'] as $division) {
                InstitutionDivision::query()->updateOrCreate(
                    ['institution_id' => $institution->id, 'code' => $division['code']],
                    [
                        'uid' => InstitutionDivision::query()->where('institution_id', $institution->id)->where('code', $division['code'])->value('uid') ?? (string) Str::ulid(),
                        'name' => $division['name'],
                        'is_active' => true,
                    ],
                );
            }
        }

        foreach ([
            ['code' => 'puskesmas', 'name' => 'Puskesmas', 'type' => 'fasilitas_kesehatan'],
            ['code' => 'dinas_pemadam_kebakaran', 'name' => 'Dinas Pemadam Kebakaran dan Penyelamatan', 'type' => 'dinas'],
            ['code' => 'bpbd', 'name' => 'Badan Penanggulangan Bencana Daerah', 'type' => 'badan'],
            ['code' => 'satpol_pp', 'name' => 'Satuan Polisi Pamong Praja', 'type' => 'satuan'],
            ['code' => 'polsek', 'name' => 'Kepolisian Sektor', 'type' => 'kepolisian'],
        ] as $institution) {
            Institution::query()->updateOrCreate(
                ['code' => $institution['code']],
                [
                    'uid' => Institution::query()->where('code', $institution['code'])->value('uid') ?? (string) Str::ulid(),
                    'name' => $institution['name'],
                    'type' => $institution['type'],
                    'is_active' => true,
                ],
            );
        }
    }
}
