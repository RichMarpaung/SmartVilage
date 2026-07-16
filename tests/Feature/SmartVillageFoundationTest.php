<?php

namespace Tests\Feature;

use App\Models\Masyarakat;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SmartVillageFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_region_seed_creates_hierarchical_area_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $village = Village::with('district.regency.province', 'hamlets.neighborhoodUnits')
            ->where('code', '73.06.01.2018')
            ->firstOrFail();

        $this->assertSame('Katangka', $village->name);
        $this->assertSame('Bontonompo', $village->district->name);
        $this->assertSame('GOWA', $village->district->regency->name);
        $this->assertSame('SULAWESI SELATAN', $village->district->regency->province->name);
        $this->assertSame(34, DB::table('provinces')->count());
        $this->assertSame(514, DB::table('regencies')->count());
        $this->assertSame(7230, DB::table('districts')->count());
        $this->assertSame(83441, DB::table('villages')->count());
        $this->assertSame(2, DB::table('hamlets')->count());
        $this->assertSame(0, DB::table('hamlets')->whereIn('name', ['Dusun 1', 'Dusun 2'])->count());
        $this->assertSame(4, DB::table('neighborhood_units')->count());
        $this->assertTrue($village->hamlets->isNotEmpty());
        $this->assertTrue($village->hamlets->first()->neighborhoodUnits->isNotEmpty());
    }

    public function test_role_permission_seed_creates_expected_access_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = Role::with('permissions')->where('code', 'super_admin')->firstOrFail();
        $masyarakat = Role::with('permissions')->where('code', 'masyarakat')->firstOrFail();

        $this->assertCount(56, $superAdmin->permissions);
        $this->assertTrue($masyarakat->permissions->contains('code', 'pelayanan_publik.create'));
        $this->assertFalse($masyarakat->permissions->contains('code', 'master_data.manage'));
    }

    public function test_user_seed_assigns_roles_scope_and_masyarakat_link(): void
    {
        $this->seed(DatabaseSeeder::class);

        $adminKabupaten = User::with('roles')
            ->where('email', 'admin.kabupaten@smart-village.test')
            ->firstOrFail();
        $warga = User::with('roles', 'masyarakat')
            ->where('email', 'masyarakat@smart-village.test')
            ->firstOrFail();

        $this->assertSame(11, User::count());
        $this->assertSame('regency', $adminKabupaten->scope_type);
        $this->assertNotNull($adminKabupaten->scope_id);
        $this->assertTrue($adminKabupaten->roles->contains('code', 'admin_kabupaten'));

        $this->assertInstanceOf(Masyarakat::class, $warga->masyarakat);
        $this->assertTrue($warga->roles->contains('code', 'masyarakat'));
        $this->assertTrue($warga->hasPermission('pelayanan_publik.create'));
    }
}
