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
        foreach ([
            ['admin_kabupaten', 'regency'],
            ['admin_kecamatan', 'district'],
            ['kepala_desa', 'village'],
            ['operator_desa', 'village'],
        ] as [$username, $portal]) {
            $this->activate($username, $portal);

            $menus = collect(Livewire::test(Dashboard::class)->get('config')['menus']);
            $this->assertFalse($menus->contains(fn (array $menu): bool => ($menu['key'] ?? null) === 'master'), "Menu Master tidak boleh tampil untuk {$username}");

            Livewire::test(Dashboard::class)
                ->call('showPage', 'master_provinces')
                ->assertNotFound();

            $this->get('/master/desa')->assertNotFound();
            $this->get('/master/referensi')->assertNotFound();
        }

        $this->activate('super_admin', 'super-admin');
        $superMenus = collect(Livewire::test(Dashboard::class)->get('config')['menus']);
        $this->assertTrue($superMenus->contains(fn (array $menu): bool => ($menu['key'] ?? null) === 'master'));

        Livewire::test(Dashboard::class)
            ->call('showPage', 'master_provinces')
            ->assertSet('activePage', 'master_provinces')
            ->assertSee('Data Provinsi');

        $this->get('/master/referensi')->assertOk();
    }

    public function test_operational_menu_has_one_canonical_entry_for_each_public_service_workflow(): void
    {
        $this->activate('operator_desa', 'village');

        $component = Livewire::test(Dashboard::class)
            ->assertSee('Pelayanan Publik')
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

        $this->assertSame(1, $items->where('key', 'public_service')->count());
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
        $this->assertSame(0, $menus
            ->flatMap(fn (array $menu) => collect([$menu])->merge($menu['children'] ?? []))
            ->where('label', 'Data Desa')
            ->count());

        $this->activate('super_admin', 'super-admin');
        $superMenus = collect(Livewire::test(Dashboard::class)->get('config')['menus']);
        $this->assertSame(1, $superMenus
            ->flatMap(fn (array $menu) => collect([$menu])->merge($menu['children'] ?? []))
            ->where('label', 'Data Desa')
            ->count());
    }

    public function test_village_profile_is_standalone_above_administration_and_complaints_leads_society_group(): void
    {
        $this->activate('operator_desa', 'village');

        $component = Livewire::test(Dashboard::class);
        $menus = collect($component->get('config')['menus'])->values();

        $profileIndex = $menus->search(fn (array $menu): bool => ($menu['key'] ?? null) === 'administration_profile');
        $adminIndex = $menus->search(fn (array $menu): bool => ($menu['key'] ?? null) === 'administration');

        $this->assertIsInt($profileIndex);
        $this->assertIsInt($adminIndex);
        $this->assertSame($adminIndex - 1, $profileIndex);
        $this->assertArrayNotHasKey('children', $menus->get($profileIndex));
        $this->assertFalse(collect($menus->get($adminIndex)['children'] ?? [])->contains('key', 'administration_profile'));

        $societyKeys = $menus->filter(fn (array $menu): bool => in_array(
            $menu['key'] ?? null,
            ['complaints', 'health', 'bansos', 'citizen_registrations'],
            true,
        ))->pluck('key')->values()->all();

        $this->assertSame(['complaints', 'health', 'bansos', 'citizen_registrations'], $societyKeys);

        $component->call('showPage', 'administration_profile')
            ->assertSet('activePage', 'administration_profile')
            ->assertSee('Profil Desa');

        $this->activate('super_admin', 'super-admin');
        $superMenus = collect(Livewire::test(Dashboard::class)->get('config')['menus'])->values();
        $superSocietyKeys = $superMenus->filter(fn (array $menu): bool => in_array(
            $menu['key'] ?? null,
            ['complaints', 'health', 'bansos', 'citizen_registrations'],
            true,
        ))->pluck('key')->values()->all();

        $this->assertSame('complaints', $superSocietyKeys[0] ?? null);
    }

    public function test_super_admin_can_access_all_portal_modules_without_403(): void
    {
        $this->activate('super_admin', 'super-admin');

        foreach ([
            '/dashboard',
            '/pelayanan-publik',
            '/pelayanan-publik/permohonan',
            '/pengaduan/daftar',
            '/kependudukan/penduduk',
            '/administrasi-desa/profil',
            '/keuangan-desa/anggaran',
            '/keuangan-desa/aset',
            '/kesehatan/ringkasan',
            '/stunting/ringkasan',
            '/umkm/usaha',
            '/bumdes/dashboard',
            '/bansos/dashboard',
            '/pengaturan/pengguna',
        ] as $path) {
            $response = $this->get($path);
            $this->assertNotSame(403, $response->getStatusCode(), "Super Admin tidak boleh mendapat 403 pada {$path}");
            $this->assertNotSame(500, $response->getStatusCode(), "Super Admin mendapat 500 pada {$path}");
        }
    }

    public function test_prodeskel_placeholder_menus_are_classified_and_accessible(): void
    {
        $this->activate('kepala_desa', 'village');

        $component = Livewire::test(Dashboard::class);
        $menus = collect($component->get('config')['menus'])->values();

        foreach (['PEMERINTAHAN', 'EKONOMI DESA', 'PRASARANA & SARANA', 'MASYARAKAT'] as $section) {
            $this->assertTrue(
                $menus->contains(fn (array $menu): bool => ($menu['section'] ?? null) === $section),
                "Section {$section} harus tampil di sidebar."
            );
        }

        foreach (['Kehutanan & Bahan Galian', 'Iklim, Tanah & Lingkungan', 'Ketenteraman & Ketertiban', 'Perkebunan & Peternakan'] as $removedLabel) {
            $this->assertFalse(
                $menus->contains(fn (array $menu): bool => ($menu['label'] ?? null) === $removedLabel),
                "Menu {$removedLabel} tidak boleh tampil di sidebar."
            );
        }

        foreach (\App\Support\ProdeskelSections::keys() as $key) {
            if ($key === 'prodeskel_politics') {
                continue;
            }
            $item = \App\Support\ProdeskelSections::find($key);
            $component->call('showPage', $key)
                ->assertSet('activePage', $key)
                ->assertSee($item['label'])
                ->assertSee('Menunggu Pengisian Modul');

            $this->get('/'.$item['path'])->assertOk();
        }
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
