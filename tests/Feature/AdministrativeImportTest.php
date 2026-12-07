<?php

namespace Tests\Feature;

use App\Actions\ImportAdministrativeRegions;
use App\Actions\ImportVillageOfficials;
use App\Livewire\AdministrativeRegions;
use App\Livewire\VillageOfficials;
use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdministrativeImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_can_download_administrative_regions_template(): void
    {
        $operator = $this->activate('operator_desa');

        $response = $this->get(route('administrative-regions.import-template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_can_download_village_officials_template(): void
    {
        $operator = $this->activate('operator_desa');

        $response = $this->get(route('village-officials.import-template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_import_administrative_regions_creates_hamlets_rw_and_rt(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Nama Dusun');
        $sheet->setCellValue('B1', 'Nomor RW');
        $sheet->setCellValue('C1', 'Nomor RT');

        $sheet->setCellValue('A2', 'Dusun Uji Coba Baru');
        $sheet->setCellValue('B2', '001');
        $sheet->setCellValue('C2', '001');

        $sheet->setCellValue('A3', 'Dusun Uji Coba Baru');
        $sheet->setCellValue('B3', '001');
        $sheet->setCellValue('C3', '002');

        $tempFile = storage_path('framework/testing/test_regions_' . uniqid() . '.xlsx');
        (new Xlsx($spreadsheet))->save($tempFile);

        $uploaded = new UploadedFile($tempFile, 'test_regions.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $action = app(ImportAdministrativeRegions::class);
        $result = $action->handle($operator, $uploaded, $village->id);

        $this->assertEquals(1, $result['dusun_count']);
        $this->assertEquals(1, $result['rw_count']);
        $this->assertEquals(2, $result['rt_count']);

        $this->assertDatabaseHas('hamlets', [
            'village_id' => $village->id,
            'name' => 'Dusun Uji Coba Baru',
        ]);

        $hamlet = Hamlet::where('name', 'Dusun Uji Coba Baru')->firstOrFail();

        $this->assertDatabaseHas('community_units', [
            'hamlet_id' => $hamlet->id,
            'number' => '001',
        ]);

        $this->assertDatabaseHas('neighborhood_units', [
            'hamlet_id' => $hamlet->id,
            'rt' => '001',
        ]);

        @unlink($tempFile);
    }

    public function test_import_village_officials_creates_and_links_official_records(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);
        $resident = Resident::query()->where('village_id', $village->id)->where('life_status', 'ALIVE')->firstOrFail();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'NIK');
        $sheet->setCellValue('B1', 'Nama Pejabat');
        $sheet->setCellValue('C1', 'Jabatan');
        $sheet->setCellValue('D1', 'NIAP');
        $sheet->setCellValue('E1', 'Nomor SK');
        $sheet->setCellValue('F1', 'Tanggal SK');
        $sheet->setCellValue('G1', 'Tanggal Mulai');
        $sheet->setCellValue('H1', 'Status');

        // Row 2: Resident as BPD member
        $sheet->setCellValue('A2', $resident->nik);
        $sheet->setCellValue('B2', $resident->full_name);
        $sheet->setCellValue('C2', 'Anggota BPD');
        $sheet->setCellValue('D2', '19900101202301001');
        $sheet->setCellValue('E2', '141/01/BPD/2026');
        $sheet->setCellValue('F2', '2026-01-01');
        $sheet->setCellValue('G2', '2026-01-01');
        $sheet->setCellValue('H2', 'AKTIF');

        // Row 3: External as Kaur
        $sheet->setCellValue('A3', '');
        $sheet->setCellValue('B3', 'Baharuddin External');
        $sheet->setCellValue('C3', 'Kaur Perencanaan');
        $sheet->setCellValue('D3', '19880202202302002');
        $sheet->setCellValue('E3', '141/02/KPTS/2026');
        $sheet->setCellValue('F3', '2026-01-02');
        $sheet->setCellValue('G3', '2026-01-02');
        $sheet->setCellValue('H3', 'AKTIF');

        $tempFile = storage_path('framework/testing/test_officials_' . uniqid() . '.xlsx');
        (new Xlsx($spreadsheet))->save($tempFile);

        $uploaded = new UploadedFile($tempFile, 'test_officials.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $action = app(ImportVillageOfficials::class);
        $result = $action->handle($operator, $uploaded, $village->id);

        $this->assertEquals(2, $result['imported']);
        $this->assertEmpty($result['errors']);

        $this->assertDatabaseHas('village_official_assignments', [
            'village_id' => $village->id,
            'resident_id' => $resident->id,
            'source_type' => 'RESIDENT',
            'status' => 'ACTIVE',
        ]);

        $this->assertDatabaseHas('village_official_assignments', [
            'village_id' => $village->id,
            'official_name' => 'Baharuddin External',
            'source_type' => 'EXTERNAL',
            'status' => 'ACTIVE',
        ]);

        @unlink($tempFile);
    }

    public function test_livewire_administrative_regions_import_modal_works(): void
    {
        $operator = $this->activate('operator_desa');

        Livewire::test(AdministrativeRegions::class)
            ->call('openImportModal')
            ->assertSet('importModalOpen', true)
            ->call('closeImportModal')
            ->assertSet('importModalOpen', false);
    }

    public function test_livewire_village_officials_import_modal_works(): void
    {
        $operator = $this->activate('operator_desa');

        Livewire::test(VillageOfficials::class, ['mode' => 'register'])
            ->call('openImportModal')
            ->assertSet('importModalOpen', true)
            ->call('closeImportModal')
            ->assertSet('importModalOpen', false);
    }

    public function test_can_download_village_profile_template(): void
    {
        $operator = $this->activate('operator_desa');

        $response = $this->get(route('village-profile.import-template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_import_village_profile_from_excel_updates_profile_version(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'parameter');
        $sheet->setCellValue('B1', 'nilai');

        $sheet->setCellValue('A2', 'alamat_kantor');
        $sheet->setCellValue('B2', 'Jl. Jenderal Sudirman No. 99, Topoyo');

        $sheet->setCellValue('A3', 'telepon');
        $sheet->setCellValue('B3', '082199887766');

        $sheet->setCellValue('A4', 'email');
        $sheet->setCellValue('B4', 'desa.topoyo.update@mamujutengahkab.go.id');

        $sheet->setCellValue('A5', 'visi');
        $sheet->setCellValue('B5', 'Menjadi Desa Percontohan Modern Berbasis Digital');

        $sheet->setCellValue('A6', 'misi');
        $sheet->setCellValue('B6', '1. Digitalisasi pelayanan; 2. Peningkatan ekonomi warga');

        $sheet->setCellValue('A7', 'latitude_kantor');
        $sheet->setCellValue('B7', '-2.0558123');

        $sheet->setCellValue('A8', 'longitude_kantor');
        $sheet->setCellValue('B8', '119.2941542');

        $tempFile = tempnam(sys_get_temp_dir(), 'prof_imp_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        $uploaded = new UploadedFile($tempFile, 'profile_test.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importer = app(\App\Actions\ImportVillageProfile::class);
        $result = $importer->handle($operator, $uploaded, $village->id);

        $this->assertEquals($village->name, $result['village_name']);
        $this->assertGreaterThanOrEqual(6, $result['fields_updated']);

        $this->assertDatabaseHas('village_profile_versions', [
            'village_id' => $village->id,
            'is_current' => true,
            'office_address' => 'Jl. Jenderal Sudirman No. 99, Topoyo',
            'phone' => '082199887766',
            'email' => 'desa.topoyo.update@mamujutengahkab.go.id',
            'vision' => 'Menjadi Desa Percontohan Modern Berbasis Digital',
        ]);

        @unlink($tempFile);
    }

    public function test_can_verify_village_regulation_publicly(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);

        $regulation = \App\Models\VillageRegulation::create([
            'village_id' => $village->id,
            'regulation_type' => 'VILLAGE_REGULATION',
            'regulation_number' => 'PERDES/01/2026',
            'stipulated_at' => '2026-02-15',
            'title' => 'Peraturan Desa Tentang Pelestarian Hutan Desa',
            'summary' => 'Menetapkan kawasan hutan lindung desa dan larangan perusakan.',
            'village_gazette_number' => '01',
            'created_by' => $operator->id,
        ]);

        $response = $this->get(route('public-services.verify-letter', $regulation->uid));

        $response->assertOk();
        $response->assertSee('PERDES/01/2026');
        $response->assertSee('Peraturan Desa Tentang Pelestarian Hutan Desa');
        $response->assertSee('Surat Resmi Terverifikasi');
    }

    public function test_can_verify_village_head_decision_publicly(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);

        $decision = \App\Models\VillageHeadDecision::create([
            'village_id' => $village->id,
            'decision_number' => 'SK/05/2026',
            'decision_at' => '2026-03-01',
            'title' => 'Keputusan Kepala Desa Tentang Pembentukan Tim Tanggap Darurat',
            'summary' => 'Menetapkan susunan personil satgas siaga bencana tingkat desa.',
            'created_by' => $operator->id,
        ]);

        $response = $this->get(route('public-services.verify-letter', $decision->uid));

        $response->assertOk();
        $response->assertSee('SK/05/2026');
        $response->assertSee('Keputusan Kepala Desa Tentang Pembentukan Tim Tanggap Darurat');
        $response->assertSee('Surat Resmi Terverifikasi');
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => in_array($username, ['super_admin', 'admin_kabupaten', 'admin_kecamatan'], true) ? str_replace('_', '-', $username) : 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
