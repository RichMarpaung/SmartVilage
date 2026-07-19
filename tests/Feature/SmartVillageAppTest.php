<?php

namespace Tests\Feature;

use App\Livewire\BirthRegistrations;
use App\Livewire\Dashboard;
use App\Livewire\LoginForm;
use App\Livewire\RolePicker;
use App\Models\FamilyCard;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);
        $user = User::where('email', 'admin.kabupaten@smart-village.test')->firstOrFail();

        session([
            'smart_village_role' => 'regency',
            'smart_village_role_code' => 'admin_kabupaten',
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        Livewire::test(Dashboard::class)
            ->assertViewHas('accountRoleLabel', 'Admin Kabupaten')
            ->assertSet('scopeLabel', fn ($value) => is_string($value) && str_starts_with($value, 'Kabupaten '));
    }

    public function test_role_picker_redirects_to_selected_role_login(): void
    {
        Livewire::test(RolePicker::class)
            ->call('selectRole', 'village')
            ->assertRedirect(route('login', ['role' => 'village']));
    }

    public function test_public_village_summary_aggregates_all_registered_villages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $registeredRws = NeighborhoodUnit::query()
            ->join('hamlets', 'hamlets.id', '=', 'neighborhood_units.hamlet_id')
            ->select('hamlets.village_id', 'neighborhood_units.rw')
            ->distinct();
        $expectedRws = DB::query()->fromSub($registeredRws, 'registered_rws')->count();

        Livewire::test(RolePicker::class)
            ->assertViewHas('villageSummary', function (array $summary) use ($expectedRws): bool {
                $values = collect($summary['items'])->pluck('value', 'label');

                return $values['Kepala Keluarga'] === FamilyCard::query()->where('status', 'ACTIVE')->count()
                    && $values['Warga Terdaftar'] === Resident::query()->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count()
                    && $values['RT'] === NeighborhoodUnit::query()->count()
                    && $values['RW'] === $expectedRws;
            });
    }

    public function test_login_authenticates_seeded_user_and_redirects_to_dashboard(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        Livewire::test(LoginForm::class, ['role' => 'regency'])
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertSame('regency', session('smart_village_role'));
        $this->assertSame('admin_kabupaten', session('smart_village_role_code'));
        $this->assertSame('Admin Kabupaten Soppeng', session('smart_village_user_name'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_authenticates_masyarakat_user(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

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
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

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
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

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
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $this->post(route('login.submit', ['role' => 'citizen']), [
            'login' => 'masyarakat',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('citizen', session('smart_village_role'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_redirects_back_with_errors_for_wrong_user(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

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
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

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

    public function test_village_operator_dashboard_profile_and_active_modules_are_wired(): void
    {
        $this->seed(DatabaseSeeder::class);
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $expectedResidents = Resident::query()->where('village_id', $operator->scope_id)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        Livewire::test(Dashboard::class)
            ->assertViewHas('accountRoleLabel', 'Operator Desa')
            ->assertSet('activePage', 'dashboard')
            ->assertSee('Dashboard Operasional Desa')
            ->assertSee('Penduduk Aktif')
            ->assertSee('Kartu Keluarga')
            ->assertSee('Perlu Diproses')
            ->assertViewHas('villageData', fn (array $data) => collect($data['stats'])->firstWhere('label', 'Penduduk Aktif')['value'] === $expectedResidents)
            ->assertSee('Profil Desa')
            ->assertDontSee('Segera')
            ->assertSee('Administrasi Desa')
            ->assertSee('Surat Masuk & Disposisi')
            ->assertDontSee('Surat Menyurat')
            ->assertDontSee('Master')
            ->call('showPage', 'village_profile')
            ->assertSet('activePage', 'village_profile')
            ->assertSee('Hierarki Wilayah')
            ->assertSee('Struktur Dusun dan RT/RW')
            ->assertSee('Perangkat yang Memiliki Akses')
            ->call('showPage', 'population_residents')
            ->assertSet('activePage', 'population_residents')
            ->assertSee('Data Penduduk');

        Livewire::test(Dashboard::class)
            ->call('showPage', 'master')
            ->assertNotFound();
    }

    public function test_government_affairs_dashboard_only_exposes_verification_workflow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $this->actingAs($reviewer);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'kasi_pemerintahan',
            'smart_village_user_id' => $reviewer->id,
            'smart_village_user_name' => $reviewer->name,
        ]);

        Livewire::test(Dashboard::class)
            ->assertViewHas('accountRoleLabel', 'Kasi Pemerintahan')
            ->assertSee('Ruang Kerja Kasi Pemerintahan')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Antrean verifikasi')
            ->assertSee('Verifikasi Data Penduduk')
            ->assertSee('Verifikasi Kelahiran')
            ->assertSee('Verifikasi Kematian')
            ->assertSee('Verifikasi Pindah')
            ->assertDontSee('Tambah, verifikasi, dan perbarui data penduduk')
            ->assertDontSee('Master')
            ->assertDontSee('Administrasi')
            ->assertDontSee('Surat Menyurat')
            ->call('showPage', 'population_births')
            ->assertSet('activePage', 'population_births')
            ->assertDontSee('Buat Pengajuan')
            ->call('showPage', 'village_profile')
            ->assertSee('Hierarki Wilayah');

        Livewire::test(BirthRegistrations::class)
            ->call('openCreate')
            ->assertForbidden();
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
