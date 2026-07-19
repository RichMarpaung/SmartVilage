<?php

namespace Tests\Feature;

use App\Actions\RecordUserActivity;
use App\Livewire\Dashboard;
use App\Models\OfficialDelegation;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_administration_permissions_enforce_separation_of_duties(): void
    {
        $adminRegency = $this->user('admin_kabupaten');
        $head = $this->user('kepala_desa');
        $secretary = $this->user('sekretaris_desa');
        $administrationHead = $this->user('kaur_tata_usaha');
        $operator = $this->user('operator_desa');

        $this->activate($adminRegency, 'admin_kabupaten');
        $this->assertTrue($adminRegency->hasPermission('administrasi_dashboard.view'));
        $this->assertTrue($adminRegency->hasPermission('laporan_administrasi.view'));
        $this->assertFalse($adminRegency->hasPermission('surat_masuk.create'));

        $this->activate($head, 'kepala_desa');
        $this->assertTrue($head->hasPermission('surat_keluar.approve'));
        $this->assertTrue($head->hasPermission('surat_keluar.sign'));
        $this->assertFalse($head->hasPermission('surat_keluar.update'));

        $this->activate($secretary, 'sekretaris_desa');
        $this->assertTrue($secretary->hasPermission('surat_keluar.review'));
        $this->assertFalse($secretary->hasPermission('surat_keluar.approve'));

        $this->activate($administrationHead, 'kaur_tata_usaha');
        $this->assertTrue($administrationHead->hasPermission('surat_keluar.precheck'));
        $this->assertTrue($administrationHead->hasPermission('surat_keluar.number'));
        $this->assertFalse($administrationHead->hasPermission('surat_keluar.sign'));

        $this->activate($operator, 'operator_desa');
        $this->assertTrue($operator->hasPermission('surat_keluar.create'));
        $this->assertFalse($operator->hasPermission('surat_keluar.review'));
        $this->assertFalse($operator->hasPermission('surat_keluar.approve'));
    }

    public function test_permission_checks_use_the_active_role_instead_of_unioning_all_roles(): void
    {
        $operator = $this->user('operator_desa');
        $headRole = Role::query()->where('code', 'kepala_desa')->firstOrFail();
        $operator->roles()->syncWithoutDetaching([$headRole->id]);

        $this->activate($operator, 'operator_desa');
        $this->assertFalse($operator->hasPermission('surat_keluar.approve'));

        $this->activate($operator, 'kepala_desa');
        $this->assertTrue($operator->hasPermission('surat_keluar.approve'));

        session()->forget('smart_village_role_code');
        $this->assertNull($operator->activeRoleCode());
        $this->assertFalse($operator->hasPermission('surat_keluar.approve'));
    }

    public function test_administration_scope_follows_the_active_role_and_region_hierarchy(): void
    {
        $scope = app(AdministrationScope::class);
        $localVillage = Village::query()->where('code', '73.12.02.2005')->firstOrFail();
        $otherDistrictVillage = Village::query()
            ->whereHas('district', fn ($query) => $query->where('regency_id', $localVillage->district->regency_id))
            ->where('district_id', '!=', $localVillage->district_id)
            ->firstOrFail();
        $outsideRegencyVillage = Village::query()
            ->whereHas('district', fn ($query) => $query->where('regency_id', '!=', $localVillage->district->regency_id))
            ->firstOrFail();

        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $this->assertTrue($scope->allowsVillage($operator, $localVillage->id));
        $this->assertFalse($scope->allowsVillage($operator, $otherDistrictVillage->id));

        $districtAdmin = $this->user('admin_kecamatan');
        $this->activate($districtAdmin, 'admin_kecamatan');
        $this->assertTrue($scope->allowsVillage($districtAdmin, $localVillage->id));
        $this->assertFalse($scope->allowsVillage($districtAdmin, $otherDistrictVillage->id));

        $regencyAdmin = $this->user('admin_kabupaten');
        $this->activate($regencyAdmin, 'admin_kabupaten');
        $this->assertTrue($scope->allowsVillage($regencyAdmin, $otherDistrictVillage->id));
        $this->assertFalse($scope->allowsVillage($regencyAdmin, $outsideRegencyVillage->id));

        $superAdmin = $this->user('super_admin');
        $this->activate($superAdmin, 'super_admin');
        $this->assertTrue($scope->allowsVillage($superAdmin, $outsideRegencyVillage->id));
    }

    public function test_official_delegation_and_polymorphic_audit_keep_village_and_role_context(): void
    {
        $head = $this->user('kepala_desa');
        $secretary = $this->user('sekretaris_desa');
        $this->activate($head, 'kepala_desa');

        $delegation = OfficialDelegation::query()->create([
            'village_id' => $head->scope_id,
            'delegator_id' => $head->id,
            'delegate_id' => $secretary->id,
            'delegated_role_code' => 'kepala_desa',
            'permissions' => ['surat_keluar.approve'],
            'reason' => 'Kepala Desa menjalankan tugas kedinasan.',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'created_by' => $head->id,
        ]);

        $log = app(RecordUserActivity::class)->handle(
            $head,
            'OFFICIAL_DELEGATION_CREATED',
            'Delegasi pejabat dibuat.',
            $delegation,
        );

        $this->assertTrue(OfficialDelegation::query()->active()->whereKey($delegation->id)->exists());
        $this->assertTrue($log->subject->is($delegation));
        $this->assertSame($head->scope_id, $log->village_id);
        $this->assertSame('kepala_desa', $log->active_role_code);
    }

    public function test_super_admin_can_open_every_administration_workspace_with_the_shared_sidebar_design(): void
    {
        $superAdmin = $this->user('super_admin');
        $this->actingAs($superAdmin);
        session([
            'smart_village_role' => 'super-admin',
            'smart_village_role_code' => 'super_admin',
            'smart_village_user_id' => $superAdmin->id,
            'smart_village_user_name' => $superAdmin->name,
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Administrasi Desa')
            ->assertSee('village-sidebar-smart-bg.webp', escape: false)
            ->call('showPage', 'administration_incoming')
            ->assertSet('activePage', 'administration_incoming')
            ->assertSee('Surat Masuk')
            ->call('showPage', 'administration_outgoing')
            ->assertSet('activePage', 'administration_outgoing')
            ->assertSee('Surat Keluar');
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function activate(User $user, string $roleCode): void
    {
        $this->actingAs($user);
        session(['smart_village_role_code' => $roleCode]);
    }
}
