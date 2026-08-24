<?php

namespace Database\Seeders;

use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Backward-compatible citizen fixture for tests that seed it explicitly.
 * DatabaseSeeder now creates the same account through UserSeeder.
 */
class TestCitizenSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('TestCitizenSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $resident = Resident::where('nik', '7312020101900001')->firstOrFail();
        $role = Role::where('code', 'masyarakat')->firstOrFail();

        $user = User::updateOrCreate(
            ['email' => 'masyarakat@smart-village.test'],
            [
                'uid' => User::where('email', 'masyarakat@smart-village.test')->value('uid') ?? (string) Str::ulid(),
                'resident_id' => $resident->id,
                'name' => 'Warga Desa Jampu',
                'phone' => '081234567899',
                'username' => 'masyarakat',
                'password' => Hash::make('password'),
                'scope_type' => null,
                'scope_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ],
        );

        $user->roles()->sync([$role->id]);
    }
}
