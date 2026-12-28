<?php

namespace Tests\Feature;

use App\Livewire\VillageProfile;
use App\Models\AdministrativeAreaGeometry;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageProfileDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_village_profile_displays_deduplicated_heading_map_and_all_officials(): void
    {
        $this->seed();

        $operator = $this->activate('operator_desa');

        // Buat atau pastikan akun kasi pemerintahan ada untuk desa operator
        $kasiPemRole = Role::where('code', 'kasi_pemerintahan')->first();
        if ($kasiPemRole) {
            $user = User::factory()->create([
                'name' => 'Wahyu Natsir Testing',
                'username' => 'wahyu_testing',
                'scope_type' => 'village',
                'scope_id' => $operator->scope_id,
                'is_active' => true,
            ]);
            $user->roles()->attach($kasiPemRole->id);
        }

        $component = Livewire::test(VillageProfile::class)
            ->assertSee('Identitas & Wilayah Desa', false)
            ->assertSee('Hierarki & Batas Wilayah', false)
            ->assertSee('Akun Pejabat Desa')
            ->assertSee('leafletAreaMap');

        if ($kasiPemRole) {
            $component->assertSee('Wahyu Natsir Testing')
                ->assertSee('Kasi Pemerintahan');
        }
    }

    public function test_village_profile_print_renders_comprehensive_prodeskel_sections(): void
    {
        $this->seed();

        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);

        $this->get(route('village-profile.print', ['village' => $village->uid]))
            ->assertOk()
            ->assertSee('LAPORAN PROFIL DESA DAN KELURAHAN')
            ->assertSee('I. Potensi Sumber Daya Alam')
            ->assertSee('II. Potensi Sumber Daya Manusia (Kependudukan)')
            ->assertSee('III. Potensi Kelembagaan Desa')
            ->assertSee('IV. Potensi Prasarana dan Sarana')
            ->assertSee('I. Perkembangan Kependudukan')
            ->assertSee('VIII. Pendidikan Masyarakat')
            ->assertSee('XII. Pemerintahan Desa, Keuangan, Pembinaan');
    }

    public function test_prodeskel_input_page_saves_and_reflects_in_print_report(): void
    {
        $this->seed();

        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);

        $this->get('/administrasi-desa/prodeskel')
            ->assertOk()
            ->assertSee('Input Data Tambahan Prodeskel');

        Livewire::test(\App\Livewire\ProdeskelInput::class)
            ->set('sections.sda_geo.batas_utara', 'Desa Sukamaju')
            ->call('saveActiveSection')
            ->assertHasNoErrors();

        $this->get(route('village-profile.print', ['village' => $village->uid]))
            ->assertOk()
            ->assertSee('Desa Sukamaju');
    }

    private function activate(string $code): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $code,
            'smart_village_user_id' => $user->id,
        ]);

        return $user;
    }
}
