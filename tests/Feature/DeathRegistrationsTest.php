<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\DeathRegistrations;
use App\Models\DeathRegistration;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DeathRegistrationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_death_application_uses_the_canonical_public_service_menu_with_lazy_resident_search(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        $this->assertTrue(Schema::hasTable('death_registrations'));

        Livewire::test(Dashboard::class)
            ->assertSee('Pelayanan Publik')
            ->assertDontSee('Pengajuan Surat Kematian')
            ->call('showPage', 'public_service_deaths')
            ->assertSet('activePage', 'public_service_deaths')
            ->assertSee('Buat Pengajuan');

        Livewire::test(DeathRegistrations::class)
            ->call('openCreate')
            ->assertDontSee($resident->nik)
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->assertSee($resident->full_name)
            ->call('selectResident', $resident->id)
            ->assertSet('deathForm.resident_id', (string) $resident->id);
    }

    public function test_required_validation_messages_are_displayed_in_indonesian(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(DeathRegistrations::class)
            ->call('openCreate')
            ->call('save')
            ->assertHasErrors([
                'deathForm.resident_id',
                'deathForm.death_date',
                'deathForm.death_place',
                'deathForm.death_cause',
            ])
            ->assertSee('penduduk wajib diisi.')
            ->assertSee('tanggal meninggal wajib diisi.')
            ->assertDontSee('The penduduk field is required.');
    }

    public function test_operator_can_submit_and_reviewer_can_issue_death_letter_without_changing_resident_status(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(DeathRegistrations::class)
            ->call('openCreate')
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->call('selectResident', $resident->id)
            ->set('deathForm.death_date', '2026-07-17')
            ->set('deathForm.death_time', '06:30')
            ->set('deathForm.death_place', 'Rumah Kediaman')
            ->set('deathForm.cause_category', 'ILLNESS')
            ->set('deathForm.death_cause', 'Sakit yang telah lama diderita')
            ->set('deathForm.certifier_name', 'Dokter Puskesmas')
            ->set('deathForm.reporter_name', 'Keluarga Pelapor')
            ->set('deathForm.reporter_nik', '7306010202920008')
            ->set('deathForm.reporter_relationship', 'FAMILY')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee($resident->full_name)
            ->assertSee('Menunggu');

        $registration = DeathRegistration::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('PENDING', $registration->status);
        $this->get(route('death-registrations.print', $registration->uid))->assertNotFound();

        $this->actingAs($reviewer);
        Livewire::test(DeathRegistrations::class)
            ->call('openReview', $registration->uid)
            ->assertSee('status penduduk otomatis diperbarui menjadi Meninggal Dunia')
            ->set('approvalReason', 'Keterangan kematian memerlukan persetujuan Kepala Desa.')
            ->call('verifyAndForward')
            ->assertHasNoErrors()
            ->assertSee('Menunggu Tanda Tangan');

        $registration->refresh();
        $this->assertSame('VERIFIED', $registration->status);
        $this->assertSame('ALIVE', $resident->fresh()->life_status);
        $this->get(route('death-registrations.print', $registration->uid))->assertNotFound();

        $this->actingAs($head);
        Livewire::test(DeathRegistrations::class)
            ->call('openReview', $registration->uid)
            ->assertSee('Verifikasi selesai:')
            ->call('approve')
            ->assertHasNoErrors()
            ->assertSee('Siap dicetak');

        $registration->refresh();
        $this->assertSame('APPROVED', $registration->status);
        $this->assertSame($head->id, $registration->approved_by);
        $this->assertSame('DECEASED', $resident->fresh()->life_status);
        $this->assertFalse($resident->fresh()->trashed());

        // Data penduduk berpindah dari tab Data Aktif ke tab Meninggal (tidak hilang)
        $this->actingAs($operator);
        Livewire::test(\App\Livewire\PopulationResidents::class)
            ->set('mode', 'active')
            ->assertDontSee($resident->full_name)
            ->set('mode', 'deceased')
            ->assertSee($resident->full_name)
            ->assertSee('Meninggal');

        $this->assertPdfResponse(
            $this->get(route('death-registrations.print', $registration->uid)),
            "surat-keterangan-kematian-{$registration->uid}.pdf",
        );
    }

    public function test_rejected_death_application_can_be_corrected_and_resubmitted(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $registration = DeathRegistration::query()->create([
            'registration_number' => 'KMT-20260717-TEST01',
            'resident_id' => $resident->id,
            'family_card_id' => $resident->familyCard?->id,
            'death_date' => '2026-07-17',
            'death_place' => 'Rumah',
            'cause_category' => 'ILLNESS',
            'death_cause' => 'Data penyebab belum lengkap',
            'reporter_name' => 'Pelapor',
            'reporter_relationship' => 'FAMILY',
            'status' => 'PENDING',
            'submitted_by' => $operator->id,
        ]);

        $this->actingAs($reviewer);
        Livewire::test(DeathRegistrations::class)
            ->call('openReview', $registration->uid)
            ->set('reviewNote', 'Penyebab kematian perlu dilengkapi.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->actingAs($operator);
        Livewire::test(DeathRegistrations::class)
            ->call('openEdit', $registration->uid)
            ->set('deathForm.death_cause', 'Komplikasi penyakit berdasarkan keterangan keluarga')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('death_registrations', [
            'id' => $registration->id,
            'death_cause' => 'Komplikasi penyakit berdasarkan keterangan keluarga',
            'status' => 'PENDING',
        ]);
    }

    public function test_reporter_is_selected_from_residents_and_auto_fills_identity(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $deceased = Resident::query()->firstOrFail();
        $reporter = Resident::query()->create([
            'nik' => '7312020202920003',
            'family_card_number' => $deceased->family_card_number,
            'full_name' => 'Warga Pelapor Desa',
            'gender' => 'FEMALE',
            'blood_type' => 'A',
            'birth_place' => 'Topoyo',
            'birth_date' => '1995-05-05',
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Karyawan',
            'education' => 'BACHELOR',
            'has_disability' => false,
            'current_address' => 'Dusun Jampu',
            'village_id' => $deceased->village_id,
            'hamlet_id' => $deceased->hamlet_id,
            'neighborhood_unit_id' => $deceased->neighborhood_unit_id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'father_name' => 'Bapak Contoh',
            'mother_name' => 'Ibu Contoh',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);
        $this->actingAs($operator);

        Livewire::test(DeathRegistrations::class)
            ->call('openCreate')
            ->set('residentSearch', substr($deceased->nik, 0, 6))
            ->call('selectResident', $deceased->id)
            ->set('reporterSearch', substr($reporter->nik, 0, 6))
            ->assertSee($reporter->full_name)
            ->call('selectReporter', $reporter->id)
            ->assertSet('deathForm.reporter_resident_id', (string) $reporter->id)
            ->assertSet('deathForm.reporter_name', $reporter->full_name)
            ->assertSet('deathForm.reporter_nik', $reporter->nik)
            ->assertSet('deathForm.reporter_source', 'RESIDENT')
            ->set('deathForm.death_date', '2026-07-17')
            ->set('deathForm.death_place', 'Rumah Duka')
            ->set('deathForm.death_cause', 'Sakit usia lanjut')
            ->set('deathForm.cause_category', 'OLD_AGE')
            ->set('deathForm.reporter_relationship', 'FAMILY')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('death_registrations', [
            'resident_id' => $deceased->id,
            'reporter_resident_id' => $reporter->id,
            'reporter_name' => $reporter->full_name,
            'reporter_nik' => $reporter->nik,
            'reporter_source' => 'RESIDENT',
        ]);
    }

    public function test_approving_death_cert_outgoing_letter_marks_resident_deceased_and_deactivates_user(): void
    {
        $operator = User::query()->where('username', 'operator_pelayanan')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail();
        $resident = $citizen->resident;
        $this->assertNotNull($resident);
        $this->assertSame('ALIVE', $resident->life_status);
        $this->assertTrue((bool) $citizen->is_active);

        $this->actingAs($operator)->withSession(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_pelayanan']);
        Livewire::test(\App\Livewire\PublicServices::class)
            ->call('openOrderModal', 'DEATH_CERT')
            ->call('selectOrderResident', $resident->id)
            ->set('orderPurpose', 'Pengurusan administrasi kematian dan ahli waris')
            ->call('submitOrder')
            ->assertHasNoErrors();

        $letter = \App\Models\OutgoingLetter::query()
            ->where('village_id', $operator->scope_id)
            ->where('letter_type', 'DEATH_CERT')
            ->where('resident_id', $resident->id)
            ->latest('id')
            ->firstOrFail();

        Livewire::test(\App\Livewire\PublicServices::class)
            ->call('respondOrder', $letter->uid)
            ->assertHasNoErrors();

        // Sebelum ditandatangani Kepala Desa, status masih ALIVE
        $this->assertSame('ALIVE', $resident->fresh()->life_status);

        $this->actingAs($head)->withSession(['smart_village_role' => 'village', 'smart_village_role_code' => 'kepala_desa']);
        Livewire::test(\App\Livewire\PublicServices::class)
            ->call('approveOrder', $letter->uid)
            ->assertHasNoErrors();

        // Begitu disetujui & ditandatangani Kepala Desa, langsung DECEASED dan akun warga dinonaktifkan
        $this->assertSame('DECEASED', $resident->fresh()->life_status);
        $this->assertFalse($resident->fresh()->trashed());
        $this->assertFalse((bool) $citizen->fresh()->is_active);
    }
}
