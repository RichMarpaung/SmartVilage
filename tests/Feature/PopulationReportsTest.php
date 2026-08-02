<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\PopulationReports;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_population_reports_are_integrated_with_all_reference_report_types(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        Livewire::test(Dashboard::class)
            ->assertSee('Laporan Kependudukan')
            ->call('showPage', 'population_reports')
            ->assertSet('activePage', 'population_reports')
            ->assertSee('Laporan Jumlah Penduduk')
            ->assertSee('Laporan Kartu Keluarga')
            ->assertSee('Laporan Penduduk Miskin')
            ->assertSee('Laporan Disabilitas')
            ->assertSee('Laporan Lansia')
            ->assertSee('Rekapitulasi per Dusun / RT');
    }

    public function test_resident_report_only_contains_active_verified_residents_in_scope(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('verification_status', 'VERIFIED')->firstOrFail();
        $attributes = $resident->getAttributes();
        unset($attributes['id'], $attributes['uid'], $attributes['created_at'], $attributes['updated_at'], $attributes['deleted_at']);
        Resident::query()->create([...$attributes, 'nik' => '7306010101800099', 'full_name' => 'Belum Terverifikasi', 'verification_status' => 'PENDING']);
        $this->actingAs($operator);

        Livewire::test(PopulationReports::class)
            ->assertSee($resident->full_name)
            ->assertDontSee('Belum Terverifikasi')
            ->set('type', 'REGIONS')
            ->assertHasNoErrors()
            ->assertSee('Jumlah Penduduk');
    }

    public function test_authorized_head_can_print_and_download_population_report(): void
    {
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->where('village_id', $head->scope_id)->where('verification_status', 'VERIFIED')->firstOrFail();
        $this->actingAs($head);
        $parameters = ['type' => 'RESIDENTS', 'start' => '2026-01-01', 'end' => '2026-07-17', 'search' => ''];

        $this->assertPdfResponse(
            $this->get(route('population-reports.print', $parameters)),
            'laporan-kependudukan-RESIDENTS-2026-07-17.pdf',
        );

        $this->get(route('population-reports.download', $parameters))
            ->assertOk()
            ->assertDownload('laporan-kependudukan-residents-2026-07-17.csv');
    }

    public function test_operator_can_print_and_download_population_report(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        $parameters = ['type' => 'RESIDENTS', 'start' => '2026-01-01', 'end' => '2026-07-17'];

        $this->assertPdfResponse($this->get(route('population-reports.print', $parameters)));
        $this->get(route('population-reports.download', $parameters))->assertOk();
    }
}
