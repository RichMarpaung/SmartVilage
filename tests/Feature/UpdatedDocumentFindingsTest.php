<?php

namespace Tests\Feature;

use App\Livewire\BumdesWorkspace;
use App\Livewire\Dashboard;
use App\Livewire\VillageFinance;
use App\Models\Bumdes;
use App\Models\CommunityUnit;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAgenda;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UpdatedDocumentFindingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_apbdes_search_renders_structured_options_and_selects_a_village(): void
    {
        $this->activate('super_admin');
        $village = Village::where('name', 'Jampu')->firstOrFail();
        Livewire::test(VillageFinance::class)->set('villageSearch', 'Ja')
            ->assertViewHas('villageOptions', fn ($options) => collect($options)->every(fn ($option) => isset($option['value'], $option['label'])))
            ->set('villageSearch', $village->code)->call('selectVillage', $village->id)
            ->assertSet('villageId', $village->id)->assertSee('Buat APBDes');
    }

    public function test_finance_search_and_selection_stay_inside_the_operators_village(): void
    {
        $operator = $this->activate('operator_desa');
        $outside = Village::whereKeyNot($operator->scope_id)->firstOrFail();
        $component = Livewire::test(VillageFinance::class)->set('villageSearch', $outside->code)
            ->assertViewHas('villageOptions', []);
        $this->expectException(ModelNotFoundException::class);
        $component->call('selectVillage', $outside->id);
    }

    public function test_rw_can_read_published_agenda_from_dashboard_without_management_access(): void
    {
        $user = $this->rw();
        $villageId = CommunityUnit::findOrFail($user->scope_id)->hamlet->village_id;
        $agenda = $this->agenda($villageId, 'SCHEDULED');
        $this->assertFalse($user->hasPermission('agenda_desa.view'));
        Livewire::test(Dashboard::class)->call('showUpcomingAgendas')
            ->assertSee($agenda->title)->call('showDashboardAgenda', $agenda->uid)
            ->assertSee('Rincian rapat untuk peserta RW.')->assertSee('Kantor Desa')
            ->assertDontSeeHtml('wire:click="schedule"')->call('closeDashboardAgendas')
            ->assertSet('dashboardAgendasOpen', false);
        Livewire::test(Dashboard::class)->call('showPage', 'administration_agendas')->assertNotFound();
    }

    public function test_rw_cannot_open_a_draft_or_another_villages_agenda(): void
    {
        $user = $this->rw();
        $villageId = CommunityUnit::findOrFail($user->scope_id)->hamlet->village_id;
        foreach ([$this->agenda($villageId, 'DRAFT'), $this->agenda(Village::whereKeyNot($villageId)->value('id'), 'SCHEDULED')] as $agenda) {
            try {
                Livewire::test(Dashboard::class)->call('showDashboardAgenda', $agenda->uid);
                $this->fail('Hidden agenda must not be readable from the dashboard.');
            } catch (ModelNotFoundException $exception) {
                $this->assertSame(VillageAgenda::class, $exception->getModel());
            }
        }
    }

    public function test_bumdes_selected_resident_name_persists_and_a_new_search_clears_the_old_reference(): void
    {
        $operator = $this->activate('operator_desa');
        $operator->roles()->attach(Role::where('code', 'direktur_bumdes')->value('id'));
        $operator->useActiveRole('direktur_bumdes');
        $bumdes = Bumdes::create(['village_id' => $operator->scope_id, 'name' => 'BUM Desa Uji', 'status' => 'ACTIVE']);
        $resident = Resident::where('village_id', $operator->scope_id)->firstOrFail();
        $component = Livewire::test(BumdesWorkspace::class, ['section' => 'bumdes_parties'])
            ->call('openCreate', 'party')->set('form.reference_type', 'RESIDENT')->set('residentSearch', 'Pe')
            ->call('selectResident', $resident->id)->assertSet('residentSearch', $resident->full_name)
            ->assertSet('form.reference_id', $resident->id)->call('save')->assertHasNoErrors();
        $party = $bumdes->parties()->firstOrFail();
        $this->assertSame($resident->id, $party->reference_id);
        $this->assertSame($resident->full_name, $party->name);
        $component->call('openEdit', 'party', $party->uid)->assertSet('residentSearch', $resident->full_name)
            ->set('residentSearch', 'Penduduk berbeda')->assertSet('form.reference_id', null)
            ->assertSet('form.name', '');
    }

    private function activate(string $name): User
    {
        $user = User::where('username', $name)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($name);
        session(['smart_village_role_code' => $name, 'smart_village_role' => $name === 'super_admin' ? 'super-admin' : 'village']);

        return $user;
    }

    private function rw(): User
    {
        $operator = User::where('username', 'operator_desa')->firstOrFail();
        $hamlet = Village::findOrFail($operator->scope_id)->hamlets()->firstOrFail();
        $rw = CommunityUnit::create(['hamlet_id' => $hamlet->id, 'number' => '99', 'is_active' => true]);
        $user = User::create(['username' => 'rw_doc', 'name' => 'RW Doc', 'email' => 'rwdoc@example.test', 'password' => 'password', 'scope_type' => 'community_unit', 'scope_id' => $rw->id, 'is_active' => true]);
        $user->roles()->attach(Role::where('code', 'ketua_rw')->value('id'));
        $this->actingAs($user);
        $user->useActiveRole('ketua_rw');
        session(['smart_village_role_code' => 'ketua_rw', 'smart_village_role' => 'village']);

        return $user;
    }

    private function agenda(int $villageId, string $status): VillageAgenda
    {
        $operator = User::where('username', 'operator_desa')->firstOrFail();

        return VillageAgenda::create(['village_id' => $villageId, 'agenda_type' => 'MEETING',
            'title' => 'Rapat '.fake()->unique()->word(), 'description' => 'Rincian rapat untuk peserta RW.',
            'location' => 'Kantor Desa', 'starts_at' => now()->addDay(), 'status' => $status,
            'responsible_user_id' => $operator->id, 'created_by' => $operator->id]);
    }
}
