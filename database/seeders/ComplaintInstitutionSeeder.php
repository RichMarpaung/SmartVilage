<?php

namespace Database\Seeders;

use App\Models\Institution;
use Illuminate\Database\Seeder;

class ComplaintInstitutionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'dinas_pupr', 'name' => 'Dinas Pekerjaan Umum dan Penataan Ruang', 'type' => 'dinas'],
            ['code' => 'dinas_perhubungan', 'name' => 'Dinas Perhubungan', 'type' => 'dinas'],
            ['code' => 'dinas_kesehatan', 'name' => 'Dinas Kesehatan', 'type' => 'dinas'],
            ['code' => 'puskesmas', 'name' => 'Puskesmas', 'type' => 'fasilitas_kesehatan'],
            ['code' => 'dinas_pemadam_kebakaran', 'name' => 'Dinas Pemadam Kebakaran dan Penyelamatan', 'type' => 'dinas'],
            ['code' => 'bpbd', 'name' => 'Badan Penanggulangan Bencana Daerah', 'type' => 'badan'],
            ['code' => 'dinas_lingkungan_hidup', 'name' => 'Dinas Lingkungan Hidup', 'type' => 'dinas'],
            ['code' => 'dinas_sosial', 'name' => 'Dinas Sosial', 'type' => 'dinas'],
            ['code' => 'satpol_pp', 'name' => 'Satuan Polisi Pamong Praja', 'type' => 'satuan'],
            ['code' => 'polsek', 'name' => 'Kepolisian Sektor', 'type' => 'kepolisian'],
        ] as $institution) {
            Institution::query()->firstOrCreate(['code' => $institution['code']], $institution);
        }
    }
}
