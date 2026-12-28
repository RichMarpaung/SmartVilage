<?php

namespace Tests\Feature;

use App\Livewire\BirthRegistrations;
use App\Livewire\Dashboard;
use App\Livewire\PortalLogin;
use App\Models\FamilyCard;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\LoginCaptcha;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SmartVillageAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_unified_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Masuk - Mata KUAAT</title>', false)
            ->assertSee('>Masuk</h2>', false)
            ->assertSee('MATA')
            ->assertSee('Mamuju Tengah')
            ->assertSee('olaboratif')
            ->assertSee('logo_mateng.png')
            ->assertSee('logo-2.jpeg')
            ->assertSee('Password')
            ->assertSee('Sekilas Desa')
            ->assertSee('Tersinkron')
            ->assertSee('wire:submit="authenticate"', false)
            ->assertDontSee('wire:model.live="login"', false)
            ->assertDontSee('wire:model.live="password"', false);
    }

    public function test_authenticated_session_is_redirected_from_root_to_dashboard(): void
    {
        $this->withSession(['smart_village_role' => 'village'])
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_remembered_user_without_session_is_rehydrated_and_redirected_to_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();

        $this->actingAs($operator)
            ->get('/')
            ->assertRedirect(route('dashboard'));

        $this->assertSame('village', session('smart_village_role'));
        $this->assertSame('operator_desa', session('smart_village_role_code'));
        $this->assertSame($operator->id, session('smart_village_user_id'));
    }

    public function test_authenticated_user_without_portal_role_still_sees_login_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('username', 'masyarakat')->firstOrFail();
        $user->roles()->detach();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('>Masuk</h2>', false);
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

    public function test_public_village_summary_aggregates_all_registered_villages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $registeredRws = NeighborhoodUnit::query()
            ->join('hamlets', 'hamlets.id', '=', 'neighborhood_units.hamlet_id')
            ->select('hamlets.village_id', 'neighborhood_units.rw')
            ->distinct();
        $expectedRws = DB::query()->fromSub($registeredRws, 'registered_rws')->count();

        Livewire::test(PortalLogin::class)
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

        Livewire::test(PortalLogin::class)
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'password')
            ->set('captcha', (string) session(LoginCaptcha::SESSION_KEY))
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));

        $this->assertSame('regency', session('smart_village_role'));
        $this->assertSame('admin_kabupaten', session('smart_village_role_code'));
        $this->assertSame('Admin Kabupaten Soppeng', session('smart_village_user_name'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_authenticates_masyarakat_user(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $this->withSession([LoginCaptcha::SESSION_KEY => 'ABC23'])
            ->post(route('login.submit'), [
                'login' => 'masyarakat@smart-village.test',
                'password' => 'password',
                'captcha' => 'ABC23',
            ])->assertRedirect(route('dashboard'));

        $this->assertSame('citizen', session('smart_village_role'));
        $this->assertSame('masyarakat', session('smart_village_role_code'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_detects_super_admin_portal_automatically(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $this->withSession([LoginCaptcha::SESSION_KEY => 'ABC23'])
            ->post(route('login.submit'), [
                'login' => 'super_admin@smart-village.test',
                'password' => 'password',
                'captcha' => 'ABC23',
            ])->assertRedirect(route('dashboard'));

        $this->assertSame('super-admin', session('smart_village_role'));
        $this->assertSame('super_admin', session('smart_village_role_code'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_accepts_masyarakat_username(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $this->withSession([LoginCaptcha::SESSION_KEY => 'ABC23'])
            ->post(route('login.submit'), [
                'login' => 'masyarakat',
                'password' => 'password',
                'captcha' => 'ABC23',
            ])->assertRedirect(route('dashboard'));

        $this->assertSame('citizen', session('smart_village_role'));
        $this->assertAuthenticated();
    }

    public function test_standard_post_login_redirects_back_with_errors_for_wrong_user(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $this->from(route('home'))
            ->withSession([LoginCaptcha::SESSION_KEY => 'ABC23'])
            ->post(route('login.submit'), [
                'login' => 'salah@smart-village.test',
                'password' => 'password',
                'captcha' => 'ABC23',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_rejects_wrong_password(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        Livewire::test(PortalLogin::class)
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'salah')
            ->set('captcha', (string) session(LoginCaptcha::SESSION_KEY))
            ->call('login')
            ->assertHasErrors(['login'])
            ->assertDispatched('login-failed');

        $this->assertGuest();
    }

    public function test_login_requires_identity_and_password(): void
    {
        Livewire::test(PortalLogin::class)
            ->assertSee('disabled', false)
            ->set('login', '')
            ->set('password', '')
            ->set('captcha', '')
            ->call('login')
            ->assertHasErrors(['login', 'password', 'captcha'])
            ->assertDispatched('login-failed');

        $this->assertGuest();
    }

    public function test_dashboard_requires_selected_role_session(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('home'));
    }

    public function test_dashboard_renders_role_specific_content(): void
    {
        $this->seed(DatabaseSeeder::class);
        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail();

        $this->actingAs($citizen)->withSession([
            'smart_village_role' => 'citizen',
            'smart_village_role_code' => 'masyarakat',
            'smart_village_user_id' => $citizen->id,
            'smart_village_user_name' => $citizen->name,
            'smart_village_user_email' => $citizen->email,
        ])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Portal Layanan Warga')
            ->assertSee('Pelayanan Publik');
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
            ->assertSee('Master')
            ->assertSee('Jenis Pungutan')
            ->assertDontSee('Data Provinsi')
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
            ->assertSet('activePage', 'master_revenue_types')
            ->assertSee('Jenis Pungutan');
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
            ->assertSee('Buku Administrasi Penduduk')
            ->assertDontSee('Administrasi Desa')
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
            ->assertDontSee('Data Dusun')
            ->assertDontSee('Data RT/RW')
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
        $admin = User::query()->where('username', 'admin_kabupaten')->firstOrFail();

        $this->actingAs($admin)->withSession([
            'smart_village_role' => 'regency',
            'smart_village_role_code' => 'admin_kabupaten',
            'smart_village_user_id' => $admin->id,
            'smart_village_user_name' => $admin->name,
            'smart_village_user_email' => $admin->email,
        ])
            ->get('/dashboard?page=master_regencies')
            ->assertOk()
            ->assertSee('Data Kabupaten')
            ->assertDontSee('Tambah Data')
            ->assertDontSee('Kelola seluruh konfigurasi Mata KUAAT');
    }

    public function test_district_dashboard_uses_current_scoped_data_instead_of_example_numbers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('username', 'admin_kecamatan')->firstOrFail();
        $expectedVillages = Village::query()->where('district_id', $admin->scope_id)->count();
        $expectedResidents = Resident::query()
            ->whereHas('village', fn ($query) => $query->where('district_id', $admin->scope_id))
            ->where('verification_status', 'VERIFIED')
            ->where('life_status', 'ALIVE')
            ->count();

        $this->actingAs($admin);
        session([
            'smart_village_role' => 'district',
            'smart_village_role_code' => 'admin_kecamatan',
            'smart_village_user_id' => $admin->id,
            'smart_village_user_name' => $admin->name,
        ]);

        Livewire::test(Dashboard::class)
            ->assertViewHas('config', function (array $config) use ($expectedVillages, $expectedResidents): bool {
                $stats = collect($config['stats'])->pluck('value', 'label');

                return $stats['Desa Dibina'] === number_format($expectedVillages, 0, ',', '.')
                    && $stats['Penduduk Aktif'] === number_format($expectedResidents, 0, ',', '.');
            })
            ->assertDontSee('Desa Sukamaju mengirim rekap layanan mingguan.')
            ->assertSee('Ringkasan dihitung langsung dari data sistem sesuai cakupan wilayah akun.');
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

        Livewire::test(PortalLogin::class)
            ->set('login', 'operator.desa@smart-village.test')
            ->set('password', 'password')
            ->set('captcha', (string) session(LoginCaptcha::SESSION_KEY))
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->withSession([
            'smart_village_role' => 'village',
            'smart_village_user_name' => 'Staf Desa',
            'smart_village_user_email' => 'desa@smart-village.test',
        ])
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertFalse(session()->has('smart_village_role'));
        $this->assertGuest();

        $this->get('/logout')->assertMethodNotAllowed();
    }
}
