<?php

namespace Tests\Feature;

use App\Actions\ManagePopulationChange;
use App\Livewire\Dashboard;
use App\Livewire\PopulationResidents;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\PopulationData;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationResidentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(TestCitizenSeeder::class);
    }

    public function test_population_schema_and_internal_contract_use_english_names(): void
    {
        $this->assertTrue(Schema::hasTable('residents'));
        $this->assertFalse(Schema::hasTable('masyarakat'));
        $this->assertTrue(Schema::hasColumns('residents', [
            'family_card_number', 'full_name', 'gender', 'birth_date', 'religion',
            'family_relationship', 'current_address', 'verification_status',
        ]));
        $this->assertTrue(Schema::hasColumns('population_change_requests', [
            'resident_id', 'before_payload', 'proposed_payload', 'source_type',
        ]));
        $this->assertNotContains('nama_lengkap', PopulationData::FIELDS);
        $this->assertContains('full_name', PopulationData::FIELDS);
    }

    public function test_operator_can_submit_a_valid_resident_for_verification(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->assertSee('Data Penduduk')
            ->assertSee('Tambah Penduduk')
            ->call('openCreate')
            ->set('populationForm.nik', '7306010202900002')
            ->set('populationForm.family_card_number', '7306010202900000')
            ->set('populationForm.full_name', 'Penduduk Baru')
            ->set('populationForm.gender', 'FEMALE')
            ->set('populationForm.birth_place', 'Gowa')
            ->set('populationForm.birth_date', '1992-02-02')
            ->set('populationForm.religion', 'ISLAM')
            ->set('populationForm.marital_status', 'SINGLE')
            ->set('populationForm.occupation', 'Guru')
            ->set('populationForm.education', 'BACHELOR')
            ->set('populationForm.current_address', 'Dusun Katangka')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('mode', 'pending')
            ->assertSee('Penduduk Baru');

        $resident = Resident::query()->where('nik', '7306010202900002')->firstOrFail();
        $this->assertSame('PENDING', $resident->verification_status);
        $this->assertSame('FEMALE', $resident->gender);
        $this->assertDatabaseHas('population_change_requests', [
            'resident_id' => $resident->id,
            'type' => 'CREATE',
            'status' => 'PENDING',
            'source_type' => 'MANUAL',
        ]);
    }

    public function test_population_page_is_integrated_into_the_existing_dashboard_navigation(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_name' => $operator->name,
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Data Penduduk')
            ->call('showPage', 'population_residents')
            ->assertSet('activePage', 'population_residents')
            ->assertSee('Penduduk Terverifikasi')
            ->assertSee('Data Aktif');
    }

    public function test_population_address_uses_complete_region_hierarchy(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $village = Village::query()->with('district.regency.province')->findOrFail($operator->scope_id);
        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->call('openCreate')
            ->assertSet('addressProvinceId', (string) $village->district->regency->province_id)
            ->assertSet('addressRegencyId', (string) $village->district->regency_id)
            ->assertSet('addressDistrictId', (string) $village->district_id)
            ->assertSet('populationForm.village_id', $village->id)
            ->assertSee('Provinsi')
            ->assertSee('Kabupaten/Kota')
            ->assertSee('Kecamatan')
            ->assertSee('Desa/Kelurahan');
    }

    public function test_operator_can_open_resident_detail_with_casted_dates(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->call('openDetail', $resident->uid)
            ->assertSet('detailUid', $resident->uid)
            ->assertSee('Detail Penduduk')
            ->assertSee($resident->birth_date->format('d/m/Y'))
            ->assertSee('SULAWESI SELATAN');
    }

    public function test_verified_resident_edit_uses_change_request_wording(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->call('openEdit', $resident->uid)
            ->assertSee('Perubahan memerlukan persetujuan')
            ->assertSee('Ajukan Perubahan')
            ->assertDontSee('Ajukan Verifikasi');
    }

    public function test_update_keeps_official_data_until_kasi_approves_it(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $payload = PopulationData::fromModel($resident);
        $payload['full_name'] = 'Nama Setelah Verifikasi';

        $request = app(ManagePopulationChange::class)->update($operator, $resident, $payload);
        $this->assertSame('Penduduk Contoh Jampu', $resident->fresh()->full_name);

        $this->actingAs($reviewer);
        Livewire::test(PopulationResidents::class)
            ->set('mode', 'pending')
            ->assertSee('Penduduk Contoh Jampu')
            ->call('openReview', $request->uid)
            ->assertSee('Data Saat Ini')
            ->assertSee('Nama Setelah Verifikasi')
            ->call('approveReview')
            ->assertHasNoErrors();

        $this->assertSame('Nama Setelah Verifikasi', $resident->fresh()->full_name);
        $this->assertSame('APPROVED', $request->fresh()->status);
        $this->assertSame($reviewer->id, $resident->fresh()->verified_by);
    }

    public function test_form_update_shows_old_and_proposed_values_to_reviewer(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();

        $this->actingAs($operator);
        Livewire::test(PopulationResidents::class)
            ->call('openEdit', $resident->uid)
            ->set('populationForm.occupation', 'Analis Data Desa')
            ->call('save')
            ->assertHasNoErrors();

        $request = PopulationChangeRequest::query()
            ->where('resident_id', $resident->id)
            ->where('type', 'UPDATE')
            ->where('status', 'PENDING')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($reviewer);
        Livewire::test(PopulationResidents::class)
            ->call('openReview', $request->uid)
            ->assertSee('Data Saat Ini')
            ->assertSee('Pekerjaan')
            ->assertSee('Wiraswasta')
            ->assertSee('Analis Data Desa')
            ->assertDontSee('Tidak ditemukan perbedaan data');
    }

    public function test_unchanged_verified_data_cannot_be_submitted_for_review(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->call('openEdit', $resident->uid)
            ->call('save')
            ->assertHasErrors(['populationForm']);

        $this->assertDatabaseMissing('population_change_requests', [
            'resident_id' => $resident->id,
            'type' => 'UPDATE',
            'status' => 'PENDING',
        ]);
    }

    public function test_rejection_preserves_official_data_and_requires_a_note(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $payload = PopulationData::fromModel($resident);
        $payload['occupation'] = 'Pekerjaan Usulan';
        $request = app(ManagePopulationChange::class)->update($operator, $resident, $payload);

        $this->actingAs($reviewer);
        Livewire::test(PopulationResidents::class)
            ->call('openReview', $request->uid)
            ->call('rejectReview')
            ->assertHasErrors(['reviewNote'])
            ->set('reviewNote', 'Dokumen pendukung belum sesuai.')
            ->call('rejectReview')
            ->assertHasNoErrors();

        $this->assertSame('Wiraswasta', $resident->fresh()->occupation);
        $this->assertSame('REJECTED', $request->fresh()->status);
        $this->assertSame('Dokumen pendukung belum sesuai.', $request->fresh()->review_note);
    }

    public function test_archive_needs_approval_and_deactivates_the_linked_citizen_account(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail();
        $resident = Resident::query()->findOrFail($citizen->resident_id);

        $this->actingAs($operator);
        Livewire::test(PopulationResidents::class)
            ->call('requestArchive', $resident->uid)
            ->assertHasNoErrors()
            ->assertSet('mode', 'pending');

        $request = PopulationChangeRequest::query()
            ->where('resident_id', $resident->id)
            ->where('type', 'ARCHIVE')
            ->firstOrFail();
        $this->assertNull($resident->fresh()->deleted_at);

        app(ManagePopulationChange::class)->approve($reviewer, $request);

        $this->assertNotNull(Resident::withTrashed()->findOrFail($resident->id)->deleted_at);
        $this->assertFalse($citizen->fresh()->is_active);
        $this->assertSame('APPROVED', $request->fresh()->status);
    }

    public function test_role_permissions_and_village_scope_are_enforced_server_side(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $otherVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();

        Resident::query()->create([
            'nik' => '9999999999999999',
            'family_card_number' => '9999999999999990',
            'full_name' => 'Penduduk Luar Wilayah',
            'gender' => 'MALE',
            'birth_place' => 'Makassar',
            'birth_date' => '1980-01-01',
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'MARRIED',
            'family_relationship' => 'HEAD',
            'occupation' => 'Petani',
            'education' => 'ELEMENTARY',
            'current_address' => 'Luar wilayah',
            'village_id' => $otherVillage->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);

        $this->actingAs($operator);
        Livewire::test(PopulationResidents::class)
            ->set('search', 'Penduduk Luar Wilayah')
            ->assertDontSee('9999999999999999');

        $this->actingAs($head);
        Livewire::test(PopulationResidents::class)
            ->assertSee('Data Penduduk')
            ->assertDontSee('Tambah Penduduk')
            ->call('openCreate')
            ->assertForbidden();
    }
}
