<?php

namespace Database\Seeders;

use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BpdDemoSeeder extends Seeder
{
    public function run(): void
    {
        $bpdPositions = Position::query()
            ->where('is_active', true)
            ->where('organization_group', 'BPD')
            ->orderBy('sort_order')
            ->get()
            ->keyBy('code');

        if ($bpdPositions->isEmpty()) {
            return;
        }

        // Seed BPD untuk semua desa yang sudah memiliki akun perangkat desa (termasuk Topoyo, Tobadak, dll.)
        $villageIds = User::query()
            ->where('scope_type', 'village')
            ->whereNotNull('scope_id')
            ->distinct()
            ->pluck('scope_id');

        if ($villageIds->isEmpty()) {
            $villageIds = Village::query()->limit(5)->pluck('id');
        }

        $bpdSpecs = [
            ['code' => 'ketua_bpd', 'fallback_name' => 'H. Abdul Karim, S.Ag', 'edu' => 'S1'],
            ['code' => 'wakil_ketua_bpd', 'fallback_name' => 'Baharuddin, S.Pd', 'edu' => 'S1'],
            ['code' => 'sekretaris_bpd', 'fallback_name' => 'Hj. Rosmawati', 'edu' => 'SMA'],
            ['code' => 'ketua_bidang_pemerintahan_bpd', 'fallback_name' => 'Drs. Muhammad Saleh', 'edu' => 'S1'],
            ['code' => 'anggota_bidang_pemerintahan_bpd', 'fallback_name' => 'Amirullah', 'edu' => 'SMA'],
            ['code' => 'ketua_bidang_pembangunan_bpd', 'fallback_name' => 'Ir. Syamsuddin', 'edu' => 'S1'],
            ['code' => 'anggota_bidang_pembangunan_bpd', 'fallback_name' => 'Nurhayati, S.E', 'edu' => 'S1'],
        ];

        foreach ($villageIds as $villageId) {
            $village = Village::query()->find($villageId);
            if (! $village) {
                continue;
            }

            $actor = User::query()
                ->where('scope_type', 'village')
                ->where('scope_id', $village->id)
                ->first() ?? User::query()->first();

            if (! $actor) {
                continue;
            }

            // Cek posisi BPD mana yang sudah ada agar penambahan bidang tetap idempotent
            $existingPositionIds = VillageOfficialAssignment::query()
                ->where('village_id', $village->id)
                ->whereIn('position_id', $bpdPositions->pluck('id'))
                ->pluck('position_id')
                ->all();

            $assignedResidentIds = VillageOfficialAssignment::query()
                ->where('village_id', $village->id)
                ->whereNotNull('resident_id')
                ->pluck('resident_id')
                ->all();

            $residents = Resident::query()
                ->where('village_id', $village->id)
                ->where('life_status', 'ALIVE')
                ->when($assignedResidentIds !== [], fn ($q) => $q->whereNotIn('id', $assignedResidentIds))
                ->orderBy('id')
                ->limit(count($bpdSpecs))
                ->get();

            $villageTag = Str::upper(Str::of($village->name)->replaceMatches('/[^A-Za-z0-9]+/', '')->limit(4, '')->toString() ?: 'DSA');

            foreach ($bpdSpecs as $idx => $spec) {
                $position = $bpdPositions->get($spec['code']);
                if (! $position || in_array($position->id, $existingPositionIds, true)) {
                    continue;
                }

                $resident = $residents->get($idx);
                $skNumber = sprintf('SK-BUP/BPD-%s/%02d/2023', $villageTag, $idx + 1);

                VillageOfficialAssignment::query()->updateOrCreate(
                    ['village_id' => $village->id, 'appointment_decision_number' => $skNumber],
                    [
                        'uid' => (string) Str::ulid(),
                        'position_id' => $position->id,
                        'resident_id' => $resident?->id,
                        'source_type' => $resident ? 'RESIDENT' : 'MANUAL',
                        'official_name' => $resident?->full_name ?? ($spec['fallback_name'].' ('.$village->name.')'),
                        'position_name' => $position->name,
                        'gender' => $resident?->gender ?? ($idx % 2 === 0 ? 'MALE' : 'FEMALE'),
                        'religion' => 'ISLAM',
                        'last_education' => $spec['edu'],
                        'appointment_type' => 'DEFINITIVE',
                        'appointment_decision_date' => '2023-01-10',
                        'started_at' => '2023-01-10',
                        'status' => 'ACTIVE',
                        'external_reason' => $resident ? null : 'Pengurus & anggota BPD periode 2023–2029',
                        'created_by' => $actor->id,
                        'updated_by' => $actor->id,
                    ],
                );
            }
        }
    }
}
