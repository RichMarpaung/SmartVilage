<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardMenuAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_read_only_master_user_cannot_mutate_master_data_from_ui_or_livewire_actions(): void
    {
        $user = $this->activate('admin_kabupaten', 'regency');
        $province = Province::query()->firstOrFail();

        $component = Livewire::test(Dashboard::class)
            ->call('showPage', 'master_provinces')
            ->assertSet('activePage', 'master_provinces')
            ->assertDontSee('Tambah Data')
            ->assertDontSee('Edit')
            ->assertDontSee('Hapus');

        $component->call('openCreateMaster')->assertForbidden();

        Livewire::test(Dashboard::class)
            ->call('showPage', 'master_provinces')
            ->call('openEditMaster', $province->uid)
            ->assertForbidden();

        Livewire::test(Dashboard::class)
            ->call('showPage', 'master_provinces')
            ->call('deleteMaster', $province->uid)
            ->assertForbidden();

        $this->assertSame($province->name, $province->fresh()->name);
    }

    public function test_operational_menu_has_one_canonical_entry_for_each_public_service_workflow(): void
    {
        $this->activate('operator_desa', 'village');

        $component = Livewire::test(Dashboard::class)
            ->assertSee('Pelayanan Publik')
            ->assertSee('Permohonan')
            ->assertDontSee('Semua Permohonan')
            ->assertDontSee('Verifikasi Berkas')
            ->assertDontSee('Menunggu Persetujuan')
            ->assertDontSee('Dokumen Terbit')
            ->assertDontSee('Pengajuan Surat Kelahiran')
            ->assertDontSee('Pengajuan Surat Kematian')
            ->assertDontSee('Surat Tidak Mampu (SKTM)')
            ->assertDontSee('Mutasi Penduduk');

        $items = collect($component->get('config')['menus'])
            ->flatMap(fn (array $menu) => collect([$menu])->merge($menu['children'] ?? []));

        $this->assertSame(1, $items->where('key', 'population_inbox')->count());
        $this->assertSame(1, $items->where('key', 'population_documents')->count());
        $this->assertSame(0, $items->where('key', 'public_service_sktm')->count());
        $this->assertSame(0, $items->whereIn('key', ['master_hamlets', 'master_neighborhoods'])->count());
        $this->assertSame(1, $items->where('key', 'administration_regions')->count());

        Livewire::test(Dashboard::class)
            ->call('showPage', 'public_service_sktm')
            ->assertSet('activePage', 'public_service_sktm')
            ->assertSee('Surat Keterangan Tidak Mampu (SKTM)');

        Livewire::test(Dashboard::class)
            ->call('showPage', 'population_mutations')
            ->assertNotFound();
    }

    public function test_monitoring_menus_do_not_render_duplicate_placeholders(): void
    {
        $this->activate('admin_kecamatan', 'district');

        $config = Livewire::test(Dashboard::class)->get('config');
        $menus = collect($config['menus']);

        $this->assertFalse($menus->contains(fn (array $menu): bool => ($menu['active'] ?? true) === false));
        $this->assertSame(1, $menus
            ->flatMap(fn (array $menu) => collect([$menu])->merge($menu['children'] ?? []))
            ->where('label', 'Data Desa')
            ->count());
    }

    private function activate(string $username, string $portalRole): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => $portalRole,
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
