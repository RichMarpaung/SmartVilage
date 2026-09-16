<?php

namespace Tests\Feature;

use App\Actions\ManagePopulationReconciliation;
use App\Actions\ManageVillageAgenda;
use App\Actions\RecordResidentHealthMeasurement;
use App\Actions\RecordUserActivity;
use App\Actions\RequestPopulationReportExport;
use App\Jobs\GeneratePopulationReportExport;
use App\Jobs\SendAgendaReminder;
use App\Livewire\PopulationResidents;
use App\Models\FamilyCard;
use App\Models\MovementRegistration;
use App\Models\Permission;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\PopulationScope;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ResidentHealthPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StuntingFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    private function activate(string $name = 'operator_desa'): User
    {
        $user = User::where('username', $name)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role_code' => $name]);

        return $user;
    }

    private function resident(): Resident
    {
        return Resident::where('nik', '7312020101900001')->firstOrFail();
    }

    private function measurementData(): array
    {
        return ['measured_at' => '2026-07-01', 'height_cm' => '170', 'weight_kg' => '65', 'notes' => 'PRIVATE_HEALTH_MARKER'];
    }

    public function test_recording_retries_are_idempotent_and_audit_has_no_clinical_content(): void
    {
        $actor = $this->activate();
        $recorder = app(RecordResidentHealthMeasurement::class);
        $token = (string) Str::uuid();
        $first = $recorder->handle($actor, $this->resident(), $this->measurementData(), $token);
        $second = $recorder->handle($actor, $this->resident(), $this->measurementData(), $token);
        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('resident_health_measurements', 1);
        $logs = UserActivityLog::where('action', 'RESIDENT_HEALTH_MEASUREMENT_CREATED')->get();
        $this->assertCount(1, $logs);
        $this->assertStringNotContainsString('PRIVATE_HEALTH_MARKER', $logs->toJson());
        $this->expectException(ValidationException::class);
        $recorder->handle($actor, $this->resident(), [...$this->measurementData(), 'weight_kg' => 66], $token);
    }

    public function test_prebirth_and_future_dates_are_rejected_and_local_today_is_allowed(): void
    {
        $this->activate();
        $resident = $this->resident();
        $this->travelTo(Carbon::parse('2026-09-16 17:00:00', 'UTC'));
        try {
            $component = Livewire::test(PopulationResidents::class)->call('openDetail', $resident->uid)->call('openHealthForm');
            $component->assertSet('healthForm.measured_at', '2026-09-17')
                ->set('healthForm.height_cm', 170)->set('healthForm.weight_kg', 65)
                ->set('healthForm.measured_at', $resident->birth_date->copy()->subDay()->format('Y-m-d'))
                ->call('saveHealthMeasurement')->assertHasErrors('healthForm.measured_at')
                ->set('healthForm.measured_at', '2026-09-18')->call('saveHealthMeasurement')->assertHasErrors('healthForm.measured_at')
                ->set('healthForm.measured_at', '2026-09-17')->call('saveHealthMeasurement')->assertHasNoErrors();
            $this->assertDatabaseCount('resident_health_measurements', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_population_permission_alone_cannot_read_or_write_health(): void
    {
        $actor = $this->activate();
        app(RecordResidentHealthMeasurement::class)->handle($actor, $this->resident(), $this->measurementData(), (string) Str::uuid());
        $this->activate('kepala_desa');
        Livewire::withQueryParams(['resident' => $this->resident()->uid, 'resident-tab' => 'health'])
            ->test(PopulationResidents::class)->assertSet('detailTab', 'summary')
            ->assertDontSee('PRIVATE_HEALTH_MARKER')->assertDontSee('Pengukuran Terakhir')
            ->call('selectDetailTab', 'health')->assertForbidden();
        Livewire::test(PopulationResidents::class)->call('openDetail', $this->resident()->uid)
            ->call('openHealthForm')->assertForbidden();
    }

    public function test_corrections_preserve_original_and_reject_stale_revision(): void
    {
        $actor = $this->activate();
        $resident = $this->resident();
        $recorder = app(RecordResidentHealthMeasurement::class);
        $original = $recorder->handle($actor, $resident, $this->measurementData(), (string) Str::uuid());
        Livewire::test(PopulationResidents::class)->call('openDetail', $resident->uid)
            ->call('openHealthCorrection', $original->uid)->set('healthForm.weight_kg', 66)
            ->call('saveHealthMeasurement')->assertHasErrors('healthForm.correction_reason')
            ->set('healthForm.correction_reason', 'PRIVATE_CORRECTION_MARKER')
            ->call('saveHealthMeasurement')->assertHasNoErrors()->assertSee('Sudah dikoreksi');
        $this->assertSame('65.0', $original->fresh()->weight_kg);
        $this->assertSame('66.0', $original->replacement()->firstOrFail()->weight_kg);
        $this->assertDatabaseCount('resident_health_measurements', 2);
        $this->assertStringNotContainsString('PRIVATE_CORRECTION_MARKER', UserActivityLog::where('action', 'RESIDENT_HEALTH_MEASUREMENT_CORRECTED')->firstOrFail()->toJson());
        $this->expectException(ValidationException::class);
        $recorder->handle($actor, $resident, [...$this->measurementData(), 'correction_reason' => 'Stale'], (string) Str::uuid(), $original->uid);
    }

    public function test_health_access_does_not_follow_resident_to_another_village(): void
    {
        $actor = $this->activate();
        $resident = $this->resident();
        app(RecordResidentHealthMeasurement::class)->handle($actor, $resident, $this->measurementData(), (string) Str::uuid());
        $destination = Village::whereKeyNot($resident->village_id)->firstOrFail();
        $resident->update(['village_id' => $destination->id]);
        $actor->update(['scope_id' => $destination->id]);
        Livewire::test(PopulationResidents::class)->call('openDetail', $resident->uid)
            ->call('selectDetailTab', 'health')->assertDontSee('PRIVATE_HEALTH_MARKER')
            ->assertSee('Belum ada pengukuran kesehatan');
    }

    public function test_ddk_and_legacy_audit_payloads_do_not_expose_health_notes(): void
    {
        $actor = $this->activate();
        $card = FamilyCard::where('village_id', $actor->scope_id)->firstOrFail();
        $profile = $card->socioeconomicProfiles()->create([
            'version' => 1, 'assessed_at' => '2026-07-01', 'source' => 'TEST', 'family_size' => 1,
            'dwelling_status' => 'OWNED', 'drinking_water_source' => 'PIPED', 'sanitation' => 'PRIVATE', 'electricity_source' => 'PLN_METER',
            'health_notes' => 'PRIVATE_DDK_HEALTH', 'notes' => 'PRIVATE_DDK_NOTES', 'created_by' => $actor->id,
        ]);
        $log = UserActivityLog::where('action', 'FAMILY_SOCIOECONOMIC_PROFILE_CREATED')->where('subject_id', $profile->id)->firstOrFail();
        $this->assertStringNotContainsString('PRIVATE_DDK', $log->getRawOriginal('after_payload'));
        DB::table('user_activity_logs')->where('id', $log->id)->update(['after_payload' => json_encode(['health_notes' => 'OLD_PRIVATE_HEALTH', 'notes' => 'OLD_PRIVATE_NOTES'])]);
        $this->assertSame('[REDACTED]', $log->fresh()->after_payload['health_notes']);
        $this->assertSame('[REDACTED]', $log->fresh()->after_payload['notes']);
    }

    public function test_completed_export_is_revoked_after_scope_changes_and_legacy_is_denied(): void
    {
        $user = $this->activate();
        $export = app(RequestPopulationReportExport::class)->handle($user, [
            'type' => 'RESIDENTS', 'start' => '2026-01-01', 'end' => '2026-08-08', 'search' => '',
        ], 'csv')->fresh();
        $this->get(route('report-exports.download', $export->uid))->assertOk();
        $user->update(['scope_id' => Village::whereKeyNot($user->scope_id)->value('id')]);
        $this->get(route('report-exports.download', $export->uid))->assertForbidden();
        $export->update(['access_scope' => null]);
        $this->get(route('report-exports.download', $export->uid))->assertForbidden();
    }

    public function test_worker_rejects_export_if_scope_changes_while_queued(): void
    {
        Queue::fake();
        $user = $this->activate();
        $export = app(RequestPopulationReportExport::class)->handle($user, [
            'type' => 'RESIDENTS', 'start' => '2026-01-01', 'end' => '2026-08-08', 'search' => '',
        ], 'csv');
        $user->update(['scope_id' => Village::whereKeyNot($user->scope_id)->value('id')]);
        (new GeneratePopulationReportExport($export->id))->handle(app(RecordUserActivity::class));
        $this->assertSame('FAILED', $export->fresh()->status);
        $this->assertNull($export->fresh()->path);
    }

    public function test_out_of_scope_reminder_is_cancelled_without_notification(): void
    {
        $actor = $this->activate();
        $recipient = User::where('username', 'sekretaris_desa')->firstOrFail();
        $workflow = app(ManageVillageAgenda::class);
        $agenda = $workflow->create($actor, [
            'agenda_type' => 'VILLAGE_DELIBERATION', 'title' => 'Test', 'description' => 'Test', 'location' => 'Test',
            'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour(), 'responsible_user_id' => $recipient->id,
        ]);
        $workflow->schedule($actor, $agenda, [60]);
        $reminder = $agenda->reminders()->firstOrFail();
        $recipient->update(['scope_id' => Village::whereKeyNot($recipient->scope_id)->value('id')]);
        (new SendAgendaReminder($reminder->id))->handle();
        $this->assertSame('CANCELLED', $reminder->fresh()->status);
        $this->assertSame(0, $recipient->notifications()->count());
    }

    public function test_cross_village_card_reconciliation_rolls_back_and_can_be_retried_with_official_card(): void
    {
        $actor = $this->activate('kepala_desa');
        $resident = $this->resident();
        $oldVillageId = $resident->village_id;
        $destination = Village::whereKeyNot($oldVillageId)->firstOrFail();
        $registration = MovementRegistration::create([
            'registration_number' => 'TEST-MOVE-FOUNDATION', 'movement_type' => 'DEPARTURE', 'resident_id' => $resident->id,
            'nik' => $resident->nik, 'family_card_number' => $resident->family_card_number, 'full_name' => $resident->full_name,
            'gender' => $resident->gender, 'birth_place' => $resident->birth_place, 'birth_date' => $resident->birth_date,
            'origin_village_id' => $oldVillageId, 'destination_village_id' => $destination->id,
            'origin_address' => $resident->current_address, 'destination_address' => 'Alamat tujuan', 'movement_date' => '2026-08-02',
            'movement_reason' => 'Pekerjaan', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'SELF',
            'status' => 'APPROVED', 'submitted_by' => $actor->id, 'approved_by' => $actor->id, 'approved_at' => now(),
        ]);
        $workflow = app(ManagePopulationReconciliation::class);
        $reconciliation = $workflow->prepare($actor, $registration, 'TEST-REFERENCE');
        try {
            $workflow->reconcile($actor, $reconciliation);
            $this->fail('KK lintas desa seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('confirmedFamilyCardNumber', $exception->errors());
        }
        $this->assertSame($oldVillageId, $resident->fresh()->village_id);
        $this->assertSame('READY_TO_RECONCILE', $reconciliation->fresh()->status);
        $reconciliation = $workflow->prepare($actor, $registration, 'TEST-REFERENCE-UPDATED', ['family_card_number' => '7312020208260099']);
        $workflow->reconcile($actor, $reconciliation);
        $resident->refresh();
        $this->assertSame($destination->id, $resident->village_id);
        $this->assertSame($destination->id, $resident->familyCard->village_id);
        $this->assertFalse(app(PopulationScope::class)->allowsResident($actor, $resident));
    }

    public function test_additive_permission_seeder_preserves_custom_permissions(): void
    {
        $role = Role::where('code', 'operator_desa')->firstOrFail();
        $removed = Permission::where('code', 'population.create')->value('id');
        $role->permissions()->detach($removed);
        $this->seed(ResidentHealthPermissionSeeder::class);
        $this->seed(ResidentHealthPermissionSeeder::class);
        $this->assertFalse($role->permissions()->whereKey($removed)->exists());
        $this->assertSame(2, $role->permissions()->where('module', 'kesehatan_penduduk')->count());
    }

    public function test_migration_preserves_legacy_values_and_freezes_only_access_boundary(): void
    {
        $migration = require database_path('migrations/2026_09_16_000001_harden_health_measurements_and_report_access.php');
        $migration->down();
        $resident = $this->resident();
        $actor = $this->activate();
        $id = DB::table('resident_health_measurements')->insertGetId([
            'uid' => (string) Str::ulid(), 'resident_id' => $resident->id,
            ...$this->measurementData(), 'created_by' => $actor->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $migration->up();
        $raw = DB::table('resident_health_measurements')->where('id', $id)->first();
        $this->assertSame('PRIVATE_HEALTH_MARKER', $raw->notes);
        $this->assertSame((int) $resident->village_id, (int) $raw->access_village_id);
        $this->assertNull($raw->submission_token);
        $this->assertNull($raw->supersedes_id);
    }
}
