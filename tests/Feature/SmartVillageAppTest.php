<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\LoginForm;
use App\Livewire\RolePicker;
use App\Models\Position;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SmartVillageAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_picker_page_renders_available_roles(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Super Admin')
            ->assertSee('Masyarakat')
            ->assertSee('Desa')
            ->assertSee('Kabupaten');
    }

    public function test_authenticated_session_is_redirected_from_root_to_dashboard(): void
    {
        $this->withSession(['smart_village_role' => 'village'])
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_session_is_redirected_from_login_page_to_dashboard(): void
    {
        $this->withSession(['smart_village_role' => 'village'])
            ->get('/login/village')
            ->assertRedirect(route('dashboard'));
    }

    public function test_dashboard_header_shows_logged_in_region_scope(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = \App\Models\User::where('email', 'admin.kabupaten@smart-village.test')->firstOrFail();

        session([
            'smart_village_role' => 'regency',
            'smart_village_role_code' => 'admin_kabupaten',
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        Livewire::test(Dashboard::class)
            ->assertSet('scopeLabel', fn ($value) => is_string($value) && str_starts_with($value, 'Kabupaten '));
    }

    public function test_role_picker_redirects_to_selected_role_login(): void
    {
        Livewire::test(RolePicker::class)
            ->call('selectRole', 'village')
            ->assertRedirect(route('login', ['role' => 'village']));
    }

    public function test_login_authenticates_seeded_user_and_redirects_to_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        Livewire::test(LoginForm::class, ['role' => 'regency'])
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertSame('regency', session('smart_village_role'));
        $this->assertSame('admin_kabupaten', session('smart_village_role_code'));
        $this->assertSame('Admin Kabupaten', session('smart_village_user_name'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_authenticates_masyarakat_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('login.submit', ['role' => 'citizen']), [
            'login' => 'masyarakat@smart-village.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('citizen', session('smart_village_role'));
        $this->assertSame('masyarakat', session('smart_village_role_code'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_authenticates_super_admin_on_super_admin_portal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('login.submit', ['role' => 'super-admin']), [
            'login' => 'super_admin@smart-village.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('super-admin', session('smart_village_role'));
        $this->assertSame('super_admin', session('smart_village_role_code'));
        $this->assertAuthenticated();
    }

    public function test_super_admin_cannot_login_from_kabupaten_portal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->from(route('login', ['role' => 'regency']))
            ->post(route('login.submit', ['role' => 'regency']), [
                'login' => 'super_admin@smart-village.test',
                'password' => 'password',
            ])
            ->assertRedirect(route('login', ['role' => 'regency']))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_standard_post_login_accepts_masyarakat_username(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('login.submit', ['role' => 'citizen']), [
            'login' => 'masyarakat',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('citizen', session('smart_village_role'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_redirects_back_with_errors_for_wrong_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->from(route('login', ['role' => 'citizen']))
            ->post(route('login.submit', ['role' => 'citizen']), [
                'login' => 'salah@smart-village.test',
                'password' => 'password',
            ])
            ->assertRedirect(route('login', ['role' => 'citizen']))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_rejects_wrong_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        Livewire::test(LoginForm::class, ['role' => 'regency'])
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'salah')
            ->call('login')
            ->assertHasErrors(['login'])
            ->assertDispatched('login-failed');

        $this->assertGuest();
    }

    public function test_login_requires_identity_and_password(): void
    {
        Livewire::test(LoginForm::class, ['role' => 'citizen'])
            ->assertSee('disabled', false)
            ->set('login', '')
            ->set('password', '')
            ->call('login')
            ->assertHasErrors(['login', 'password'])
            ->assertDispatched('login-failed');

        $this->assertGuest();
    }

    public function test_login_rejects_user_without_selected_portal_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        Livewire::test(LoginForm::class, ['role' => 'regency'])
            ->set('login', 'masyarakat@smart-village.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors(['login']);

        $this->assertGuest();
    }

    public function test_dashboard_requires_selected_role_session(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('role-picker'));
    }

    public function test_dashboard_renders_role_specific_content(): void
    {
        $this->withSession([
            'smart_village_role' => 'citizen',
            'smart_village_user_name' => 'Warga Desa',
            'smart_village_user_email' => 'warga@smart-village.test',
        ])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Portal Layanan Warga')
            ->assertSee('Ajukan Surat');
    }

    public function test_dashboard_master_submenus_render_seeded_master_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        session([
            'smart_village_role' => 'regency',
            'smart_village_role_code' => 'admin_kabupaten',
            'smart_village_user_name' => 'Admin Kabupaten',
            'smart_village_user_email' => 'admin.kabupaten@smart-village.test',
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Master')
            ->assertSee('Data Provinsi')
            ->assertSee('Data Kabupaten')
            ->assertSee('Data Kecamatan')
            ->assertSee('Data Desa')
            ->assertSee('Data Dusun')
            ->assertSee('Data RT/RW')
            ->assertSee('Jabatan')
            ->assertSee('Instansi')
            ->assertDontSee('Kategori')
            ->assertSee('Referensi Sistem')
            ->call('showPage', 'master')
            ->assertSet('activePage', 'master_provinces')
            ->assertSee('Data Provinsi')
            ->assertSee('34')
            ->call('showPage', 'master_villages')
            ->assertSee('Data Desa')
            ->assertSee('83.441')
            ->call('showPage', 'master_references')
            ->assertSee('Referensi Sistem');
    }

    public function test_dashboard_keeps_active_master_page_from_url_on_refresh(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->withSession([
            'smart_village_role' => 'regency',
            'smart_village_role_code' => 'admin_kabupaten',
            'smart_village_user_name' => 'Admin Kabupaten',
            'smart_village_user_email' => 'admin.kabupaten@smart-village.test',
        ])
            ->get('/dashboard?page=master_regencies')
            ->assertOk()
            ->assertSee('Data Kabupaten')
            ->assertSee('Tambah Data')
            ->assertDontSee('Kelola seluruh konfigurasi Smart Village');
    }

    public function test_dashboard_master_crud_for_position_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        session([
            'smart_village_role' => 'super-admin',
            'smart_village_role_code' => 'super_admin',
            'smart_village_user_name' => 'Super Admin',
            'smart_village_user_email' => 'super_admin@smart-village.test',
        ]);

        Livewire::test(Dashboard::class)
            ->call('showPage', 'master_positions')
            ->assertSee('Tambah Data')
            ->assertDontSee('Kode')
            ->call('openCreateMaster')
            ->set('masterForm.name', 'Jabatan Test')
            ->set('masterForm.description', 'Data untuk pengujian CRUD')
            ->set('masterForm.is_active', true)
            ->call('saveMaster')
            ->assertSee('Data berhasil ditambahkan.');

        $position = Position::query()->where('name', 'Jabatan Test')->firstOrFail();

        $this->assertNotEmpty($position->uid);
        $this->assertNotEmpty($position->code);

        Livewire::test(Dashboard::class)
            ->call('showPage', 'master_positions')
            ->call('openEditMaster', $position->uid)
            ->set('masterForm.name', 'Jabatan Test Revisi')
            ->call('saveMaster')
            ->assertSee('Data berhasil diperbarui.')
            ->call('deleteMaster', $position->uid)
            ->assertSee('Data berhasil dihapus.');

        $this->assertDatabaseMissing('positions', ['id' => $position->id]);
    }

    public function test_logout_clears_authenticated_session(): void
    {
        $this->seed(DatabaseSeeder::class);

        Livewire::test(LoginForm::class, ['role' => 'village'])
            ->set('login', 'operator.desa@smart-village.test')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->withSession([
            'smart_village_role' => 'village',
            'smart_village_user_name' => 'Staf Desa',
            'smart_village_user_email' => 'desa@smart-village.test',
        ])
            ->get('/logout')
            ->assertRedirect(route('role-picker'));

        $this->assertFalse(session()->has('smart_village_role'));
        $this->assertGuest();
    }
}
