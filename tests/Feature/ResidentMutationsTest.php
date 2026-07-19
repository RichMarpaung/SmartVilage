<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\ResidentMutations;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ResidentMutationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_mutation_is_available_as_a_population_submodule_with_lazy_resident_search(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('verification_status', 'VERIFIED')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        $this->assertTrue(Schema::hasColumn('population_change_requests', 'category'));
        Livewire::test(Dashboard::class)
            ->assertSee('Mutasi Penduduk')
            ->call('showPage', 'population_mutations')
            ->assertSet('activePage', 'population_mutations')
            ->assertSee('Perubahan Alamat');

        Livewire::test(ResidentMutations::class)
            ->call('openCreate', 'PERSONAL_DATA')
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->assertSee($resident->full_name)
            ->call('selectResident', $resident->id)
            ->assertSet('mutationForm.resident_id', (string) $resident->id);
    }

    public function test_personal_mutation_keeps_official_data_until_reviewer_approves(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('verification_status', 'VERIFIED')->firstOrFail();
        $originalName = $resident->full_name;
        $this->actingAs($operator);

        Livewire::test(ResidentMutations::class)
            ->call('openCreate', 'PERSONAL_DATA')
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->call('selectResident', $resident->id)
            ->set('mutationForm.full_name', 'Nama Hasil Mutasi')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Menunggu');

        $request = PopulationChangeRequest::query()->where('resident_id', $resident->id)->where('category', 'PERSONAL_DATA')->firstOrFail();
        $this->assertSame($originalName, $resident->fresh()->full_name);
        $this->assertSame('PENDING', $request->status);

        $this->actingAs($reviewer);
        Livewire::test(ResidentMutations::class)
            ->call('openReview', $request->uid)
            ->assertSee($originalName)
            ->assertSee('Nama Hasil Mutasi')
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertSame('Nama Hasil Mutasi', $resident->fresh()->full_name);
        $this->assertSame('APPROVED', $request->fresh()->status);
    }

    public function test_address_mutation_can_be_rejected_and_submitted_again(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('verification_status', 'VERIFIED')->firstOrFail();
        $originalAddress = $resident->current_address;
        $this->actingAs($operator);

        Livewire::test(ResidentMutations::class)
            ->call('openCreate', 'ADDRESS')
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->call('selectResident', $resident->id)
            ->set('mutationForm.current_address', 'Alamat Usulan Pertama')
            ->call('save')
            ->assertHasNoErrors();

        $request = PopulationChangeRequest::query()->where('resident_id', $resident->id)->where('category', 'ADDRESS')->firstOrFail();
        $this->actingAs($reviewer);
        Livewire::test(ResidentMutations::class)
            ->call('openReview', $request->uid)
            ->set('reviewNote', 'Nomor rumah belum dicantumkan.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->assertSame($originalAddress, $resident->fresh()->current_address);
        $this->actingAs($operator);
        Livewire::test(ResidentMutations::class)
            ->call('openRetry', $request->uid)
            ->set('mutationForm.current_address', 'Alamat Usulan Nomor 10')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('population_change_requests', [
            'resident_id' => $resident->id,
            'category' => 'ADDRESS',
            'status' => 'PENDING',
        ]);
        $this->assertSame(2, PopulationChangeRequest::query()->where('resident_id', $resident->id)->where('category', 'ADDRESS')->count());
    }
}
