<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VillageBooksWorkspace;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageBooksWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_village_books_are_consolidated_into_standalone_buku_desa_menu(): void
    {
        $this->activate('operator_desa', 'village');

        $component = Livewire::test(Dashboard::class);
        $menus = collect($component->get('config')['menus'])->values();

        $booksMenu = $menus->firstWhere('key', 'village_books');
        $this->assertNotNull($booksMenu);
        $this->assertSame('Buku Desa', $booksMenu['label']);
        $this->assertArrayNotHasKey('children', $booksMenu);

        $movedBookKeys = [
            'administration_regulations',
            'administration_head_decisions',
            'administration_general_books',
            'administration_village_lands',
            'population_administration_books',
            'finance_cash_book',
            'finance_inventory',
            'finance_village_land',
        ];

        $allChildKeys = $menus
            ->flatMap(fn (array $menu) => $menu['children'] ?? [])
            ->pluck('key')
            ->all();

        foreach ($movedBookKeys as $bookKey) {
            $this->assertNotContains($bookKey, $allChildKeys, "Book key {$bookKey} should not remain in old dropdown menus.");
        }

        $this->get('/buku-desa')
            ->assertOk()
            ->assertSee('Buku Desa')
            ->assertSee('Buku Peraturan di Desa')
            ->assertSee('Buku Keputusan Kepala Desa')
            ->assertSee('Buku Administrasi Umum')
            ->assertSee('Buku Administrasi Penduduk')
            ->assertSee('Buku Tanah di Desa')
            ->assertSee('Buku Tanah Kas Desa')
            ->assertSee('Buku Kas Umum')
            ->assertSee('Buku Inventaris &amp; Kekayaan Desa', false);
    }

    public function test_operator_can_open_and_switch_books_inside_workspace(): void
    {
        $this->activate('operator_desa', 'village');

        Livewire::test(VillageBooksWorkspace::class)
            ->assertSee('13 Modul')
            ->assertSee('48 Buku')
            ->call('openBook', 'administration_regulations')
            ->assertSet('activeBook', 'administration_regulations')
            ->assertSee('Semua Buku Desa')
            ->call('openBook', 'finance_inventory')
            ->assertSet('activeBook', 'finance_inventory')
            ->assertSee('Buku Inventaris dan Kekayaan Desa')
            ->call('closeBook')
            ->assertSet('activeBook', null)
            ->assertSee('Buku Administrasi Umum');
    }

    public function test_unauthorized_book_is_hidden_and_blocked_server_side(): void
    {
        $head = $this->activate('kepala_desa', 'village');
        $permission = Permission::query()->where('code', 'kas_desa.view')->firstOrFail();
        $head->roles()->where('code', 'kepala_desa')->firstOrFail()->permissions()->detach($permission->id);

        Livewire::test(VillageBooksWorkspace::class)
            ->assertDontSee('Buku Kas Umum')
            ->assertSee('Buku Peraturan di Desa')
            ->call('openBook', 'finance_cash_book')
            ->assertForbidden();
    }

    public function test_citizen_cannot_access_village_books_workspace(): void
    {
        $citizen = User::query()
            ->whereHas('roles', fn ($query) => $query->where('code', 'masyarakat'))
            ->firstOrFail();

        $this->actingAs($citizen);
        session([
            'smart_village_role' => 'citizen',
            'smart_village_role_code' => 'masyarakat',
            'smart_village_user_id' => $citizen->id,
            'smart_village_user_name' => $citizen->name,
        ]);

        Livewire::test(VillageBooksWorkspace::class)
            ->assertForbidden();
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
