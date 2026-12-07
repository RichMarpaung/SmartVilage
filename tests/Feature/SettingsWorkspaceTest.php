<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\SettingsWorkspace;
use App\Livewire\VillageLetterAssets;
use App\Livewire\VillageProfile;
use App\Models\Position;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageProfileVersion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_village_settings_have_one_canonical_menu_and_a_searchable_overview(): void
    {
        $this->activate('operator_desa');
        $dashboard = Livewire::test(Dashboard::class)->call('showPage', 'settings_overview')
            ->assertSee('Profil & Logo Desa')->assertSee('Template & Tanda Tangan')->assertSee('Nomor Surat')->assertSee('Alur Surat');
        $menus = collect($dashboard->get('config')['menus']);
        $settings = $menus->firstWhere('key', 'settings');
        $this->assertNotNull($settings);
        $this->assertContains('public_service_numbers', array_column($settings['children'], 'key'));
        $this->assertNotContains('public_service_numbers', array_column($menus->firstWhere('key', 'public_service')['children'] ?? [], 'key'));
        $all = $menus->flatMap(fn ($menu) => $menu['children'] ?? [])->pluck('key');
        $this->assertSame(1, $all->filter(fn ($key) => $key === 'public_service_numbers')->count());
        $this->assertSame(1, $all->filter(fn ($key) => $key === 'public_service_workflows')->count());
        Livewire::test(SettingsWorkspace::class)->set('search', 'logo')->assertSee('Profil & Logo Desa')->assertDontSee('Alur Surat')
            ->set('search', 'tidak-ada')->assertSee('Pengaturan tidak ditemukan');
    }

    public function test_profile_and_letter_assets_open_from_settings_using_existing_components(): void
    {
        $this->activate('operator_desa');
        Livewire::test(Dashboard::class)->call('showPage', 'settings_profile')->assertSeeLivewire(VillageProfile::class)->assertSee('Ubah Profil')->assertSee('Semua Pengaturan');
        Livewire::test(Dashboard::class)->call('showPage', 'settings_letters')->assertSeeLivewire(VillageLetterAssets::class)->assertSee('Atur Template & Tata Letak', false);
        Livewire::test(Dashboard::class)->call('showPage', 'administration_profile')->assertSee('Atur Profil & Logo', false)->assertDontSee('Ubah Profil')->assertDontSeeLivewire(VillageLetterAssets::class);
    }

    public function test_village_profile_edit_shows_validation_and_activates_the_logo_directly(): void
    {
        $operator = $this->activate('operator_desa');
        Storage::fake('public');

        $profile = Livewire::test(VillageProfile::class, ['settingsContext' => true])
            ->call('openForm')
            ->assertSet('formOpen', true)
            ->assertSee('Logo Desa');

        $profile->set('form.website', 'alamat-tidak-valid')
            ->call('save')
            ->assertHasErrors(['form.website'])
            ->assertSee('Website harus berupa tautan yang valid (contoh: https://contoh.id).')
            ->assertSee('Periksa kembali data berikut:');

        $profile->set('form.website', 'https://desa.example.test')
            ->set('logo', UploadedFile::fake()->image('logo-desa.png'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formOpen', false);

        $this->assertDatabaseHas('village_profile_versions', [
            'village_id' => $operator->scope_id,
            'status' => 'APPROVED',
            'is_current' => true,
            'area_size' => null,
        ]);
        Storage::disk('public')->assertExists(VillageProfileVersion::where('village_id', $operator->scope_id)->firstOrFail()->logo_path);
        $this->assertSame('APPROVED', Village::findOrFail($operator->scope_id)->currentProfile?->status);
    }

    public function test_profile_shows_the_scoped_head_account_without_reentering_the_official(): void
    {
        $operator = $this->activate('operator_desa');
        $head = User::where('username', 'kepala_desa')->firstOrFail();

        Livewire::test(VillageProfile::class, ['settingsContext' => true])
            ->assertSee('Akun Pejabat Desa')
            ->assertSee($head->name);

        VillageOfficialAssignment::create([
            'village_id' => $operator->scope_id,
            'position_id' => Position::where('code', 'kepala_desa')->value('id'),
            'source_type' => 'EXTERNAL',
            'official_name' => 'Kepala Desa Sesuai SK',
            'position_name' => 'Kepala Desa',
            'appointment_type' => 'DEFINITIVE',
            'appointment_decision_number' => 'SK-01',
            'appointment_decision_date' => '2026-09-01',
            'started_at' => '2026-09-01',
            'status' => 'ACTIVE',
            'external_reason' => 'Pengujian data resmi',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        Livewire::test(VillageProfile::class, ['settingsContext' => true])
            ->assertSee($head->name)
            ->assertDontSee('Kepala Desa Sesuai SK');
    }

    public function test_existing_letter_settings_urls_still_work_under_settings(): void
    {
        $this->activate('operator_desa');
        Livewire::test(Dashboard::class)->call('showPage', 'public_service_numbers')->assertSee('Pengaturan Nomor Surat')->assertSee('Semua Pengaturan')
            ->call('showPage', 'public_service_workflows')->assertSee('Pengaturan Alur Surat')->assertSee('Semua Pengaturan');
    }

    public function test_unprivileged_staff_and_citizens_cannot_open_configuration(): void
    {
        foreach (['kasi_pemerintahan', 'masyarakat'] as $role) {
            $this->activate($role);
            Livewire::test(SettingsWorkspace::class, ['section' => 'settings_letters'])->assertForbidden();
            Livewire::test(SettingsWorkspace::class, ['section' => 'settings_profile'])->assertForbidden();
            Livewire::test(Dashboard::class)->call('showPage', 'settings_profile')->assertNotFound();
        }
    }

    public function test_approval_only_role_cannot_edit_village_profile_settings(): void
    {
        $this->activate('kepala_desa');

        Livewire::test(SettingsWorkspace::class, ['section' => 'settings_profile'])->assertForbidden();
        Livewire::test(VillageProfile::class, ['settingsContext' => true])->assertForbidden();
    }

    public function test_letter_settings_reject_villages_outside_the_actors_scope(): void
    {
        $operator = $this->activate('operator_desa');
        $other = Village::where('id', '!=', $operator->scope_id)->firstOrFail();
        Livewire::test(SettingsWorkspace::class, ['section' => 'settings_letters'])->call('selectVillage', $other->id)->assertForbidden();
        $this->activate('super_admin');
        Livewire::test(SettingsWorkspace::class, ['section' => 'settings_letters'])->call('selectVillage', $other->id)->assertSet('villageId', $other->id)->assertSeeLivewire(VillageLetterAssets::class);
    }

    public function test_system_settings_move_to_settings_for_super_admin(): void
    {
        $this->activate('super_admin');
        $dashboard = Livewire::test(Dashboard::class)->call('showPage', 'settings_overview')->assertSee('Role & Hak Akses')->assertSee('Referensi Sistem');
        $menus = collect($dashboard->get('config')['menus']);
        $settings = array_column($menus->firstWhere('key', 'settings')['children'], 'key');
        foreach (['user_roles', 'user_permissions', 'master_references', 'complaint_settings'] as $key) {
            $this->assertContains($key, $settings);
        }
        $this->assertNotContains('user_roles', array_column($menus->firstWhere('key', 'user_management')['children'], 'key'));
        $this->assertNotContains('master_references', array_column($menus->firstWhere('key', 'master')['children'], 'key'));
        $complaintsMenu = $menus->firstWhere('key', 'complaints');
        $this->assertNotContains('complaint_settings', array_column($complaintsMenu['children'] ?? [], 'key'));
        $dashboard->call('showPage', 'user_roles')->assertSee('Role & Hak Akses')->assertSee('Semua Pengaturan');
    }

    private function activate(string $code): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => $code === 'super_admin' ? 'super-admin' : ($code === 'masyarakat' ? 'citizen' : 'village'), 'smart_village_role_code' => $code, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
