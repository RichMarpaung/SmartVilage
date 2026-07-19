<?php

namespace Tests\Feature;

use App\Actions\ManageSpecialPopulationRecord;
use App\Livewire\Dashboard;
use App\Livewire\PopulationStatistics;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_statistics_is_integrated_into_population_navigation(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        Livewire::test(Dashboard::class)
            ->assertSee('Statistik Kependudukan')
            ->call('showPage', 'population_statistics')
            ->assertSet('activePage', 'population_statistics')
            ->assertSee('Penduduk Aktif')
            ->assertSee('Rekap per Dusun')
            ->assertSee('Rekap per RT/RW');
    }

    public function test_statistics_only_count_verified_living_residents_in_user_scope(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $base = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $this->cloneResident($base, '7306010101800002', 'Penduduk Menunggu', ['verification_status' => 'PENDING']);
        $this->cloneResident($base, '7306010101800003', 'Penduduk Meninggal', ['life_status' => 'DECEASED']);
        $expected = Resident::query()->where('village_id', $operator->scope_id)->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count();
        $this->actingAs($operator);

        Livewire::test(PopulationStatistics::class)
            ->assertViewHas('summary', fn (array $summary) => $summary['residents'] === $expected
                && $expected === $summary['male'] + $summary['female'])
            ->assertViewHas('ageGroups', fn (array $groups) => collect($groups)->sum('count') === $expected);
    }

    public function test_special_statistics_only_use_approved_active_records(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $workflow = app(ManageSpecialPopulationRecord::class);
        $record = $workflow->submit($operator, [
            'category' => 'POVERTY', 'resident_id' => null, 'family_card_id' => $card->id,
            'classification' => 'POOR', 'severity' => null, 'source' => 'Pendataan Desa',
            'reference_number' => null, 'assessed_at' => '2026-01-01', 'valid_from' => '2026-01-01',
            'valid_until' => '2026-12-31', 'lives_alone' => false, 'needs_companion' => false,
            'companion_name' => null, 'assistive_device' => null, 'accessibility_needs' => null,
            'mobility_condition' => null, 'needs_home_visit' => false, 'emergency_contact' => null, 'notes' => null,
        ]);
        $this->actingAs($operator);

        Livewire::test(PopulationStatistics::class)
            ->assertViewHas('special', fn (array $special) => $special['povertyFamilies'] === 0);

        $workflow->verify($reviewer, $record);
        $workflow->approve($head, $record);

        Livewire::test(PopulationStatistics::class)
            ->assertViewHas('special', fn (array $special) => $special['povertyFamilies'] === 1);
    }

    private function cloneResident(Resident $base, string $nik, string $name, array $overrides): Resident
    {
        $attributes = $base->getAttributes();
        unset($attributes['id'], $attributes['uid'], $attributes['created_at'], $attributes['updated_at'], $attributes['deleted_at']);

        return Resident::query()->create([
            ...$attributes,
            'nik' => $nik,
            'full_name' => $name,
            'family_relationship' => 'OTHER',
            ...$overrides,
        ]);
    }
}
