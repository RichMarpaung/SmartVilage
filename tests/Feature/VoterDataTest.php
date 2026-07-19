<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VoterData;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VoterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_voter_data_is_integrated_as_a_population_report(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        Livewire::test(Dashboard::class)
            ->assertSee('Data Pemilih')
            ->call('showPage', 'population_voters')
            ->assertSet('activePage', 'population_voters')
            ->assertSee('Data Pemilih Potensial')
            ->assertSee('bukan DPT resmi');

        Livewire::test(VoterData::class)
            ->set('electionDate', '2030-02-14')
            ->assertSee($resident->full_name)
            ->assertSee('Usia ≥ 17 tahun');
    }

    public function test_report_uses_age_or_marriage_and_excludes_ineligible_population(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $base = Resident::query()->firstOrFail();
        $underageSingle = $this->cloneResident($base, '7306010101150001', 'Belum Cukup Umur', ['birth_date' => '2015-01-01', 'marital_status' => 'SINGLE']);
        $underageMarried = $this->cloneResident($base, '7306010101150002', 'Pemilih Karena Kawin', ['birth_date' => '2015-01-01', 'marital_status' => 'MARRIED']);
        $deceased = $this->cloneResident($base, '7306010101800003', 'Penduduk Meninggal', ['birth_date' => '1980-01-01', 'life_status' => 'DECEASED']);
        $foreigner = $this->cloneResident($base, '7306010101800004', 'Warga Negara Asing', ['birth_date' => '1980-01-01', 'citizenship' => 'FOREIGN_CITIZEN']);
        $this->actingAs($operator);

        Livewire::test(VoterData::class)
            ->set('electionDate', '2030-02-14')
            ->assertSee($underageMarried->full_name)
            ->assertSee('Sudah/pernah kawin')
            ->assertDontSee($underageSingle->full_name)
            ->assertDontSee($deceased->full_name)
            ->assertDontSee($foreigner->full_name)
            ->set('basisFilter', 'MARRIAGE')
            ->assertSee($underageMarried->full_name)
            ->assertDontSee($base->full_name);
    }

    public function test_voter_report_can_be_printed_and_downloaded_as_csv(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $this->actingAs($operator);

        $this->get(route('voter-data.print', ['election_date' => '2030-02-14']))
            ->assertOk()
            ->assertSee('DAFTAR PENDUDUK POTENSIAL PEMILIH')
            ->assertSee($resident->nik);

        $response = $this->get(route('voter-data.download', ['election_date' => '2030-02-14']));
        $response->assertOk()->assertDownload('data-pemilih-potensial-2030-02-14.csv');
        $this->assertStringContainsString($resident->nik, $response->streamedContent());
    }

    private function cloneResident(Resident $base, string $nik, string $name, array $overrides): Resident
    {
        $resident = $base->replicate();
        $resident->uid = null;
        $resident->nik = $nik;
        $resident->full_name = $name;
        $resident->fill($overrides);
        $resident->save();

        return $resident;
    }
}
