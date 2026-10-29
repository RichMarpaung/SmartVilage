<?php

namespace Tests\Feature;

use App\Livewire\PopulationResidents;
use App\Models\District;
use App\Models\Hamlet;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationResidentRegionFiltersTest extends TestCase
{
    use RefreshDatabase;

    private int $residentSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role_code' => $username]);

        return $user;
    }

    private function copyResident(Village $village, string $name): Resident
    {
        $resident = Resident::query()->firstOrFail()->replicate(['uid', 'nik', 'family_card_id', 'family_card_number', 'hamlet_id', 'neighborhood_unit_id']);
        $resident->forceFill([
            'nik' => (string) (9000000000000000 + ++$this->residentSequence),
            'family_card_number' => (string) (8000000000000000 + $this->residentSequence),
            'full_name' => $name, 'village_id' => $village->id, 'verification_status' => 'VERIFIED',
        ])->save();

        return $resident;
    }

    public function test_super_admin_filters_each_region_level_before_dusun_and_filters_the_summary(): void
    {
        $this->activate('super_admin');
        $village = Village::query()->where('name', 'Jampu')->with('district.regency')->firstOrFail();
        $outside = Village::query()->whereHas('district.regency', fn ($query) => $query->where('province_id', '!=', $village->district->regency->province_id))->firstOrFail();
        $this->copyResident($village, 'Warga Dalam Pilihan');
        $this->copyResident($outside, 'Warga Luar Pilihan');
        $insideTotal = Resident::query()->where('village_id', $village->id)->where('verification_status', 'VERIFIED')->count();

        Livewire::test(PopulationResidents::class)
            ->assertViewHas('regionFilterControls', fn ($controls) => array_keys($controls) === ['province'])
            ->assertViewHas('showHamletFilter', false)
            ->assertViewHas('hamletOptions', [])
            ->assertSee('Warga Luar Pilihan')
            ->call('selectRegionFilter', 'province:'.$village->district->regency->province_id)
            ->assertViewHas('regionFilterControls', fn ($controls) => array_keys($controls) === ['province', 'regency'])
            ->assertSee('Warga Dalam Pilihan')->assertDontSee('Warga Luar Pilihan')
            ->call('selectRegionFilter', 'regency:'.$village->district->regency_id)
            ->call('selectRegionFilter', 'district:'.$village->district_id)
            ->assertViewHas('showHamletFilter', false)
            ->call('selectRegionFilter', 'village:'.$village->id)
            ->assertViewHas('showHamletFilter', true)
            ->assertViewHas('stats', fn ($stats) => $stats['verified'] === $insideTotal)
            ->assertViewHas('hamletOptions', fn ($options) => array_keys($options) === Hamlet::query()->where('village_id', $village->id)->orderBy('name')->pluck('id')->all());
    }

    public function test_parent_changes_clear_lower_filters_and_reset_pagination(): void
    {
        $this->activate('super_admin');
        $village = Village::query()->where('name', 'Jampu')->with('district.regency')->firstOrFail();
        for ($i = 0; $i < 13; $i++) {
            $this->copyResident($village, 'Warga Filter '.$i);
        }
        $form = Livewire::test(PopulationResidents::class)
            ->call('selectRegionFilter', 'province:'.$village->district->regency->province_id)
            ->call('selectRegionFilter', 'regency:'.$village->district->regency_id)
            ->call('selectRegionFilter', 'district:'.$village->district_id)
            ->call('selectRegionFilter', 'village:'.$village->id)
            ->call('nextPage')->assertSet('page', 2)
            ->set('regionSearch.province', 'Wilayah baru')
            ->assertSet('page', 1)
            ->assertSet('regionFilters', ['province' => '', 'regency' => '', 'district' => '', 'village' => ''])
            ->assertSet('regionSearch.village', '')
            ->assertSet('hamletFilter', '')
            ->assertViewHas('showHamletFilter', false);

        $form->call('resetRegionFilters')->assertSet('regionSearch.province', '')->assertSet('page', 1);
    }

    public function test_regency_and_district_admins_start_at_their_own_child_region(): void
    {
        $this->activate('admin_kabupaten');
        $village = Village::query()->where('name', 'Jampu')->firstOrFail();
        Livewire::test(PopulationResidents::class)
            ->assertViewHas('regionFilterControls', fn ($controls) => array_keys($controls) === ['district'])
            ->assertViewHas('showHamletFilter', false)
            ->call('selectRegionFilter', 'district:'.$village->district_id)
            ->assertViewHas('regionFilterControls', fn ($controls) => array_keys($controls) === ['district', 'village'])
            ->call('selectRegionFilter', 'village:'.$village->id)
            ->assertViewHas('showHamletFilter', true);

        $this->activate('admin_kecamatan');
        Livewire::test(PopulationResidents::class)
            ->assertViewHas('regionFilterControls', fn ($controls) => array_keys($controls) === ['village'])
            ->assertViewHas('showHamletFilter', false)
            ->call('selectRegionFilter', 'village:'.$village->id)
            ->assertViewHas('showHamletFilter', true);
    }

    public function test_village_accounts_keep_their_local_dusun_filter_and_scoped_rows(): void
    {
        $operator = $this->activate('operator_desa');
        $other = Village::query()->where('id', '!=', $operator->scope_id)->firstOrFail();
        $this->copyResident($other, 'Penduduk Di Luar Akses');
        Hamlet::query()->create(['village_id' => $other->id, 'name' => 'Dusun Di Luar Akses', 'is_active' => true]);
        $hamlet = Hamlet::query()->where('village_id', $operator->scope_id)->firstOrFail();

        Livewire::test(PopulationResidents::class)
            ->assertViewHas('regionFilterControls', [])
            ->assertViewHas('showHamletFilter', true)
            ->assertDontSee('Dusun Di Luar Akses')->assertDontSee('Penduduk Di Luar Akses')
            ->set('hamletFilter', (string) $hamlet->id)->assertSet('page', 1)
            ->assertViewHas('table', fn ($table) => $table['rows']->every(fn ($resident) => $resident->hamlet_id === $hamlet->id));
    }

    public function test_search_options_and_selection_reject_regions_outside_the_account_scope(): void
    {
        $admin = $this->activate('admin_kabupaten');
        $outside = District::query()->where('regency_id', '!=', $admin->scope_id)->firstOrFail();
        $component = Livewire::test(PopulationResidents::class)
            ->set('regionSearch.district', $outside->code)
            ->assertViewHas('regionFilterControls', fn ($controls) => $controls['district']['options'] === []);
        $this->expectException(ModelNotFoundException::class);
        $component->call('selectRegionFilter', 'district:'.$outside->id);
    }

    public function test_super_admin_cannot_select_a_child_of_a_different_parent(): void
    {
        $this->activate('super_admin');
        $village = Village::query()->where('name', 'Jampu')->with('district.regency')->firstOrFail();
        $otherDistrict = District::query()->where('regency_id', '!=', $village->district->regency_id)->firstOrFail();
        $component = Livewire::test(PopulationResidents::class)
            ->call('selectRegionFilter', 'province:'.$village->district->regency->province_id)
            ->call('selectRegionFilter', 'regency:'.$village->district->regency_id);
        $this->expectException(ModelNotFoundException::class);
        $component->call('selectRegionFilter', 'district:'.$otherDistrict->id);
    }

    public function test_dusun_cannot_be_set_before_a_village_is_selected(): void
    {
        $this->activate('super_admin');
        Livewire::test(PopulationResidents::class)
            ->set('hamletFilter', (string) Hamlet::query()->firstOrFail()->id)->assertNotFound();
    }
}
