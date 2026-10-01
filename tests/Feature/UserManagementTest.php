<?php

namespace Tests\Feature;

use App\Actions\AuthenticatePortalUser;
use App\Livewire\Dashboard;
use App\Livewire\UserManagement;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(TestCitizenSeeder::class);
    }

    public function test_only_super_admin_can_open_user_management(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $operator = User::where('username', 'operator_desa')->firstOrFail();

        $this->actingAs($superAdmin);
        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->assertSee('Pengguna')
            ->assertSee('Tambah Pengguna');

        $this->actingAs($operator);
        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->assertForbidden();
    }

    public function test_super_admin_dashboard_contains_all_implemented_user_management_sections(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin);
        session(['smart_village_role' => 'super-admin', 'smart_village_role_code' => 'super_admin', 'smart_village_user_name' => $superAdmin->name]);

        Livewire::test(Dashboard::class)
            ->assertSee('Manajemen Pengguna')
            ->assertSee('Role & Hak Akses')
            ->assertSee('Audit Login')
            ->assertSee('Ringkasan dihitung langsung dari data sistem saat ini.')
            ->assertDontSee('Angka ringkasan masih menggunakan data contoh.')
            ->call('showPage', 'user_roles')
            ->assertSee('Role & Hak Akses')
            ->call('showPage', 'dashboard')
            ->call('showPage', 'user_accounts')
            ->assertSee('Tambah Pengguna');
    }

    public function test_super_admin_can_create_a_scoped_village_account_linked_to_a_resident(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $resident = $this->createResident('7306010303900003', 'Calon Operator');
        $this->actingAs($superAdmin);

        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->call('openCreate')
            ->set('userForm.resident_id', $resident->id)
            ->set('userForm.name', 'Calon Operator')
            ->set('userForm.email', 'calon.operator@smart-village.test')
            ->set('userForm.phone', '081299999999')
            ->set('userForm.username', 'calon_operator')
            ->set('userForm.password', 'password-baru')
            ->set('userForm.role_code', 'operator_desa')
            ->set('userForm.scope_id', $resident->village_id)
            ->call('save')
            ->assertHasNoErrors();

        $user = User::with('roles')->where('username', 'calon_operator')->firstOrFail();
        $this->assertNotEmpty($user->uid);
        $this->assertSame($resident->id, $user->resident_id);
        $this->assertSame('village', $user->scope_type);
        $this->assertSame($resident->village_id, $user->scope_id);
        $this->assertTrue($user->roles->contains('code', 'operator_desa'));
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'USER_CREATED', 'subject_user_id' => $user->id]);
    }

    public function test_super_admin_creates_an_agency_account_with_institution_and_regency_scope(): void
    {
        $this->actingAs(User::query()->where('username', 'super_admin')->firstOrFail());
        $institution = Institution::query()->where('code', 'dinas_pupr')->firstOrFail();
        $regency = Regency::query()->where('code', '73.12')->firstOrFail();

        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->call('openCreate')
            ->set('userForm.name', 'Petugas PUPR Kabupaten')
            ->set('userForm.email', 'petugas.pupr@example.test')
            ->set('userForm.username', 'petugas_pupr_kabupaten')
            ->set('userForm.password', 'password-baru')
            ->set('userForm.role_code', 'petugas_dinas')
            ->set('userForm.scope_id', $regency->id)
            ->call('save')
            ->assertHasErrors(['userForm.institution_id']);

        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->call('openCreate')
            ->set('userForm.name', 'Petugas PUPR Kabupaten')
            ->set('userForm.email', 'petugas.pupr@example.test')
            ->set('userForm.username', 'petugas_pupr_kabupaten')
            ->set('userForm.password', 'password-baru')
            ->set('userForm.role_code', 'petugas_dinas')
            ->set('userForm.scope_id', $regency->id)
            ->call('selectInstitution', $institution->id)
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('username', 'petugas_pupr_kabupaten')->firstOrFail();
        $this->assertSame('regency', $user->scope_type);
        $this->assertSame($regency->id, $user->scope_id);
        $this->assertSame($institution->id, $user->institution_id);
        $this->assertSame('regency', app(AuthenticatePortalUser::class)->resolvePortal($user->load('roles'))[1]);
    }

    public function test_one_resident_cannot_be_linked_to_multiple_accounts(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $linkedResident = Resident::where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($superAdmin);

        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->call('openCreate')
            ->set('userForm.resident_id', $linkedResident->id)
            ->set('userForm.name', 'Akun Duplikat')
            ->set('userForm.email', 'duplicate@smart-village.test')
            ->set('userForm.username', 'duplicate')
            ->set('userForm.password', 'password-baru')
            ->set('userForm.role_code', 'masyarakat')
            ->call('save')
            ->assertHasErrors(['userForm.resident_id']);
    }

    public function test_super_admin_can_open_edit_form_for_an_account_linked_to_a_resident(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $citizen = User::with('resident')->where('username', 'masyarakat')->firstOrFail();
        $this->actingAs($superAdmin);

        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->call('openEdit', $citizen->uid)
            ->assertSet('formOpen', true)
            ->assertSet('editingUid', $citizen->uid)
            ->assertSet('userForm.resident_id', $citizen->resident_id)
            ->assertSet('residentSearch', $citizen->resident->full_name.' · '.$citizen->resident->nik)
            ->assertSee('Edit pengguna');
    }

    public function test_scope_selector_uses_regency_and_district_hierarchy(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $resident = Resident::with('village.district')->where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($superAdmin);

        Livewire::test(UserManagement::class, ['section' => 'user_accounts'])
            ->call('openCreate')
            ->set('userForm.role_code', 'operator_desa')
            ->call('selectResident', $resident->id)
            ->assertSet('scopeRegencyId', (string) $resident->village->district->regency_id)
            ->assertSet('scopeDistrictId', (string) $resident->village->district_id)
            ->assertSet('userForm.scope_id', (string) $resident->village_id)
            ->assertSee('Kabupaten')
            ->assertSee('Kecamatan')
            ->assertSee('Desa');
    }

    public function test_super_admin_can_update_role_permissions_and_the_change_is_audited(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $role = Role::where('code', 'operator_desa')->firstOrFail();
        $permission = Permission::where('code', 'population.view')->firstOrFail();
        $this->actingAs($superAdmin);

        Livewire::test(UserManagement::class, ['section' => 'user_roles'])
            ->call('openRoleAccess', $role->uid)
            ->set('selectedPermissions', [(string) $permission->id])
            ->call('saveRoleAccess')
            ->assertHasNoErrors();

        $this->assertEquals([$permission->id], $role->permissions()->pluck('permissions.id')->all());
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'ROLE_PERMISSIONS_UPDATED']);
    }

    public function test_stunting_roles_have_public_identifiers_and_their_access_editor_opens(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin);
        $roles = Role::query()->whereIn('code', [
            'tpps_desa',
            'petugas_gizi',
            'pendamping_keluarga',
            'kader_posyandu',
            'bidan',
            'auditor_stunting',
        ])->get();

        $this->assertCount(6, $roles);

        foreach ($roles as $role) {
            $this->assertNotNull($role->uid, $role->code.' tidak memiliki UID.');
            Livewire::test(UserManagement::class, ['section' => 'user_roles'])
                ->call('openRoleAccess', $role->uid)
                ->assertSet('roleAccessUid', $role->uid)
                ->assertSee($role->name);
        }
    }

    public function test_village_regulation_permission_from_user_management_includes_required_menu_access(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $serviceOperator = User::where('username', 'operator_pelayanan')->firstOrFail();
        $role = Role::where('code', 'operator_pelayanan')->firstOrFail();
        $managePermission = Permission::where('code', 'peraturan_desa.manage')->firstOrFail();
        $this->actingAs($superAdmin);

        Livewire::test(UserManagement::class, ['section' => 'user_roles'])
            ->call('openRoleAccess', $role->uid)
            ->set('selectedPermissions', [(string) $managePermission->id])
            ->call('saveRoleAccess')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing([
            'administrasi_desa.view',
            'peraturan_desa.manage',
            'peraturan_desa.view',
        ], $role->permissions()->pluck('code')->all());

        $this->actingAs($serviceOperator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_pelayanan',
            'smart_village_user_name' => $serviceOperator->name,
        ]);
        Livewire::test(Dashboard::class)
            ->assertSee('Administrasi Desa')
            ->assertSee('Buku Peraturan di Desa')
            ->call('showPage', 'administration_regulations')
            ->assertSee('Buku Peraturan di Desa');
    }

    public function test_permission_catalog_describes_current_population_and_archive_features(): void
    {
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $role = Role::where('code', 'kaur_tata_usaha')->firstOrFail();
        $this->actingAs($superAdmin);

        Livewire::test(UserManagement::class, ['section' => 'user_permissions'])
            ->set('search', 'population')
            ->assertSee('Data penduduk, kartu keluarga, data dasar keluarga, kesehatan')
            ->assertDontSee('masyarakat.manage');

        Livewire::test(UserManagement::class, ['section' => 'user_permissions'])
            ->set('search', 'arsip_digital')
            ->assertSee('Arsip Digital &amp; Dokumen', false)
            ->assertDontSee('masyarakat.manage');

        Livewire::test(UserManagement::class, ['section' => 'user_roles'])
            ->assertSee('Petugas utama surat, disposisi, arsip digital, konfirmasi OCR')
            ->call('openRoleAccess', $role->uid)
            ->assertSee('Putuskan Retensi')
            ->assertSee('Versi dokumen, OCR, unduhan');
    }

    public function test_successful_and_failed_login_attempts_are_audited_without_passwords(): void
    {
        try {
            app(AuthenticatePortalUser::class)->handle('operator_desa', 'password-salah');
        } catch (ValidationException) {
        }
        app(AuthenticatePortalUser::class)->handle('operator_desa', 'password');

        $this->assertDatabaseHas('login_audits', ['identifier' => 'operator_desa', 'status' => 'FAILED', 'failure_reason' => 'INVALID_CREDENTIALS', 'portal' => 'unified']);
        $this->assertDatabaseHas('login_audits', ['identifier' => 'operator_desa', 'status' => 'SUCCESS', 'failure_reason' => null, 'portal' => 'village']);
        $this->assertDatabaseMissing('login_audits', ['identifier' => 'password-salah']);
    }

    public function test_unified_login_picks_highest_priority_portal_for_multi_role_account(): void
    {
        $user = User::query()->where('username', 'masyarakat')->firstOrFail();
        $operatorRole = Role::query()->where('code', 'operator_desa')->firstOrFail();
        $user->roles()->syncWithoutDetaching([$operatorRole->id]);

        [$authUser, $roleCode, $portal] = app(AuthenticatePortalUser::class)->handle('masyarakat', 'password');

        $this->assertSame('village', $portal);
        $this->assertSame('operator_desa', $roleCode);
        $this->assertTrue($authUser->is($user));
    }

    public function test_unified_login_rejects_account_without_any_portal_role(): void
    {
        $user = User::query()->where('username', 'masyarakat')->firstOrFail();
        $user->roles()->detach();

        try {
            app(AuthenticatePortalUser::class)->handle('masyarakat', 'password');
            $this->fail('ValidationException was expected.');
        } catch (ValidationException) {
        }

        $this->assertDatabaseHas('login_audits', ['identifier' => 'masyarakat', 'status' => 'FAILED', 'failure_reason' => 'NO_PORTAL_ROLE', 'portal' => 'unified']);
    }

    private function createResident(string $nik, string $name): Resident
    {
        $base = Resident::query()->firstOrFail();

        return Resident::query()->create([
            'nik' => $nik,
            'family_card_number' => substr($nik, 0, 15).'0',
            'full_name' => $name,
            'gender' => 'MALE',
            'birth_place' => 'Gowa',
            'birth_date' => '1990-03-03',
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'OTHER',
            'occupation' => 'Pegawai',
            'education' => 'SENIOR_HIGH',
            'current_address' => 'Alamat pengujian',
            'village_id' => $base->village_id,
            'hamlet_id' => $base->hamlet_id,
            'neighborhood_unit_id' => $base->neighborhood_unit_id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);
    }
}
