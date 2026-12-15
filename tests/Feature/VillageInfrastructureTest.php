<?php

namespace Tests\Feature;

use App\Livewire\VillageInfrastructureManager;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageInfrastructure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_infrastructure_routes_and_crud_work_for_village_operator(): void
    {
        $this->seed();
        $operator = $this->activate('operator_desa');

        $this->get('/prasarana/transportasi-komunikasi')
            ->assertOk()
            ->assertSee('Prasarana Transportasi &amp; Komunikasi', false);

        $this->get('/prasarana/energi-air-kebersihan')
            ->assertOk()
            ->assertSee('Prasarana Energi, Air Bersih, Irigasi &amp; Kebersihan', false);

        $this->get('/prasarana/pemerintahan-publik')
            ->assertOk()
            ->assertSee('Sarana Pemerintahan, Ibadah, Olahraga &amp; Publik', false);

        Livewire::test(VillageInfrastructureManager::class, ['section' => 'prodeskel_infra_transport'])
            ->call('saveForm', [
                'village_id' => $operator->scope_id,
                'sub_category' => 'Jalan Desa',
                'name' => 'Jalan Rabat Dusun Testing',
                'good_qty' => 3.5,
                'damaged_qty' => 0.5,
                'unit' => 'km',
                'availability_status' => 'ADA',
                'condition_status' => 'BAIK',
                'ownership' => 'Pemerintah Desa',
            ])
            ->assertHasNoErrors()
            ->assertDispatched('infrastructure-saved')
            ->assertSee('Jalan Rabat Dusun Testing');

        $record = VillageInfrastructure::where('village_id', $operator->scope_id)
            ->where('name', 'Jalan Rabat Dusun Testing')
            ->firstOrFail();

        Livewire::test(VillageInfrastructureManager::class, ['section' => 'prodeskel_infra_transport'])
            ->call('saveForm', [
                'village_id' => $operator->scope_id,
                'sub_category' => 'Jalan Desa',
                'name' => 'Jalan Rabat Dusun Testing Update',
                'good_qty' => 4,
                'damaged_qty' => 0,
                'unit' => 'km',
                'availability_status' => 'ADA',
                'condition_status' => 'BAIK',
                'ownership' => 'Pemerintah Desa',
            ], $record->id)
            ->assertHasNoErrors()
            ->assertDispatched('infrastructure-saved')
            ->assertSee('Jalan Rabat Dusun Testing Update');

        $village = Village::findOrFail($operator->scope_id);
        $this->get(route('village-profile.print', ['village' => $village->uid]))
            ->assertOk()
            ->assertSee('Jalan Rabat Dusun Testing Update');

        Livewire::test(VillageInfrastructureManager::class, ['section' => 'prodeskel_infra_transport'])
            ->call('deleteRecord', $record->id)
            ->assertDontSee('Jalan Rabat Dusun Testing Update');
    }

    public function test_super_admin_can_access_infrastructure_without_sql_variable_limit_error(): void
    {
        $this->seed();
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin);
        session([
            'smart_village_role' => 'super-admin',
            'smart_village_role_code' => 'super_admin',
            'smart_village_user_id' => $superAdmin->id,
        ]);

        $this->get('/prasarana/pemerintahan-publik')
            ->assertOk()
            ->assertSee('Sarana Pemerintahan, Ibadah, Olahraga &amp; Publik', false);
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
