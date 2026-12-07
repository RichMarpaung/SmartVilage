<?php

namespace Database\Seeders;

use App\Models\OfficialAccessGrant;
use App\Models\Position;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TopoyoKasiKaurSeeder extends Seeder
{
    /**
     * Jalankan seeder akun Kasi dan Kaur di Desa Topoyo.
     */
    public function run(): void
    {
        // Pastikan role dan master position telah ter-seed
        if (! Role::query()->where('code', 'kasi_pemerintahan')->exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        if (! Position::query()->where('code', 'kaur_tata_usaha')->exists()) {
            $this->call(MasterDataSeeder::class);
        }

        // Temukan Desa Topoyo (Kecamatan Topoyo, Kabupaten Mamuju Tengah)
        $village = Village::query()->where('code', '76.06.04.2002')->first()
            ?? Village::query()->where('name', 'like', '%Topoyo%')->firstOrFail();

        $passwordHash = Hash::make('password');
        $verifiedAt = now();

        /**
         * Definisi akun Kasi (Kepala Seksi) dan Kaur (Kepala Urusan) Desa Topoyo
         */
        $officials = [
            // KAUR (Kepala Urusan)
            [
                'role' => 'kaur_tata_usaha',
                'position_code' => 'kaur_tata_usaha',
                'position_name' => 'Kaur Tata Usaha dan Umum',
                'username' => 'kaurtu_topoyo',
                'email' => 'kaurtu.topoyo@mamujutengah.test',
                'phone' => '082195000005',
                'fallback_name' => 'Kaur Tata Usaha Topoyo',
                'resident_nik' => '7606040607810211', // Sudirman Kadir
                'niap' => '198107062015011001',
                'rank_grade' => 'Penata Muda (III/a)',
                'last_education' => 'SENIOR_HIGH',
            ],
            [
                'role' => 'kaur_keuangan',
                'position_code' => 'kaur_keuangan',
                'position_name' => 'Kaur Keuangan',
                'username' => 'kaurkeu_topoyo',
                'email' => 'kaurkeu.topoyo@mamujutengah.test',
                'phone' => '082195000006',
                'fallback_name' => 'Kaur Keuangan Topoyo',
                'resident_nik' => '7606045210840212', // Wahyuni Toding
                'niap' => '198410122016022001',
                'rank_grade' => 'Pengatur (II/c)',
                'last_education' => 'DIPLOMA',
            ],
            [
                'role' => 'kaur_perencanaan',
                'position_code' => 'kaur_perencanaan',
                'position_name' => 'Kaur Perencanaan',
                'username' => 'kaurren_topoyo',
                'email' => 'kaurren.topoyo@mamujutengah.test',
                'phone' => '082195000007',
                'fallback_name' => 'Kaur Perencanaan Topoyo',
                'resident_nik' => '7606040908780221', // Lukman Taufik
                'niap' => '197808092015011002',
                'rank_grade' => 'Penata Muda (III/a)',
                'last_education' => 'BACHELOR',
            ],

            // KASI (Kepala Seksi)
            [
                'role' => 'kasi_pemerintahan',
                'position_code' => 'kasi_pemerintahan',
                'position_name' => 'Kasi Pemerintahan',
                'username' => 'kasipem_topoyo',
                'email' => 'kasipem.topoyo@mamujutengah.test',
                'phone' => '082195000008',
                'fallback_name' => 'Kasi Pemerintahan Topoyo',
                'resident_nik' => '7606041209910231', // Wahyu Natsir
                'niap' => '199109122017011001',
                'rank_grade' => 'Pengatur Muda (II/a)',
                'last_education' => 'SENIOR_HIGH',
            ],
            [
                'role' => 'kasi_kesejahteraan',
                'position_code' => 'kasi_kesejahteraan',
                'position_name' => 'Kasi Kesejahteraan',
                'username' => 'kasikesra_topoyo',
                'email' => 'kasikesra.topoyo@mamujutengah.test',
                'phone' => '082195000009',
                'fallback_name' => 'Kasi Kesejahteraan Topoyo',
                'resident_nik' => '7606045711820222', // Aisyah Wijaya
                'niap' => '198211172016022002',
                'rank_grade' => 'Pengatur (II/c)',
                'last_education' => 'DIPLOMA',
            ],
            [
                'role' => 'kasi_pelayanan',
                'position_code' => 'kasi_pelayanan',
                'position_name' => 'Kasi Pelayanan',
                'username' => 'kasipel_topoyo',
                'email' => 'kasipel.topoyo@mamujutengah.test',
                'phone' => '082195000010',
                'fallback_name' => 'Kasi Pelayanan Topoyo',
                'resident_nik' => '7606041510830241', // Agus Syarif
                'niap' => '198310152015011003',
                'rank_grade' => 'Penata Muda (III/a)',
                'last_education' => 'BACHELOR',
            ],
        ];

        DB::transaction(function () use ($village, $officials, $passwordHash, $verifiedAt) {
            foreach ($officials as $meta) {
                $role = Role::query()->where('code', $meta['role'])->firstOrFail();
                $position = Position::query()->where('code', $meta['position_code'])->first();

                // Cari penduduk di Desa Topoyo berdasarkan NIK yang telah disiapkan
                $resident = Resident::query()
                    ->where('village_id', $village->id)
                    ->where('nik', $meta['resident_nik'])
                    ->first();

                // Jika NIK belum ada, coba cari penduduk dewasa terverifikasi lainnya di Desa Topoyo
                if (! $resident) {
                    $resident = Resident::query()
                        ->where('village_id', $village->id)
                        ->where('verification_status', 'VERIFIED')
                        ->where('life_status', 'ALIVE')
                        ->whereDoesntHave('user')
                        ->first();
                }

                $accountName = $resident ? $resident->full_name : $meta['fallback_name'];

                // 1. Buat atau perbarui User akun
                $user = User::query()->updateOrCreate(
                    ['username' => $meta['username']],
                    [
                        'name' => $accountName,
                        'email' => $meta['email'],
                        'phone' => $meta['phone'],
                        'password' => $passwordHash,
                        'scope_type' => 'village',
                        'scope_id' => $village->id,
                        'resident_id' => $resident?->id,
                        'is_active' => true,
                        'email_verified_at' => $verifiedAt,
                        'phone_verified_at' => $verifiedAt,
                    ],
                );

                if (! $user->uid) {
                    $user->forceFill(['uid' => (string) Str::ulid()])->saveQuietly();
                }

                // Tetapkan Role ke User
                $user->roles()->sync([$role->id]);

                // 2. Buat atau perbarui data jabatan aparatur di buku aparatur desa (VillageOfficialAssignment)
                if ($position) {
                    $assignment = VillageOfficialAssignment::query()->updateOrCreate(
                        [
                            'village_id' => $village->id,
                            'position_id' => $position->id,
                        ],
                        [
                            'uid' => (string) Str::ulid(),
                            'resident_id' => $resident?->id,
                            'official_name' => $accountName,
                            'position_name' => $position->name,
                            'niap' => $meta['niap'],
                            'nip' => null,
                            'gender' => $resident?->gender ?? 'MALE',
                            'birth_place' => $resident?->birth_place ?? 'Topoyo',
                            'birth_date' => $resident?->birth_date ?? '1985-01-01',
                            'religion' => $resident?->religion ?? 'ISLAM',
                            'rank_grade' => $meta['rank_grade'],
                            'last_education' => $meta['last_education'],
                            'appointment_type' => 'DEFINITIVE',
                            'appointment_decision_number' => '141/04/SK-TPY/2021',
                            'appointment_decision_date' => '2021-01-15',
                            'started_at' => '2021-01-15',
                            'status' => 'ACTIVE',
                            'created_by' => $user->id,
                            'updated_by' => $user->id,
                        ],
                    );

                    // Hubungkan hak akses jabatan (OfficialAccessGrant)
                    OfficialAccessGrant::query()->updateOrCreate(
                        [
                            'village_official_assignment_id' => $assignment->id,
                            'user_id' => $user->id,
                            'role_id' => $role->id,
                        ],
                        [
                            'scope_type' => 'village',
                            'scope_id' => $village->id,
                            'role_attached_by_grant' => true,
                            'granted_at' => $verifiedAt,
                            'granted_by' => $user->id,
                            'revoked_at' => null,
                            'revoked_by' => null,
                        ],
                    );
                }
            }
        });

        $this->command?->info('Seeder akun Kasi & Kaur Desa Topoyo berhasil dijalankan.');
    }
}
