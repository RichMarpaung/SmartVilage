<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageRegulation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VillageRegulationSeeder extends Seeder
{
    public function run(): void
    {
        $fallbackUserId = User::query()->value('id');

        $templates = [
            [
                'regulation_type' => 'VILLAGE_REGULATION',
                'regulation_number' => '01/PERDES/2026',
                'stipulated_at' => '2026-01-12',
                'title' => 'Retribusi Pelayanan Keamanan dan Ketertiban Lingkungan Desa',
                'summary' => 'Mengatur penyelenggaraan siskamling, pos keamanan dusun, serta besaran iuran/retribusi pelayanan keamanan lingkungan desa.',
                'agreement_at' => '2026-01-09',
                'reported_number' => '140/012/PEMDES/2026',
                'reported_at' => '2026-01-15',
                'village_gazette_number' => '01/LD/2026',
                'village_gazette_promulgated_at' => '2026-01-16',
                'notes' => 'Dasar hukum retribusi keamanan lingkungan desa.',
            ],
            [
                'regulation_type' => 'VILLAGE_REGULATION',
                'regulation_number' => '02/PERDES/2026',
                'stipulated_at' => '2026-01-19',
                'title' => 'Retribusi Pelayanan Kebersihan dan Pengelolaan Sampah Desa',
                'summary' => 'Mengatur tata kelola pengangkutan sampah rumah tangga dan tempat usaha serta tarif retribusi kebersihan desa.',
                'agreement_at' => '2026-01-16',
                'reported_number' => '140/018/PEMDES/2026',
                'reported_at' => '2026-01-22',
                'village_gazette_number' => '02/LD/2026',
                'village_gazette_promulgated_at' => '2026-01-23',
                'notes' => 'Dasar hukum retribusi kebersihan desa.',
            ],
            [
                'regulation_type' => 'VILLAGE_REGULATION',
                'regulation_number' => '03/PERDES/2026',
                'stipulated_at' => '2026-02-02',
                'title' => 'Pengelolaan dan Retribusi Pasar Desa',
                'summary' => 'Mengatur pemanfaatan kios, los, dan lapak pasar desa beserta ketentuan retribusi bulanan/harian pedagang.',
                'agreement_at' => '2026-01-30',
                'reported_number' => '140/029/PEMDES/2026',
                'reported_at' => '2026-02-05',
                'village_gazette_number' => '03/LD/2026',
                'village_gazette_promulgated_at' => '2026-02-06',
                'notes' => 'Dasar hukum retribusi fasilitas pasar desa.',
            ],
            [
                'regulation_type' => 'HEAD_REGULATION',
                'regulation_number' => '01/PERKADES/2026',
                'stipulated_at' => '2026-02-10',
                'title' => 'Petunjuk Pelaksanaan Pemungutan Retribusi Jasa Umum Desa',
                'summary' => 'Mengatur tata cara penagihan, pencatatan bukti pembayaran, dan penyetoran hasil retribusi desa ke kas desa.',
                'agreement_at' => null,
                'reported_number' => '140/035/PEMDES/2026',
                'reported_at' => '2026-02-12',
                'village_news_number' => '01/BD/2026',
                'village_news_promulgated_at' => '2026-02-13',
                'notes' => 'Peraturan pelaksana pemungutan retribusi desa.',
            ],
        ];

        Village::query()
            ->whereHas('hamlets')
            ->select('id')
            ->each(function (Village $village) use ($templates, $fallbackUserId): void {
                $actorId = User::query()
                    ->where('scope_type', 'village')
                    ->where('scope_id', $village->id)
                    ->value('id') ?? $fallbackUserId;

                foreach ($templates as $item) {
                    VillageRegulation::query()->firstOrCreate(
                        [
                            'village_id' => $village->id,
                            'regulation_number' => $item['regulation_number'],
                        ],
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
