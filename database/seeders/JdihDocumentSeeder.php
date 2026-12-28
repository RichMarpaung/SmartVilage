<?php

namespace Database\Seeders;

use App\Models\JdihDocument;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JdihDocumentSeeder extends Seeder
{
    public function run(): void
    {
        $fallbackUserId = User::query()->value('id');

        JdihDocument::query()->firstOrCreate(
            ['village_id' => null, 'title' => 'Kajian atau Penelitian Hukum Nomor - Tahun 2026 Tentang Reformulasi Pelatihan Struktural Kepemimpinan: Menuju ASN Yang Progresif dan Adaptif'],
            [
                'uid' => (string) Str::ulid(),
                'document_type' => 'KAJIAN_PENELITIAN_HUKUM',
                'regulation_number' => '-',
                'year' => 2026,
                'main_entry_heading' => 'Indonesia. Kementerian Desa dan Pembangunan Daerah Tertinggal',
                'subject' => 'ASN - ADAPTIF - PROGRESIF',
                'stipulated_place' => 'Jakarta',
                'stipulated_at' => '2026-08-17',
                'promulgated_at' => '2026-08-17',
                'effective_at' => '2026-08-17',
                'source' => 'Policy Brief',
                'language' => 'Indonesia',
                'legal_field' => 'Menuju ASN Yang Progresif dan Adaptif',
                'location' => 'Kemendesa PDT',
                'status' => 'BERLAKU',
                'created_by' => $fallbackUserId,
                'updated_by' => $fallbackUserId,
            ],
        );

        Village::query()
            ->whereHas('hamlets')
            ->select('id', 'name')
            ->each(function (Village $village) use ($fallbackUserId): void {
                $actorId = User::query()
                    ->where('scope_type', 'village')
                    ->where('scope_id', $village->id)
                    ->value('id') ?? $fallbackUserId;

                $items = [
                    [
                        'document_type' => 'PERATURAN_DESA',
                        'title' => 'Peraturan Desa '.$village->name.' Nomor 01 Tahun 2026 tentang Retribusi Pelayanan Keamanan dan Ketertiban Lingkungan',
                        'regulation_number' => '01/PERDES/2026',
                        'year' => 2026,
                        'main_entry_heading' => 'Pemerintah Desa '.$village->name,
                        'subject' => 'RETRIBUSI - KEAMANAN LINGKUNGAN DESA',
                        'stipulated_place' => $village->name,
                        'stipulated_at' => '2026-01-12',
                        'promulgated_at' => '2026-01-16',
                        'effective_at' => '2026-01-16',
                        'source' => 'Lembaran Desa Tahun 2026 Nomor 01',
                        'language' => 'Indonesia',
                        'legal_field' => 'Hukum Administrasi & Keuangan Desa',
                        'location' => 'Kantor Desa '.$village->name,
                        'status' => 'BERLAKU',
                    ],
                    [
                        'document_type' => 'PERATURAN_KEPALA_DESA',
                        'title' => 'Peraturan Kepala Desa '.$village->name.' Nomor 01 Tahun 2026 tentang Petunjuk Pelaksanaan Pemungutan Retribusi Jasa Umum Desa',
                        'regulation_number' => '01/PERKADES/2026',
                        'year' => 2026,
                        'main_entry_heading' => 'Kepala Desa '.$village->name,
                        'subject' => 'PETUNJUK PELAKSANAAN - RETRIBUSI DESA',
                        'stipulated_place' => $village->name,
                        'stipulated_at' => '2026-02-10',
                        'promulgated_at' => '2026-02-13',
                        'effective_at' => '2026-02-13',
                        'source' => 'Berita Desa Tahun 2026 Nomor 01',
                        'language' => 'Indonesia',
                        'legal_field' => 'Hukum Administrasi Pemerintahan Desa',
                        'location' => 'Kantor Desa '.$village->name,
                        'status' => 'BERLAKU',
                    ],
                ];

                foreach ($items as $item) {
                    JdihDocument::query()->firstOrCreate(
                        ['village_id' => $village->id, 'regulation_number' => $item['regulation_number']],
                        [
                            ...$item,
                            'uid' => (string) Str::ulid(),
                            'created_by' => $actorId,
                            'updated_by' => $actorId,
                        ],
                    );
                }
            });
    }
}
