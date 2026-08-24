<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('UserSeeder demo tidak boleh dijalankan di lingkungan production.');
        }

        $this->call(ResidentSeeder::class);

        $regency = Regency::where('code', '73.12')->firstOrFail();
        $district = District::where('code', '73.12.02')->firstOrFail();
        $village = Village::where('code', '73.12.02.2005')->firstOrFail();
        $resident = Resident::where('nik', '7312020101900001')->firstOrFail();

        $users = [
            ['role' => 'super_admin', 'name' => 'Super Admin', 'email' => 'super_admin@smart-village.test', 'scope_type' => null, 'scope_id' => null, 'resident_id' => null],
            ['role' => 'admin_kabupaten', 'name' => 'Admin Kabupaten Soppeng', 'email' => 'admin.kabupaten@smart-village.test', 'scope_type' => 'regency', 'scope_id' => $regency->id, 'resident_id' => null],
            ['role' => 'admin_kecamatan', 'name' => 'Admin Kecamatan Liliraja', 'email' => 'admin.kecamatan@smart-village.test', 'scope_type' => 'district', 'scope_id' => $district->id, 'resident_id' => null],
            ['role' => 'kepala_desa', 'name' => 'Kepala Desa Jampu', 'email' => 'kepala.desa@smart-village.test', 'scope_type' => 'village', 'scope_id' => $village->id, 'resident_id' => null],
            ['role' => 'sekretaris_desa', 'name' => 'Sekretaris Desa Jampu', 'email' => 'sekdes@smart-village.test', 'scope_type' => 'village', 'scope_id' => $village->id, 'resident_id' => null],
            ['role' => 'kaur_tata_usaha', 'name' => 'Kaur Tata Usaha Desa Jampu', 'email' => 'kaur.tata.usaha@smart-village.test', 'scope_type' => 'village', 'scope_id' => $village->id, 'resident_id' => null],
            ['role' => 'operator_desa', 'name' => 'Operator Desa Jampu', 'email' => 'operator.desa@smart-village.test', 'scope_type' => 'village', 'scope_id' => $village->id, 'resident_id' => null],
            ['role' => 'kasi_pemerintahan', 'name' => 'Kasi Pemerintahan Desa Jampu', 'email' => 'kasi.pemerintahan@smart-village.test', 'scope_type' => 'village', 'scope_id' => $village->id, 'resident_id' => null],
            ['role' => 'petugas_loket', 'name' => 'Petugas Loket Desa Jampu', 'email' => 'petugas.loket@smart-village.test', 'scope_type' => 'village', 'scope_id' => $village->id, 'resident_id' => null],
            ['role' => 'operator_pelayanan', 'name' => 'Operator Pelayanan Desa Jampu', 'email' => 'operator.pelayanan@smart-village.test', 'scope_type' => 'village', 'scope_id' => $village->id, 'resident_id' => null],
            ['role' => 'masyarakat', 'name' => 'Warga Desa Jampu', 'email' => 'masyarakat@smart-village.test', 'scope_type' => null, 'scope_id' => null, 'resident_id' => $resident->id],
        ];

        foreach ($users as $index => $data) {
            $role = Role::where('code', $data['role'])->firstOrFail();

            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'resident_id' => $data['resident_id'],
                    'name' => $data['name'],
                    'phone' => '0812345678'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'username' => $data['role'],
                    'password' => Hash::make('password'),
                    'scope_type' => $data['scope_type'],
                    'scope_id' => $data['scope_id'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'phone_verified_at' => now(),
                ],
            );

            if (! $user->uid) {
                $user->forceFill(['uid' => (string) Str::ulid()])->saveQuietly();
            }

            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
