<?php

namespace Tests\Feature;

use App\Actions\ManagePopulationChange;
use App\Livewire\Dashboard;
use App\Livewire\PopulationResidents;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\ResidentHealthMeasurement;
use App\Models\User;
use App\Models\Village;
use App\Support\PopulationData;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
            ->assertSee('Terverifikasi Desa')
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
        $familyCardUrl = route('dashboard', [
            'page' => 'population_family_cards',
            'family-search' => $resident->family_card_number,
        ]);
        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->assertDontSee($familyCardUrl)
            ->assertDontSee($resident->family_card_number);

        Livewire::test(PopulationResidents::class)
            ->call('openDetail', $resident->uid)
            ->assertSet('detailUid', $resident->uid)
            ->assertSet('detailTab', 'summary')
            ->assertSee('Profil Penduduk')
            ->assertSee('Kembali ke Data Penduduk')
            ->assertSee($familyCardUrl)
            ->assertSee('Ringkasan')
            ->assertSee('Identitas &amp; Biodata', false)
            ->assertSee('Keluarga')
            ->assertSee('Alamat')
            ->assertSee('Dokumen')
            ->assertSee('Riwayat')
            ->assertSee($resident->birth_date->format('d/m/Y'))
            ->call('selectDetailTab', 'family')
            ->assertSet('detailTab', 'family')
            ->assertSee('Data Keluarga')
            ->assertSee('Anggota Keluarga dalam KK')
            ->call('selectDetailTab', 'address')
            ->assertSet('detailTab', 'address')
            ->assertSee('SULAWESI SELATAN')
            ->call('selectDetailTab', 'documents')
            ->assertSet('detailTab', 'documents')
            ->assertSee('Dokumen Penduduk')
            ->assertSee('Lihat Detail')
            ->assertSee('Detail Dokumen Penduduk')
            ->call('closeDetail')
            ->assertSet('detailUid', null)
            ->assertSet('detailTab', 'summary')
            ->assertSee('Terverifikasi Desa');
    }

    public function test_family_tab_displays_all_verified_family_members_in_order(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $head = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $kk = '7312020101909999';

        $head->update([
            'family_card_number' => $kk,
            'family_relationship' => 'HEAD',
            'full_name' => 'Kepala Keluarga Uji',
        ]);

        $wife = $head->replicate(['uid']);
        $wife->nik = '7312020101909002';
        $wife->full_name = 'Istri Uji';
        $wife->gender = 'FEMALE';
        $wife->family_relationship = 'WIFE';
        $wife->birth_date = '1992-05-10';
        $wife->save();

        $child = $head->replicate(['uid']);
        $child->nik = '7312020101909003';
        $child->full_name = 'Anak Uji';
        $child->gender = 'MALE';
        $child->family_relationship = 'CHILD';
        $child->birth_date = '2015-08-17';
        $child->save();

        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->call('openDetail', $child->uid)
            ->call('selectDetailTab', 'family')
            ->assertSet('detailTab', 'family')
            ->assertSeeInOrder([
                'Anggota Keluarga dalam KK',
                'Kepala Keluarga Uji',
                'Kepala Keluarga',
                'Istri Uji',
                'Istri',
                'Anak Uji',
                'Anak',
            ]);
    }

    public function test_operator_can_record_resident_height_and_weight_history(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($operator);

        $this->assertTrue(Schema::hasTable('resident_health_measurements'));

        Livewire::test(PopulationResidents::class)
            ->call('openDetail', $resident->uid)
            ->call('selectDetailTab', 'health')
            ->assertSet('detailTab', 'health')
            ->assertSee('Belum ada pengukuran kesehatan')
            ->call('openHealthForm')
            ->set('healthForm.measured_at', today()->format('Y-m-d'))
            ->set('healthForm.height_cm', '170.0')
            ->set('healthForm.weight_kg', '65.0')
            ->set('healthForm.notes', 'Pengukuran Posyandu Desa')
            ->call('saveHealthMeasurement')
            ->assertHasNoErrors()
            ->assertSet('detailTab', 'health')
            ->assertSee('Pengukuran tinggi dan berat badan berhasil disimpan')
            ->assertSee('170,0')
            ->assertSee('65,0')
            ->assertSee('Indikator umum')
            ->assertSee('Pengukuran Posyandu Desa');

        $measurement = ResidentHealthMeasurement::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('170.0', $measurement->height_cm);
        $this->assertSame('65.0', $measurement->weight_kg);
        $this->assertSame(22.5, $measurement->bmi());
        $this->assertSame($operator->id, $measurement->created_by);
    }

    public function test_resident_detail_and_active_tab_are_restored_from_the_url(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($operator);

        Livewire::withQueryParams([
            'resident' => $resident->uid,
            'resident-tab' => 'health',
        ])->test(PopulationResidents::class)
            ->assertSet('detailUid', $resident->uid)
            ->assertSet('detailTab', 'health')
            ->assertSee('Profil Penduduk')
            ->assertSee('Pengukuran Kesehatan')
            ->assertDontSee('Menunggu Verifikasi');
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

    public function test_photo_only_change_can_be_submitted_and_requires_approval(): void
    {
        Storage::fake('local');
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        Storage::disk('local')->put('population/foto-lama.jpg', 'foto lama');
        $resident->update(['photo_path' => 'population/foto-lama.jpg']);

        $this->actingAs($operator);
        Livewire::test(PopulationResidents::class)
            ->call('openEdit', $resident->uid)
            ->set('photo', UploadedFile::fake()->image('foto-baru.jpg', 300, 400))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Perubahan data diajukan untuk verifikasi Kasi Pemerintahan.');

        $request = PopulationChangeRequest::query()
            ->where('resident_id', $resident->id)
            ->where('type', 'UPDATE')
            ->where('status', 'PENDING')
            ->latest('id')
            ->firstOrFail();
        $proposedPhoto = $request->proposed_payload['photo_path'];

        $this->assertSame('population/foto-lama.jpg', $resident->fresh()->photo_path);
        $this->assertNotSame('population/foto-lama.jpg', $proposedPhoto);
        Storage::disk('local')->assertExists($proposedPhoto);

        $this->actingAs($reviewer);
        Livewire::test(PopulationResidents::class)
            ->call('openReview', $request->uid)
            ->assertSee('Foto')
            ->assertSee('Foto penduduk saat ini')
            ->assertSee('Foto penduduk yang diusulkan')
            ->call('approveReview')
            ->assertHasNoErrors();

        $this->assertSame($proposedPhoto, $resident->fresh()->photo_path);
        Storage::disk('local')->assertExists($proposedPhoto);
        Storage::disk('local')->assertMissing('population/foto-lama.jpg');
    }

    public function test_reviewer_can_record_manual_dukcapil_result_without_overwriting_village_verification(): void
    {
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $this->actingAs($reviewer);

        Livewire::test(PopulationResidents::class)
            ->call('openDetail', $resident->uid)
            ->assertSee('Terverifikasi Desa')
            ->assertSee('Belum diperiksa')
            ->call('openExternalVerification')
            ->set('externalVerificationStatus', 'MATCHED')
            ->set('externalVerificationReference', 'DUKCAPIL-MANUAL-001')
            ->set('externalVerificationNotes', 'Identitas sesuai dokumen resmi.')
            ->call('saveExternalVerification')
            ->assertHasNoErrors()
            ->assertSee('Sesuai');

        $this->assertSame('VERIFIED', $resident->fresh()->verification_status);
        $this->assertDatabaseHas('population_external_verifications', [
            'subject_type' => Resident::class,
            'subject_id' => $resident->id,
            'status' => 'MATCHED',
            'external_reference' => 'DUKCAPIL-MANUAL-001',
            'verified_by' => $reviewer->id,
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

    public function test_resident_bpjs_and_chronic_disease_are_displayed_and_filtered(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();
        $resident->update([
            'bpjs_number' => '0001234567890',
            'bpjs_status' => 'PBI',
            'chronic_disease' => 'Hipertensi Primer',
            'healthcare_facility' => 'Puskesmas Topoyo',
        ]);

        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->assertDontSee('Kesehatan & BPJS', false)
            ->assertDontSee('Semua BPJS')
            ->assertDontSee('Semua kondisi')
            ->call('openDetail', $resident->uid)
            ->assertSee('Kesehatan & Jaminan Sosial (BPJS)', false)
            ->assertSee('0001234567890')
            ->assertSee('Hipertensi Primer')
            ->assertSee('Puskesmas Topoyo');
    }

    public function test_approving_outgoing_movement_updates_resident_status_to_moved_and_shows_in_moved_tab(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $kepalaDesa = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();

        $movement = \App\Models\MovementRegistration::query()->create([
            'registration_number' => 'MOV-TEST-001',
            'movement_type' => 'OUTGOING',
            'resident_id' => $resident->id,
            'nik' => $resident->nik,
            'family_card_number' => $resident->family_card_number,
            'full_name' => $resident->full_name,
            'gender' => $resident->gender,
            'citizenship' => $resident->citizenship,
            'family_relationship' => $resident->family_relationship,
            'birth_place' => $resident->birth_place,
            'birth_date' => $resident->birth_date,
            'religion' => $resident->religion,
            'marital_status' => $resident->marital_status,
            'origin_village_id' => $resident->village_id,
            'origin_address' => $resident->current_address,
            'destination_village_id' => \App\Models\Village::query()->whereKeyNot($resident->village_id)->value('id'),
            'destination_address' => 'Jl. Merdeka No. 10 Makassar',
            'movement_date' => now()->toDateString(),
            'movement_reason' => 'Pekerjaan',
            'reporter_name' => $resident->full_name,
            'reporter_relationship' => 'SELF',
            'status' => 'VERIFIED',
            'approval_required' => true,
            'submitted_by' => $operator->id,
        ]);

        app(\App\Actions\ManageMovementRegistration::class)->approve($kepalaDesa, $movement);

        $this->assertSame('MOVED', $resident->fresh()->resident_status);

        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->assertSet('mode', 'active')
            ->assertDontSee($resident->full_name)
            ->set('mode', 'moved')
            ->assertSee($resident->full_name)
            ->assertSee('Pindah');
    }

    public function test_operator_must_provide_reason_and_note_when_archiving_resident(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $kasi = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->where('nik', '7312020101900001')->firstOrFail();

        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->call('openArchiveModal', $resident->uid)
            ->assertSet('archiveModalOpen', true)
            ->call('submitArchive')
            ->assertHasErrors(['archiveReason', 'archiveNote'])
            ->set('archiveReason', 'MOVED')
            ->set('archiveNote', 'Penduduk sudah pindah domisili ke luar daerah.')
            ->call('submitArchive')
            ->assertHasNoErrors()
            ->assertSet('archiveModalOpen', false);

        $request = PopulationChangeRequest::query()
            ->where('resident_id', $resident->id)
            ->where('type', 'ARCHIVE')
            ->latest()
            ->firstOrFail();

        app(\App\Actions\ManagePopulationChange::class)->approve($kasi, $request);

        $archived = Resident::withTrashed()->findOrFail($resident->id);
        $this->assertTrue($archived->trashed());
        $this->assertSame('MOVED', $archived->archive_reason);
        $this->assertSame('Penduduk sudah pindah domisili ke luar daerah.', $archived->archive_note);

        Livewire::test(PopulationResidents::class)
            ->set('mode', 'archived')
            ->assertSee($resident->full_name)
            ->assertSee('Pindah Keluar')
            ->assertSee('Penduduk sudah pindah domisili ke luar daerah.');
    }

    public function test_typed_location_filters_adapt_to_scope_level(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->whereNotNull('hamlet_id')
            ->with('hamlet', 'village.district')
            ->firstOrFail();

        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->assertSee('Filter dusun...')
            ->assertDontSee('Semua dusun')
            ->assertDontSee('Ketik Kecamatan...')
            ->set('hamletSearch', $resident->hamlet->name)
            ->assertSee($resident->full_name)
            ->set('hamletSearch', 'Dusun Tidak Ada XYZ')
            ->assertDontSee($resident->full_name);

        $regencyAdmin = User::query()->where('username', 'admin_kabupaten')->firstOrFail();
        $this->actingAs($regencyAdmin);

        Livewire::test(PopulationResidents::class)
            ->assertSee('Ketik Kecamatan...')
            ->assertSee('Ketik Desa/Kelurahan...')
            ->assertSee('Filter dusun...')
            ->assertDontSee('Ketik Provinsi...')
            ->set('regionSearch.district', $resident->village->district->name)
            ->assertSee($resident->full_name)
            ->set('regionSearch.district', 'Kecamatan Tidak Ada XYZ')
            ->assertDontSee($resident->full_name);
    }

    public function test_can_search_mateng_parents_or_fallback_to_manual_with_nik(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $father = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        $this->actingAs($operator);

        Livewire::test(PopulationResidents::class)
            ->call('openCreate')
            ->set('fatherSearch', mb_substr($father->full_name, 0, 5))
            ->assertSee($father->full_name)
            ->call('selectFatherResident', $father->id)
            ->assertSet('fatherResidentId', $father->id)
            ->assertSet('populationForm.father_name', $father->full_name)
            ->assertSet('populationForm.father_nik', $father->nik)
            ->set('motherIsManual', true)
            ->set('populationForm.mother_name', 'Siti Luar Daerah')
            ->set('populationForm.mother_nik', '7371015501800001')
            ->assertSet('populationForm.mother_name', 'Siti Luar Daerah')
            ->assertSet('populationForm.mother_nik', '7371015501800001');
    }
}
