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
            ->assertSee('Kolom penduduk wajib diisi.')
            ->assertSee('Kolom tanggal meninggal wajib diisi.')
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
            ->assertSee('Status penduduk dan Akta Kematian tidak diubah otomatis')
            ->set('approvalReason', 'Keterangan kematian memerlukan persetujuan Kepala Desa.')
            ->call('verifyAndForward')
            ->assertHasNoErrors()
            ->assertSee('Menunggu Kepala Desa');

        $registration->refresh();
        $this->assertSame('VERIFIED', $registration->status);
        $this->get(route('death-registrations.print', $registration->uid))->assertNotFound();

        $this->actingAs($head);
        Livewire::test(DeathRegistrations::class)
            ->call('openReview', $registration->uid)
            ->assertSee('Keterangan kematian memerlukan persetujuan Kepala Desa')
            ->call('approve')
            ->assertHasNoErrors()
            ->assertSee('Surat siap');

        $registration->refresh();
        $this->assertSame('APPROVED', $registration->status);
        $this->assertSame($head->id, $registration->approved_by);
        $this->assertSame('ALIVE', $resident->fresh()->life_status);
        $this->assertFalse($resident->fresh()->trashed());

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
}
