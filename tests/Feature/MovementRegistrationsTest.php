<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\MovementRegistrations;
use App\Models\MovementRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MovementRegistrationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_movement_is_a_population_submodule_with_lazy_resident_and_village_search(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $destination = Village::query()->whereKeyNot($resident->village_id)->where('name', '!=', $resident->village->name)->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        $this->assertTrue(Schema::hasTable('movement_registrations'));
        Livewire::test(Dashboard::class)
            ->assertSee('Pindah Datang')
            ->call('showPage', 'population_movements')
            ->assertSet('activePage', 'population_movements')
            ->assertSee('Pindah Keluar');

        Livewire::test(MovementRegistrations::class)
            ->call('openCreate', 'DEPARTURE')
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->assertSee($resident->full_name)
            ->call('selectResident', $resident->id)
            ->assertSet('movementForm.resident_id', (string) $resident->id)
            ->set('destinationVillageSearch', $destination->name)
            ->assertSee($destination->name)
            ->call('selectDestinationVillage', $destination->id)
            ->assertSet('movementForm.destination_village_id', (string) $destination->id);
    }

    public function test_operator_can_submit_departure_and_reviewer_can_issue_letter_without_mutating_resident(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $destination = Village::query()->whereKeyNot($resident->village_id)->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(MovementRegistrations::class)
            ->call('openCreate', 'DEPARTURE')
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->call('selectResident', $resident->id)
            ->set('destinationVillageSearch', $destination->name)
            ->call('selectDestinationVillage', $destination->id)
            ->set('movementForm.destination_address', 'Jalan Tujuan Nomor 10')
            ->set('movementForm.movement_date', '2026-07-20')
            ->set('movementForm.movement_reason', 'Pekerjaan')
            ->set('movementForm.reporter_nik', $resident->nik)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee($resident->full_name)
            ->assertSee('Menunggu');

        $registration = MovementRegistration::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('DEPARTURE', $registration->movement_type);
        $this->get(route('movement-registrations.print', $registration->uid))->assertNotFound();

        $this->actingAs($reviewer);
        Livewire::test(MovementRegistrations::class)
            ->call('openReview', $registration->uid)
            ->assertSee('tidak langsung mengubah Data Penduduk')
            ->set('approvalReason', 'Perpindahan antarwilayah memerlukan persetujuan Kepala Desa.')
            ->call('verifyAndForward')
            ->assertHasNoErrors()
            ->assertSee('Menunggu Tanda Tangan');

        $registration->refresh();
        $this->assertSame('VERIFIED', $registration->status);
        $this->get(route('movement-registrations.print', $registration->uid))->assertNotFound();

        $this->actingAs($head);
        Livewire::test(MovementRegistrations::class)
            ->call('openReview', $registration->uid)
            ->assertSee('Verifikasi selesai:')
            ->call('approve')
            ->assertHasNoErrors()
            ->assertSee('Siap dicetak');

        $registration->refresh();
        $this->assertSame('APPROVED', $registration->status);
        $this->assertSame($head->id, $registration->approved_by);
        $this->assertSame($resident->village_id, $resident->fresh()->village_id);
        $this->assertSame($resident->current_address, $resident->fresh()->current_address);
        $this->assertPdfResponse(
            $this->get(route('movement-registrations.print', $registration->uid)),
            "surat-keterangan-pindah-{$registration->uid}.pdf",
        );
    }

    public function test_arrival_can_be_submitted_manually_then_rejected_and_corrected(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $localVillage = Village::query()->findOrFail($operator->scope_id);
        $localHamlet = $localVillage->hamlets()->firstOrFail();
        $origin = Village::query()->whereKeyNot($localVillage->id)->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(MovementRegistrations::class)
            ->call('openCreate', 'ARRIVAL')
            ->assertSet('movementForm.destination_village_id', (string) $localVillage->id)
            ->set('movementForm.nik', '7371010101900005')
            ->set('movementForm.family_card_number', '7371010101900000')
            ->set('movementForm.full_name', 'Pendatang Baru')
            ->set('movementForm.gender', 'FEMALE')
            ->set('movementForm.birth_place', 'Makassar')
            ->set('movementForm.birth_date', '1990-01-01')
            ->set('movementForm.local_hamlet_id', (string) $localHamlet->id)
            ->set('originVillageSearch', $origin->name)
            ->call('selectOriginVillage', $origin->id)
            ->set('movementForm.origin_address', 'Alamat Asal Pendatang')
            ->set('movementForm.destination_address', 'Dusun Katangka')
            ->set('movementForm.movement_reason', 'Mengikuti keluarga')
            ->call('save')
            ->assertHasNoErrors();

        $registration = MovementRegistration::query()->where('nik', '7371010101900005')->firstOrFail();
        $this->assertSame('ARRIVAL', $registration->movement_type);
        $this->assertNull($registration->resident_id);

        $this->actingAs($reviewer);
        Livewire::test(MovementRegistrations::class)
            ->call('openReview', $registration->uid)
            ->set('reviewNote', 'Alamat tujuan perlu dilengkapi.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->actingAs($operator);
        Livewire::test(MovementRegistrations::class)
            ->call('openEdit', $registration->uid)
            ->set('movementForm.destination_address', 'Dusun Katangka RT 001 RW 001')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('movement_registrations', [
            'id' => $registration->id,
            'destination_address' => 'Dusun Katangka RT 001 RW 001',
            'status' => 'PENDING',
        ]);
    }

    public function test_movement_reporter_is_selected_from_residents_and_auto_fills_identity(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $reporter = Resident::query()->create([
            'nik' => '7312020202920004',
            'family_card_number' => $resident->family_card_number,
            'full_name' => 'Warga Pelapor Pindah',
            'gender' => 'FEMALE',
            'blood_type' => 'B',
            'birth_place' => 'Topoyo',
            'birth_date' => '1996-06-06',
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Karyawan',
            'education' => 'BACHELOR',
            'has_disability' => false,
            'current_address' => 'Dusun Jampu',
            'village_id' => $resident->village_id,
            'hamlet_id' => $resident->hamlet_id,
            'neighborhood_unit_id' => $resident->neighborhood_unit_id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'father_name' => 'Bapak Contoh',
            'mother_name' => 'Ibu Contoh',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);
        $destination = Village::query()->whereKeyNot($resident->village_id)->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(MovementRegistrations::class)
            ->call('openCreate', 'DEPARTURE')
            ->set('residentSearch', substr($resident->nik, 0, 6))
            ->call('selectResident', $resident->id)
            ->set('destinationVillageSearch', $destination->name)
            ->call('selectDestinationVillage', $destination->id)
            ->set('movementForm.destination_address', 'Jalan Tujuan No. 5')
            ->set('movementForm.movement_date', '2026-07-20')
            ->set('movementForm.movement_reason', 'Pendidikan')
            ->set('reporterSearch', substr($reporter->nik, 0, 6))
            ->assertSee($reporter->full_name)
            ->call('selectReporter', $reporter->id)
            ->assertSet('movementForm.reporter_resident_id', (string) $reporter->id)
            ->assertSet('movementForm.reporter_name', $reporter->full_name)
            ->assertSet('movementForm.reporter_nik', $reporter->nik)
            ->assertSet('movementForm.reporter_source', 'RESIDENT')
            ->set('movementForm.reporter_relationship', 'FAMILY')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('movement_registrations', [
            'resident_id' => $resident->id,
            'reporter_resident_id' => $reporter->id,
            'reporter_name' => $reporter->full_name,
            'reporter_nik' => $reporter->nik,
            'reporter_source' => 'RESIDENT',
        ]);
    }
}
