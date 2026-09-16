<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Support\PermissionCatalog;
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
            ->where('code', '73.12.02.2005')
            ->firstOrFail();

        $this->assertSame('Jampu', $village->name);
        $this->assertSame('Liliraja', $village->district->name);
        $this->assertSame('SOPPENG', $village->district->regency->name);
        $this->assertSame('SULAWESI SELATAN', $village->district->regency->province->name);
        $this->assertSame(34, DB::table('provinces')->count());
        $this->assertSame(514, DB::table('regencies')->count());
        $this->assertSame(7230, DB::table('districts')->count());
        $this->assertSame(83441, DB::table('villages')->count());
        $this->assertSame(3, DB::table('hamlets')->count());
        $this->assertSame(0, DB::table('hamlets')->whereIn('name', ['Dusun 1', 'Dusun 2'])->count());
        $this->assertSame(16, DB::table('neighborhood_units')->count());
        $this->assertEqualsCanonicalizing(['Dusun Jampu', 'Dusun Lenrang', 'Dusun Lonrong'], DB::table('hamlets')->pluck('name')->all());
        $this->assertTrue($village->hamlets->isNotEmpty());
        $this->assertTrue($village->hamlets->first()->neighborhoodUnits->isNotEmpty());
    }

    public function test_role_permission_seed_creates_expected_access_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = Role::with('permissions')->where('code', 'super_admin')->firstOrFail();
        $masyarakat = Role::with('permissions')->where('code', 'masyarakat')->firstOrFail();

        $technicalStuntingPermissions = [
            'stunting.view',
            'stunting.individual',
            'stunting.register',
            'stunting.assign',
            'stunting.audit',
            'stunting.export',
            'stunting.finalize',
        ];
        $expectedSuperAdminPermissions = PermissionCatalog::definitions()->keys()
            ->reject(fn (string $code) => str_starts_with($code, 'stunting.'))
            ->merge($technicalStuntingPermissions)
            ->sort()
            ->values()
            ->all();

        $this->assertEquals(
            $expectedSuperAdminPermissions,
            $superAdmin->permissions->pluck('code')->sort()->values()->all(),
        );
        $this->assertFalse($superAdmin->permissions->contains('code', 'stunting.validate'));
        $this->assertTrue($masyarakat->permissions->contains('code', 'pelayanan_publik.create'));
        $this->assertFalse($masyarakat->permissions->contains('code', 'master_data.manage'));
        $this->assertDatabaseMissing('permissions', ['code' => 'masyarakat.manage']);
        $this->assertDatabaseMissing('permissions', ['code' => 'administrasi_desa.approve']);
        $this->assertDatabaseHas('permissions', ['code' => 'population.update', 'name' => 'Kependudukan · Ubah']);
    }

    public function test_user_seed_assigns_soppeng_scope_and_creates_masyarakat_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $adminKabupaten = User::with('roles')
            ->where('email', 'admin.kabupaten@smart-village.test')
            ->firstOrFail();
        $citizen = User::with(['roles', 'resident'])->where('username', 'masyarakat')->firstOrFail();

        $this->assertSame(11, User::count());
        $this->assertSame('regency', $adminKabupaten->scope_type);
        $this->assertNotNull($adminKabupaten->scope_id);
        $this->assertSame('SOPPENG', DB::table('regencies')->where('id', $adminKabupaten->scope_id)->value('name'));
        $this->assertTrue($adminKabupaten->roles->contains('code', 'admin_kabupaten'));
        $this->assertTrue($citizen->roles->contains('code', 'masyarakat'));
        $this->assertSame('7312020101900001', $citizen->resident?->nik);
    }
}
