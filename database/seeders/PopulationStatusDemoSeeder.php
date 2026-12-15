<?php

namespace Database\Seeders;

use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\MovementRegistration;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use RuntimeException;

class PopulationStatusDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('PopulationStatusDemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $targets = [
            ['code' => '76.06.04.2002', 'prefix' => '760604', 'label' => 'Topoyo', 'operator' => 'operator_topoyo', 'head' => 'kepala_topoyo'],
            ['code' => '76.06.01.2003', 'prefix' => '760601', 'label' => 'Tobadak', 'operator' => 'operator_tobadak', 'head' => 'kepala_tobadak'],
        ];

        $fallbackActor = User::query()->where('username', 'super_admin')->first();

        foreach ($targets as $idx => $target) {
            $village = Village::query()->where('code', $target['code'])->first();
            if (! $village) {
                continue;
            }

            $hamlet = Hamlet::query()->where('village_id', $village->id)->first();
            $unit = NeighborhoodUnit::query()->where('village_id', $village->id)->first();
            $operator = User::query()->where('username', $target['operator'])->first() ?? $fallbackActor;
            $kepalaDesa = User::query()->where('username', $target['head'])->first() ?? $operator;
            $otherVillage = Village::query()->whereKeyNot($village->id)->first();

            $baseCard = FamilyCard::query()->where('village_id', $village->id)->first();
            if (! $baseCard) {
                $baseCard = FamilyCard::query()->create([
                    'number' => $target['prefix'].'0101260001',
                    'head_name' => 'Kepala Keluarga '.$target['label'],
                    'address' => 'Dusun '.($hamlet?->name ?? $target['label']).', Desa '.$village->name,
                    'village_id' => $village->id,
                    'hamlet_id' => $hamlet?->id,
                    'neighborhood_unit_id' => $unit?->id,
                    'status' => 'ACTIVE',
                ]);
            }

            $common = [
                'family_card_number' => $baseCard->number,
                'family_card_id' => $baseCard->id,
                'citizenship' => 'INDONESIAN_CITIZEN',
                'religion' => 'ISLAM',
                'marital_status' => 'MARRIED',
                'marriage_registration_status' => 'REGISTERED',
                'education' => 'SENIOR_HIGH',
                'occupation' => 'Wiraswasta',
                'current_address' => 'Dusun '.($hamlet?->name ?? $target['label']).', Desa '.$village->name,
                'village_id' => $village->id,
                'hamlet_id' => $baseCard->hamlet_id ?? $hamlet?->id,
                'neighborhood_unit_id' => $baseCard->neighborhood_unit_id ?? $unit?->id,
                'verification_status' => 'VERIFIED',
                'verified_at' => now()->subDays(10),
                'verified_by' => $kepalaDesa?->id,
                'source_type' => 'MANUAL',
            ];

            $p = $target['prefix'];

            // 1. Penduduk Sementara (TEMPORARY)
            Resident::withTrashed()->updateOrCreate(
                ['nik' => $p.'1504950101'],
                array_merge($common, [
                    'full_name' => 'Ahmad Fauzi '.$target['label'].' (Sementara)',
                    'gender' => 'MALE',
                    'birth_place' => 'Parepare',
                    'birth_date' => '1995-04-15',
                    'family_relationship' => 'RELATIVE',
                    'resident_status' => 'TEMPORARY',
                    'stay_status' => 'RENT',
                    'residing_since' => now()->subMonths(4)->toDateString(),
                    'life_status' => 'ALIVE',
                    'notes' => 'Penduduk tinggal sementara (kontrak kerja proyek desa).',
                    'deleted_at' => null,
                    'archived_by' => null,
                    'archive_reason' => null,
                    'archive_note' => null,
                ]),
            );

            // 2. Penduduk Pindah (MOVED) + Surat Pindah Keluar disetujui
            $movedResident = Resident::withTrashed()->updateOrCreate(
                ['nik' => $p.'2208910102'],
                array_merge($common, [
                    'full_name' => 'Rina Wulandari '.$target['label'].' (Pindah)',
                    'gender' => 'FEMALE',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => '1991-08-22',
                    'family_relationship' => 'RELATIVE',
                    'resident_status' => 'MOVED',
                    'stay_status' => 'WITH_FAMILY',
                    'life_status' => 'ALIVE',
                    'notes' => 'Pindah domisili keluar desa ke Kota Makassar.',
                    'deleted_at' => null,
                    'archived_by' => null,
                    'archive_reason' => null,
                    'archive_note' => null,
                ]),
            );

            if ($operator && $otherVillage) {
                MovementRegistration::query()->updateOrCreate(
                    ['registration_number' => 'MOV-DEMO-'.strtoupper($target['label']).'-001'],
                    [
                        'movement_type' => 'OUTGOING',
                        'resident_id' => $movedResident->id,
                        'nik' => $movedResident->nik,
                        'family_card_number' => $movedResident->family_card_number,
                        'full_name' => $movedResident->full_name,
                        'gender' => $movedResident->gender,
                        'citizenship' => $movedResident->citizenship,
                        'family_relationship' => $movedResident->family_relationship,
                        'birth_place' => $movedResident->birth_place,
                        'birth_date' => $movedResident->birth_date,
                        'origin_village_id' => $village->id,
                        'origin_address' => $movedResident->current_address,
                        'destination_village_id' => $otherVillage->id,
                        'destination_address' => 'Jl. Pettarani No. 45, Kota Makassar',
                        'movement_date' => now()->subDays(5 - $idx)->toDateString(),
                        'movement_reason' => 'Pindah pekerjaan',
                        'reporter_name' => $movedResident->full_name,
                        'reporter_relationship' => 'SELF',
                        'status' => 'APPROVED',
                        'approval_required' => true,
                        'submitted_by' => $operator->id,
                        'reviewed_by' => $kepalaDesa?->id ?? $operator->id,
                        'reviewed_at' => now()->subDays(4),
                        'approved_by' => $kepalaDesa?->id ?? $operator->id,
                        'approved_at' => now()->subDays(4),
                    ],
                );
            }

            // 3. Penduduk Meninggal (DECEASED)
            Resident::withTrashed()->updateOrCreate(
                ['nik' => $p.'0503600103'],
                array_merge($common, [
                    'full_name' => 'H. Abdul Rahman '.$target['label'].' (Meninggal)',
                    'gender' => 'MALE',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => '1960-03-05',
                    'family_relationship' => 'PARENT',
                    'resident_status' => 'PERMANENT',
                    'stay_status' => 'OWN_HOUSE',
                    'life_status' => 'DECEASED',
                    'notes' => 'Tercatat meninggal dunia.',
                    'deleted_at' => null,
                    'archived_by' => null,
                    'archive_reason' => null,
                    'archive_note' => null,
                ]),
            );

            // 4. Penduduk Diarsipkan dengan alasan & keterangan jelas
            Resident::withTrashed()->updateOrCreate(
                ['nik' => $p.'1011880104'],
                array_merge($common, [
                    'full_name' => 'Budi Santoso '.$target['label'].' (Arsip Data Ganda)',
                    'gender' => 'MALE',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => '1988-11-10',
                    'family_relationship' => 'RELATIVE',
                    'resident_status' => 'PERMANENT',
                    'life_status' => 'ALIVE',
                    'archived_by' => $kepalaDesa?->id,
                    'archive_reason' => 'DUPLICATE',
                    'archive_note' => 'Teridentifikasi data ganda dengan NIK utama pada Kartu Keluarga yang sama.',
                    'deleted_at' => now()->subDays(2),
                ]),
            );

            Resident::withTrashed()->updateOrCreate(
                ['nik' => $p.'1402930105'],
                array_merge($common, [
                    'full_name' => 'Siti Rahmawati '.$target['label'].' (Arsip Pindah)',
                    'gender' => 'FEMALE',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => '1993-02-14',
                    'family_relationship' => 'RELATIVE',
                    'resident_status' => 'MOVED',
                    'life_status' => 'ALIVE',
                    'archived_by' => $kepalaDesa?->id,
                    'archive_reason' => 'MOVED',
                    'archive_note' => 'Sudah pindah domisili ke luar kabupaten sejak Januari 2026 dan tidak lagi berdomisili di desa.',
                    'deleted_at' => now()->subDays(1),
                ]),
            );
        }
    }
}
