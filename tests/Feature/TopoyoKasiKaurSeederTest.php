<?php

namespace Tests\Feature;

use App\Actions\AuthenticatePortalUser;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TopoyoKasiKaurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopoyoKasiKaurSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_topoyo_kasi_and_kaur_seeder_provisions_all_accounts_and_assignments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(TopoyoKasiKaurSeeder::class);

        $expectedAccounts = [
            'kaurtu_topoyo' => ['role' => 'kaur_tata_usaha', 'position' => 'kaur_tata_usaha'],
            'kaurkeu_topoyo' => ['role' => 'kaur_keuangan', 'position' => 'kaur_keuangan'],
            'kaurren_topoyo' => ['role' => 'kaur_perencanaan', 'position' => 'kaur_perencanaan'],
            'kasipem_topoyo' => ['role' => 'kasi_pemerintahan', 'position' => 'kasi_pemerintahan'],
            'kasikesra_topoyo' => ['role' => 'kasi_kesejahteraan', 'position' => 'kasi_kesejahteraan'],
            'kasipel_topoyo' => ['role' => 'kasi_pelayanan', 'position' => 'kasi_pelayanan'],
        ];

        $topoyo = Village::query()->where('name', 'like', '%Topoyo%')->firstOrFail();
        $auth = app(AuthenticatePortalUser::class);

        foreach ($expectedAccounts as $username => $meta) {
            $user = User::query()->where('username', $username)->with(['roles', 'resident'])->first();
            $this->assertNotNull($user, "Akun {$username} harus ditemukan.");
            $this->assertTrue($user->is_active);
            $this->assertSame('village', $user->scope_type);
            $this->assertSame((int) $topoyo->id, (int) $user->scope_id);
            $this->assertTrue($user->hasRole($meta['role']), "User {$username} harus memiliki role {$meta['role']}.");

            // Cek otentikasi portal desa
            [$authUser, $roleCode, $portal] = $auth->handle($username, 'password');
            $this->assertSame($user->id, $authUser->id);
            $this->assertSame($meta['role'], $roleCode);
            $this->assertSame('village', $portal);

            // Cek assignment jabatan di desa
            $position = Position::query()->where('code', $meta['position'])->firstOrFail();
            $assignment = VillageOfficialAssignment::query()
                ->where('village_id', $topoyo->id)
                ->where('position_id', $position->id)
                ->first();

            $this->assertNotNull($assignment, "Penempatan jabatan {$meta['position']} harus ada.");
            $this->assertSame('ACTIVE', $assignment->status);
        }
    }
}
