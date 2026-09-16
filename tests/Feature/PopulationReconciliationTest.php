<?php

namespace Tests\Feature;

use App\Actions\ManagePopulationReconciliation;
use App\Livewire\PopulationReconciliations;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\FamilyCard;
use App\Models\MovementRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_approved_birth_is_linked_to_a_resident_only_after_external_reconciliation(): void
    {
        $actor = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $registration = BirthRegistration::query()->create([
            'registration_number' => 'KLH-RECON-001',
            'family_card_id' => $card->id,
            'child_name' => 'Bayi Rekonsiliasi',
            'gender' => 'FEMALE',
            'birth_place' => 'Soppeng',
            'birth_date' => '2026-08-01',
            'birth_order' => 1,
            'birth_type' => 'SINGLE',
            'religion' => 'ISLAM',
            'reporter_name' => 'Pelapor',
            'reporter_relationship' => 'PARENT',
            'status' => 'APPROVED',
            'submitted_by' => $actor->id,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);
        $this->actingAs($actor);

        $workflow = app(ManagePopulationReconciliation::class);
        $reconciliation = $workflow->prepare($actor, $registration, 'DUKCAPIL-KLH-001', ['nik' => '7312024108260001']);
        $workflow->reconcile($actor, $reconciliation);

        $registration->refresh();
        $this->assertNotNull($registration->child_resident_id);
        $this->assertDatabaseHas('residents', [
            'id' => $registration->child_resident_id,
            'nik' => '7312024108260001',
            'family_card_number' => $card->number,
            'source_type' => 'DUKCAPIL_DOCUMENT',
        ]);
        $this->assertSame('RECONCILED', $workflow->reconcile($actor, $reconciliation)->status);
        $this->assertSame(1, Resident::query()->where('nik', '7312024108260001')->count());
    }

    public function test_approved_death_reconciliation_updates_resident_and_disables_account(): void
    {
        $actor = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $account = User::query()->where('resident_id', $resident->id)->firstOrFail();
        $registration = DeathRegistration::query()->create([
            'registration_number' => 'KMT-RECON-001',
            'resident_id' => $resident->id,
            'family_card_id' => $resident->familyCard?->id,
            'death_date' => '2026-08-01',
            'death_place' => 'Rumah',
            'cause_category' => 'ILLNESS',
            'death_cause' => 'Sakit',
            'reporter_name' => 'Pelapor',
            'reporter_relationship' => 'FAMILY',
            'status' => 'APPROVED',
            'submitted_by' => $actor->id,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);
        $this->actingAs($actor);

        $workflow = app(ManagePopulationReconciliation::class);
        $reconciliation = $workflow->prepare($actor, $registration, 'DUKCAPIL-KMT-001');
        $workflow->reconcile($actor, $reconciliation);

        $this->assertSame('DECEASED', $resident->fresh()->life_status);
        $this->assertFalse($account->fresh()->is_active);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'population.reconcile', 'subject_id' => $resident->id]);
    }

    public function test_approved_movement_reconciliation_updates_address_and_village(): void
    {
        $actor = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $destination = Village::query()->whereKeyNot($resident->village_id)->firstOrFail();
        $registration = MovementRegistration::query()->create([
            'registration_number' => 'PDH-RECON-001',
            'movement_type' => 'DEPARTURE',
            'resident_id' => $resident->id,
            'nik' => $resident->nik,
            'family_card_number' => $resident->family_card_number,
            'full_name' => $resident->full_name,
            'gender' => $resident->gender,
            'birth_place' => $resident->birth_place,
            'birth_date' => $resident->birth_date,
            'origin_village_id' => $resident->village_id,
            'destination_village_id' => $destination->id,
            'origin_address' => $resident->current_address,
            'destination_address' => 'Alamat Baru Hasil Dukcapil',
            'movement_date' => '2026-08-02',
            'movement_reason' => 'Pekerjaan',
            'reporter_name' => 'Pelapor',
            'reporter_relationship' => 'SELF',
            'status' => 'APPROVED',
            'submitted_by' => $actor->id,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);
        $this->actingAs($actor);

        $workflow = app(ManagePopulationReconciliation::class);
        $reconciliation = $workflow->prepare($actor, $registration, 'DUKCAPIL-PDH-001', ['family_card_number' => '7312020208260001']);
        $workflow->reconcile($actor, $reconciliation);

        $resident->refresh();
        $this->assertSame($destination->id, $resident->village_id);
        $this->assertSame($destination->id, $resident->familyCard->village_id);
        $this->assertSame('7312020208260001', $resident->family_card_number);
        $this->assertSame('Alamat Baru Hasil Dukcapil', $resident->current_address);
        $this->assertSame('DUKCAPIL-PDH-001', $resident->source_reference);
    }

    public function test_reconciliation_requires_an_official_reference_or_evidence(): void
    {
        $actor = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $registration = DeathRegistration::query()->create([
            'registration_number' => 'KMT-RECON-002', 'resident_id' => $resident->id,
            'death_date' => '2026-08-01', 'death_place' => 'Rumah', 'cause_category' => 'ILLNESS',
            'death_cause' => 'Sakit', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FAMILY',
            'status' => 'APPROVED', 'submitted_by' => $actor->id,
        ]);
        $this->actingAs($actor);

        $this->expectException(ValidationException::class);
        app(ManagePopulationReconciliation::class)->prepare($actor, $registration, null);
    }

    public function test_head_can_reconcile_an_approved_event_from_the_manual_queue(): void
    {
        $actor = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $resident = Resident::query()->firstOrFail();
        $registration = DeathRegistration::query()->create([
            'registration_number' => 'KMT-QUEUE-001', 'resident_id' => $resident->id,
            'death_date' => '2026-08-03', 'death_place' => 'Rumah', 'cause_category' => 'ILLNESS',
            'death_cause' => 'Sakit', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FAMILY',
            'status' => 'APPROVED', 'submitted_by' => $actor->id,
        ]);
        $this->actingAs($actor);

        Livewire::test(PopulationReconciliations::class)
            ->assertSee('KMT-QUEUE-001')
            ->call('select', 'DEATH', $registration->uid)
            ->set('externalReference', 'DUKCAPIL-QUEUE-001')
            ->call('reconcile')
            ->assertHasNoErrors()
            ->assertDontSee('KMT-QUEUE-001');

        $this->assertSame('DECEASED', $resident->fresh()->life_status);
    }
}
