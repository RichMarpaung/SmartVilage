<?php

namespace Database\Seeders;

use App\Models\Hamlet;
use App\Models\Position;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageOrganization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VillageGovernmentDemoSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::query()->where('code', '76.06.01.2003')->first();
        if (! $village) {
            return;
        }

        $actor = User::query()->where('username', 'operator_tobadak')->first()
            ?? User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->first()
            ?? User::query()->first();

        if (! $actor) {
            return;
        }

        $positions = Position::query()->where('is_active', true)->get()->keyBy('code');
        $roles = Role::query()->get()->keyBy('code');
        $hamlet = Hamlet::query()->where('village_id', $village->id)->orderBy('id')->first();
        $residents = Resident::query()->where('village_id', $village->id)->where('life_status', 'ALIVE')->orderBy('id')->get();
        $passwordHash = Hash::make('password');

        // 1. Akun Perangkat Lengkap (untuk Struktur Organisasi Hirarki) + Register Aparat & SK
        $officialSpecs = [
            ['code' => 'kepala_desa', 'username' => 'kades_tobadak', 'name' => 'H. Muh. Yusuf, S.Sos', 'niap' => '7606012003-001', 'sk' => 'SK-BUP/KDS-TBD/01/2023', 'sk_date' => '2023-02-01', 'edu' => 'S1'],
            ['code' => 'sekretaris_desa', 'username' => 'sekdes_tobadak', 'name' => 'Andi Nurhalisa, S.AP', 'niap' => '7606012003-002', 'sk' => 'SK-KDS/TBD/01/2023', 'sk_date' => '2023-03-01', 'edu' => 'S1'],
            ['code' => 'kaur_tata_usaha', 'username' => 'kaurtu_tobadak', 'name' => 'Rahmawati, A.Md', 'niap' => '7606012003-003', 'sk' => 'SK-KDS/TBD/02/2023', 'sk_date' => '2023-03-01', 'edu' => 'D3'],
            ['code' => 'kaur_keuangan', 'username' => 'kaurkeu_tobadak', 'name' => 'Syarifuddin, S.E', 'niap' => '7606012003-004', 'sk' => 'SK-KDS/TBD/03/2023', 'sk_date' => '2023-03-01', 'edu' => 'S1'],
            ['code' => 'kaur_perencanaan', 'username' => 'kaurper_tobadak', 'name' => 'Fadliansyah, S.T', 'niap' => '7606012003-005', 'sk' => 'SK-KDS/TBD/04/2024', 'sk_date' => '2024-01-15', 'edu' => 'S1'],
            ['code' => 'kasi_pemerintahan', 'username' => 'kasipem_tobadak', 'name' => 'Muhammad Akbar, S.IP', 'niap' => '7606012003-006', 'sk' => 'SK-KDS/TBD/05/2023', 'sk_date' => '2023-03-01', 'edu' => 'S1'],
            ['code' => 'kasi_kesejahteraan', 'username' => 'kasikesra_tobadak', 'name' => 'Nurlina, S.Pd', 'niap' => '7606012003-007', 'sk' => 'SK-KDS/TBD/06/2023', 'sk_date' => '2023-03-01', 'edu' => 'S1'],
            ['code' => 'kasi_pelayanan', 'username' => 'kasipel_tobadak', 'name' => 'Hasniati, A.Md', 'niap' => '7606012003-008', 'sk' => 'SK-KDS/TBD/07/2024', 'sk_date' => '2024-01-15', 'edu' => 'D3'],
            ['code' => 'kepala_dusun', 'username' => 'kadus_induk_tobadak', 'name' => 'Darwis Rahman', 'niap' => '7606012003-009', 'sk' => 'SK-KDS/TBD/08/2024', 'sk_date' => '2024-02-01', 'edu' => 'SMA'],
            ['code' => 'operator_desa', 'username' => 'operator_tobadak', 'name' => 'Operator Desa Tobadak', 'niap' => '7606012003-010', 'sk' => 'SK-KDS/TBD/09/2024', 'sk_date' => '2024-02-01', 'edu' => 'S1'],
        ];

        foreach ($officialSpecs as $idx => $spec) {
            $position = $positions->get($spec['code']);
            if (! $position) {
                continue;
            }

            $resident = $residents->get($idx);
            $role = $roles->get($spec['code']);

            $user = User::query()->where('username', $spec['username'])->first();
            if (! $user && $role) {
                $user = User::query()->create([
                    'name' => $spec['name'],
                    'username' => $spec['username'],
                    'email' => str_replace('_', '.', $spec['username']).'@mamujutengah.test',
                    'password' => $passwordHash,
                    'resident_id' => $resident?->id,
                    'scope_type' => 'village',
                    'scope_id' => $village->id,
                    'is_active' => true,
                ]);
                $user->roles()->sync([$role->id]);
            } elseif ($user && $resident && ! $user->resident_id) {
                $user->update(['resident_id' => $resident->id]);
            }

            VillageOfficialAssignment::query()->updateOrCreate(
                ['village_id' => $village->id, 'appointment_decision_number' => $spec['sk']],
                [
                    'uid' => VillageOfficialAssignment::query()->where('village_id', $village->id)->where('appointment_decision_number', $spec['sk'])->value('uid') ?? (string) Str::ulid(),
                    'position_id' => $position->id,
                    'hamlet_id' => $spec['code'] === 'kepala_dusun' ? $hamlet?->id : null,
                    'resident_id' => $resident?->id,
                    'source_type' => $resident ? 'RESIDENT' : 'MANUAL',
                    'official_name' => $resident?->full_name ?? $spec['name'],
                    'position_name' => $position->name,
                    'niap' => $spec['niap'],
                    'gender' => $resident?->gender ?? ($idx % 2 === 0 ? 'MALE' : 'FEMALE'),
                    'religion' => 'ISLAM',
                    'last_education' => $spec['edu'],
                    'appointment_type' => 'DEFINITIVE',
                    'appointment_decision_date' => $spec['sk_date'],
                    'started_at' => $spec['sk_date'],
                    'status' => 'ACTIVE',
                    'external_reason' => $resident ? null : 'Perangkat desa terdaftar sebelum sinkronisasi NIK',
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ],
            );
        }

        // 2. Pengurus & Anggota BPD
        $bpdSpecs = [
            ['code' => 'ketua_bpd', 'name' => 'H. Abdul Karim, S.Ag', 'sk' => 'SK-BUP/BPD-TBD/01/2023', 'edu' => 'S1'],
            ['code' => 'wakil_ketua_bpd', 'name' => 'Baharuddin, S.Pd', 'sk' => 'SK-BUP/BPD-TBD/02/2023', 'edu' => 'S1'],
            ['code' => 'sekretaris_bpd', 'name' => 'Hj. Rosmawati', 'sk' => 'SK-BUP/BPD-TBD/03/2023', 'edu' => 'SMA'],
            ['code' => 'anggota_bpd', 'name' => 'Amirullah', 'sk' => 'SK-BUP/BPD-TBD/04/2023', 'edu' => 'SMA'],
        ];

        foreach ($bpdSpecs as $offset => $spec) {
            $position = $positions->get($spec['code']);
            if (! $position) {
                continue;
            }
            $resident = $residents->get(10 + $offset);

            VillageOfficialAssignment::query()->updateOrCreate(
                ['village_id' => $village->id, 'appointment_decision_number' => $spec['sk']],
                [
                    'uid' => VillageOfficialAssignment::query()->where('village_id', $village->id)->where('appointment_decision_number', $spec['sk'])->value('uid') ?? (string) Str::ulid(),
                    'position_id' => $position->id,
                    'resident_id' => $resident?->id,
                    'source_type' => $resident ? 'RESIDENT' : 'MANUAL',
                    'official_name' => $resident?->full_name ?? $spec['name'],
                    'position_name' => $position->name,
                    'gender' => $resident?->gender ?? ($offset === 2 ? 'FEMALE' : 'MALE'),
                    'religion' => 'ISLAM',
                    'last_education' => $spec['edu'],
                    'appointment_type' => 'DEFINITIVE',
                    'appointment_decision_date' => '2023-01-10',
                    'started_at' => '2023-01-10',
                    'status' => 'ACTIVE',
                    'external_reason' => $resident ? null : 'Anggota BPD periode 2023–2029',
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ],
            );
        }

        // 3. Riwayat Jabatan (Aparat yang masa jabatannya telah berakhir)
        $historySpecs = [
            ['code' => 'sekretaris_desa', 'name' => 'H. Ismail Hasan', 'sk' => 'SK-KDS/TBD/HIST-01/2018', 'start' => '2018-02-01', 'dismiss' => 'SK-KDS/TBD/PMB-01/2023', 'end' => '2023-02-28'],
            ['code' => 'kaur_keuangan', 'name' => 'Ruslan Efendi', 'sk' => 'SK-KDS/TBD/HIST-02/2019', 'start' => '2019-01-15', 'dismiss' => 'SK-KDS/TBD/PMB-02/2023', 'end' => '2023-02-28'],
        ];

        foreach ($historySpecs as $spec) {
            $position = $positions->get($spec['code']);
            if (! $position) {
                continue;
            }

            VillageOfficialAssignment::query()->updateOrCreate(
                ['village_id' => $village->id, 'appointment_decision_number' => $spec['sk']],
                [
                    'uid' => VillageOfficialAssignment::query()->where('village_id', $village->id)->where('appointment_decision_number', $spec['sk'])->value('uid') ?? (string) Str::ulid(),
                    'position_id' => $position->id,
                    'source_type' => 'MANUAL',
                    'official_name' => $spec['name'],
                    'position_name' => $position->name,
                    'appointment_type' => 'DEFINITIVE',
                    'appointment_decision_date' => $spec['start'],
                    'started_at' => $spec['start'],
                    'dismissal_decision_number' => $spec['dismiss'],
                    'dismissal_decision_date' => $spec['end'],
                    'ended_at' => $spec['end'],
                    'status' => 'ENDED',
                    'external_reason' => 'Purna tugas / selesai masa jabatan',
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ],
            );
        }

        // 4. Lembaga & Unit Desa beserta Anggotanya
        $defaultMemberPositionId = $positions->get('operator_desa')?->id ?? $positions->first()?->id;
        $orgSpecs = [
            ['type' => 'LPM', 'name' => 'LPM Desa Tobadak', 'legal' => 'Perdes Tobadak No. 02 Tahun 2023', 'date' => '2023-03-10'],
            ['type' => 'PKK', 'name' => 'TP PKK Desa Tobadak', 'legal' => 'SK Kades Tobadak No. 11 Tahun 2023', 'date' => '2023-03-15'],
            ['type' => 'YOUTH', 'name' => 'Karang Taruna Bina Karya Tobadak', 'legal' => 'SK Kades Tobadak No. 14 Tahun 2023', 'date' => '2023-04-01'],
            ['type' => 'LINMAS', 'name' => 'Satlinmas Desa Tobadak', 'legal' => 'SK Kades Tobadak No. 18 Tahun 2023', 'date' => '2023-05-02'],
            ['type' => 'POSYANDU', 'name' => 'Kader Posyandu Melati Tobadak', 'legal' => 'SK Kades Tobadak No. 20 Tahun 2023', 'date' => '2023-05-10'],
        ];

        foreach ($orgSpecs as $orgIdx => $orgSpec) {
            $org = VillageOrganization::query()->updateOrCreate(
                ['village_id' => $village->id, 'type' => $orgSpec['type'], 'name' => $orgSpec['name']],
                [
                    'uid' => VillageOrganization::query()->where('village_id', $village->id)->where('type', $orgSpec['type'])->where('name', $orgSpec['name'])->value('uid') ?? (string) Str::ulid(),
                    'legal_basis_number' => $orgSpec['legal'],
                    'established_at' => $orgSpec['date'],
                    'is_active' => true,
                    'notes' => 'Lembaga resmi aktif di Desa Tobadak.',
                ],
            );

            if ($defaultMemberPositionId && ! $org->assignments()->where('status', 'ACTIVE')->exists()) {
                foreach (['Ketua', 'Sekretaris', 'Bendahara'] as $mIdx => $roleLabel) {
                    $resident = $residents->get(($orgIdx * 3 + $mIdx) % max(1, $residents->count()));
                    $skNum = 'SK-'.$orgSpec['type'].'-TBD/'.($mIdx + 1).'/2024';

                    VillageOfficialAssignment::query()->updateOrCreate(
                        ['village_id' => $village->id, 'appointment_decision_number' => $skNum],
                        [
                            'uid' => (string) Str::ulid(),
                            'village_organization_id' => $org->id,
                            'position_id' => $defaultMemberPositionId,
                            'resident_id' => $resident?->id,
                            'source_type' => $resident ? 'RESIDENT' : 'MANUAL',
                            'official_name' => $resident?->full_name ?? ($roleLabel.' '.$orgSpec['name']),
                            'position_name' => $roleLabel,
                            'appointment_type' => 'DEFINITIVE',
                            'appointment_decision_date' => $orgSpec['date'],
                            'started_at' => $orgSpec['date'],
                            'status' => 'ACTIVE',
                            'external_reason' => $resident ? null : 'Pengurus lembaga desa',
                            'created_by' => $actor->id,
                            'updated_by' => $actor->id,
                        ],
                    );
                }
            }
        }

        $this->call(BpdDemoSeeder::class);
    }
}
