<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class MamujuTengahVillageAccountSeeder extends Seeder
{
    /**
     * Definisi akun operasional dan eksekutif yang dibuat untuk tiap desa.
     *
     * @return array<int, array{role: string, prefix: string, label: string}>
     */
    public static function villageAccountRoles(): array
    {
        return [
            ['role' => 'operator_desa', 'prefix' => 'operator', 'label' => 'Operator Desa'],
            ['role' => 'kepala_desa', 'prefix' => 'kades', 'label' => 'Kepala Desa'],
            ['role' => 'sekretaris_desa', 'prefix' => 'sekdes', 'label' => 'Sekretaris Desa'],
            ['role' => 'kasi_pemerintahan', 'prefix' => 'kasipem', 'label' => 'Kasi Pemerintahan'],
            ['role' => 'kasi_kesejahteraan', 'prefix' => 'kasikesra', 'label' => 'Kasi Kesejahteraan'],
            ['role' => 'kasi_pelayanan', 'prefix' => 'kasipel', 'label' => 'Kasi Pelayanan'],
            ['role' => 'kaur_tata_usaha', 'prefix' => 'kaurtu', 'label' => 'Kaur Tata Usaha'],
            ['role' => 'kaur_keuangan', 'prefix' => 'kaurkeu', 'label' => 'Kaur Keuangan'],
            ['role' => 'kaur_perencanaan', 'prefix' => 'kaurren', 'label' => 'Kaur Perencanaan'],
        ];
    }

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('MamujuTengahVillageAccountSeeder tidak boleh dijalankan di lingkungan production.');
        }

        if (! Role::query()->where('code', 'kaur_keuangan')->exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        $this->call(MamujuTengahVillageSeeder::class);

        DB::transaction(function (): void {
            $roleCodes = [
                'admin_kecamatan',
                ...collect(self::villageAccountRoles())->pluck('role')->all(),
            ];

            $roles = Role::query()
                ->whereIn('code', $roleCodes)
                ->get()
                ->keyBy('code');

            foreach ($roleCodes as $code) {
                if (! $roles->has($code)) {
                    throw new RuntimeException("Role {$code} belum tersedia.");
                }
            }

            $districtsByCode = District::query()
                ->where('code', 'like', '76.06.%')
                ->get()
                ->keyBy('code');

            $villagesByCode = Village::query()
                ->where('code', 'like', '76.06.%')
                ->get()
                ->keyBy('code');

            $existingByUsername = User::query()
                ->where('email', 'like', '%@mamujutengah.test')
                ->get()
                ->keyBy('username');

            $passwordHash = Hash::make('password');
            $verifiedAt = now();
            $phoneSequence = 1;

            $preservedPhones = [
                'operator_topoyo' => '082195000003',
                'sekdes_topoyo' => '082195000002',
            ];

            foreach (MamujuTengahVillageSeeder::districts() as $districtData) {
                $district = $districtsByCode->get($districtData['code']);
                if (! $district) {
                    continue;
                }

                $districtSlug = Str::slug($districtData['name'], '_');
                $districtUsername = 'admin_kec_'.$districtSlug;
                $districtEmail = 'admin.kec.'.$districtSlug.'@mamujutengah.test';

                $existingDistrictUser = $existingByUsername->get($districtUsername);
                $districtUser = User::query()->updateOrCreate(
                    ['username' => $districtUsername],
                    [
                        'uid' => $existingDistrictUser?->uid ?? (string) Str::ulid(),
                        'name' => 'Admin Kecamatan '.$districtData['name'],
                        'email' => $districtEmail,
                        'phone' => $existingDistrictUser?->phone ?? ('082395'.str_pad((string) $phoneSequence++, 6, '0', STR_PAD_LEFT)),
                        'password' => $passwordHash,
                        'scope_type' => 'district',
                        'scope_id' => $district->id,
                        'resident_id' => null,
                        'is_active' => true,
                        'email_verified_at' => $verifiedAt,
                        'phone_verified_at' => $verifiedAt,
                    ],
                );
                $districtUser->roles()->sync([$roles->get('admin_kecamatan')->id]);
                $existingByUsername->put($districtUsername, $districtUser);

                foreach ($districtData['villages'] as $villageCode => $villageName) {
                    $village = $villagesByCode->get($villageCode);
                    if (! $village) {
                        continue;
                    }

                    $villageSlug = Str::slug($villageName, '_');

                    foreach (self::villageAccountRoles() as $roleMeta) {
                        $prefix = $roleMeta['prefix'];
                        $username = $prefix.'_'.$villageSlug;
                        $email = $prefix.'.'.$villageSlug.'@mamujutengah.test';
                        $existing = $existingByUsername->get($username);

                        $phone = $preservedPhones[$username]
                            ?? $existing?->phone
                            ?? ('082395'.str_pad((string) $phoneSequence++, 6, '0', STR_PAD_LEFT));

                        $user = User::query()->updateOrCreate(
                            ['username' => $username],
                            [
                                'uid' => $existing?->uid ?? (string) Str::ulid(),
                                'name' => $roleMeta['label'].' '.$villageName,
                                'email' => $email,
                                'phone' => $phone,
                                'password' => $passwordHash,
                                'scope_type' => 'village',
                                'scope_id' => $village->id,
                                'resident_id' => null,
                                'is_active' => true,
                                'email_verified_at' => $verifiedAt,
                                'phone_verified_at' => $verifiedAt,
                            ],
                        );
                        $user->roles()->sync([$roles->get($roleMeta['role'])->id]);
                        $existingByUsername->put($username, $user);
                    }
                }
            }
        });
    }
}
