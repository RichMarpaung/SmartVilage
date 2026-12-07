<?php

namespace Tests\Feature;

use App\Actions\AttachStuntingEvidence;
use App\Actions\ImportStuntingMeasurement;
use App\Actions\ManagePopulationReconciliation;
use App\Actions\ManageStuntingFollowUp;
use App\Actions\ManageStuntingTargets;
use App\Actions\ManageStuntingTransfer;
use App\Actions\RecordResidentHealthMeasurement;
use App\Actions\RecordStuntingService;
use App\Jobs\SendStuntingReminders;
use App\Livewire\Dashboard;
use App\Livewire\StuntingWorkspace;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\FamilyCardLocation;
use App\Models\Permission;
use App\Models\Resident;
use App\Models\Role;
use App\Models\StuntingEnrollment;
use App\Models\StuntingRecord;
use App\Models\StuntingStaffAssignment;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Models\VillageOrganization;
use App\Support\ChildGrowthCalculator;
use App\Support\StuntingReport;
use App\Support\StuntingScope;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StuntingModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $kader;

    private User $bidan;

    private VillageOrganization $posyandu;

    private Resident $child;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-09-16 03:00:00', 'UTC'));
        $this->seed(DatabaseSeeder::class);
        $operator = User::where('username', 'operator_desa')->firstOrFail();
        $this->posyandu = VillageOrganization::create(['village_id' => $operator->scope_id, 'type' => 'POSYANDU', 'name' => 'Posyandu Uji', 'is_active' => true]);
        $this->kader = $this->staff('kader_posyandu');
        $this->bidan = $this->staff('bidan');
        $card = FamilyCard::where('village_id', $operator->scope_id)->firstOrFail();
        $this->child = Resident::create(['nik' => '7312021609250999', 'full_name' => 'Anak Uji Stunting', 'gender' => 'MALE', 'birth_date' => '2025-09-16',
            'birth_place' => 'Desa', 'family_card_number' => $card->number, 'family_card_id' => $card->id, 'village_id' => $card->village_id,
            'life_status' => 'ALIVE', 'verification_status' => 'VERIFIED', 'religion' => 'ISLAM', 'marital_status' => 'SINGLE', 'current_address' => 'Alamat uji']);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['scope_type' => 'village', 'scope_id' => $this->posyandu->village_id, 'is_active' => true]);
        $user->roles()->attach(Role::where('code', $role)->firstOrFail());
        StuntingStaffAssignment::create(['user_id' => $user->id, 'village_id' => $this->posyandu->village_id, 'posyandu_id' => $this->posyandu->id,
            'role_code' => $role, 'starts_at' => '2026-01-01', 'reference' => 'SK-UJI', 'created_by' => $user->id]);

        return $user->useActiveRole($role);
    }

    private function target(): StuntingEnrollment
    {
        return app(ManageStuntingTargets::class)->register($this->kader, ['kind' => 'CHILD', 'resident_id' => $this->child->id, 'posyandu_id' => $this->posyandu->id, 'starts_at' => '2026-08-01']);
    }

    private function input(): array
    {
        return ['kind' => 'MEASUREMENT', 'recorded_at' => '2026-09-01', 'payload' => ['weight_kg' => 9, 'height_cm' => 74, 'method' => 'LENGTH', 'oedema' => '0', 'source' => 'POSYANDU', 'notes' => 'SECRET_CLINICAL']];
    }

    private function valid(StuntingEnrollment $e): StuntingRecord
    {
        $action = app(RecordStuntingService::class);
        $r = $action->handle($this->kader, $e->uid, $this->input(), (string) Str::uuid());
        $action->transition($this->kader, $r->uid, 'SUBMIT');

        return $action->transition($this->bidan, $r->uid, 'VALIDATE');
    }

    public function test_dynamic_measurement_validation_uses_the_labels_from_the_form_catalog(): void
    {
        $enrollment = $this->target();

        try {
            app(RecordStuntingService::class)->handle($this->kader, $enrollment->uid, [
                ...$this->input(), 'payload' => [],
            ], (string) Str::uuid());
            $this->fail('Empty measurements must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame('Berat badan (kg) wajib diisi.', $exception->errors()['payload.weight_kg'][0]);
            $this->assertSame('Panjang / tinggi badan (cm) wajib diisi.', $exception->errors()['payload.height_cm'][0]);
            $this->assertSame('Metode pengukuran wajib diisi.', $exception->errors()['payload.method'][0]);
        }
    }

    public function test_empty_service_intervention_and_visit_forms_require_a_target_before_lookup(): void
    {
        $this->actingAs($this->bidan);
        session(['smart_village_role_code' => 'bidan']);

        foreach (['records' => 'record', 'interventions' => 'intervention', 'visits' => 'visit'] as $section => $type) {
            Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_'.$section])
                ->call('openForm', $type)
                ->call('save')
                ->assertHasErrors(['form.enrollment_id' => 'required'])
                ->assertSee('Pilih sasaran terlebih dahulu.');
        }
    }

    public function test_who_official_examples_and_table_checksums(): void
    {
        foreach (file(resource_path('data/who-growth/SHA256SUMS'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            [$hash,$file] = preg_split('/\s+/', $line);
            $this->assertSame($hash, hash_file('sha256', resource_path('data/who-growth/'.$file)));
        }
        foreach ([[1001, 'MALE', 18, 120, 7.31, 2.20, -2.39, -3.01], [1000, 'FEMALE', 15, 80, -3.50, 0.95, 4.13, 4.66], [1010, 'MALE', 10, 100, 1.62, -2.76, -5.19, -5.61], [1000, 'MALE', 15, 100, 1.70, 0.69, -0.29, -0.58]] as [$days,$gender,$weight,$height,$hfa,$wfa,$wfh,$bfa]) {
            $birth = CarbonImmutable::parse('2022-01-01');
            $result = app(ChildGrowthCalculator::class)->assess($birth->toDateString(), $birth->addDays($days)->toDateString(), $gender, ['weight_kg' => $weight, 'height_cm' => $height, 'method' => 'HEIGHT']);
            foreach (compact('hfa', 'wfa', 'wfh', 'bfa') as $key => $value) {
                $this->assertEqualsWithDelta($value, $result['z_scores'][$key], 0.011);
            }
        }
    }

    public function test_registration_duplicate_and_assignment_boundary(): void
    {
        $e = $this->target();
        $this->assertSame($this->child->id, $e->subject->resident_id);
        $other = VillageOrganization::create(['village_id' => $this->posyandu->village_id, 'type' => 'POSYANDU', 'name' => 'Lain', 'is_active' => true]);
        $this->assertFalse(app(StuntingScope::class)->apply($this->kader, StuntingEnrollment::query())->where('posyandu_id', $other->id)->exists());
        $this->expectException(ValidationException::class);
        $this->target();
    }

    public function test_birth_without_nik_is_linked_after_reconciliation_without_losing_history(): void
    {
        $actor = User::where('username', 'kepala_desa')->firstOrFail()->useActiveRole('kepala_desa');
        $birth = BirthRegistration::create(['registration_number' => 'KLH-STN-001', 'family_card_id' => $this->child->family_card_id, 'child_name' => 'Bayi Tanpa NIK', 'gender' => 'FEMALE', 'birth_place' => 'Desa', 'birth_date' => '2026-08-01', 'birth_order' => 1, 'birth_type' => 'SINGLE', 'religion' => 'ISLAM', 'reporter_name' => 'Ibu', 'reporter_relationship' => 'PARENT', 'status' => 'APPROVED', 'submitted_by' => $actor->id]);
        $e = app(ManageStuntingTargets::class)->register($this->kader, ['kind' => 'CHILD', 'birth_registration_id' => $birth->id, 'posyandu_id' => $this->posyandu->id, 'starts_at' => '2026-08-02']);
        $this->assertNull($e->subject->resident_id);
        $r = app(RecordStuntingService::class)->handle($this->kader, $e->uid, ['kind' => 'MEASUREMENT', 'recorded_at' => '2026-09-01', 'payload' => ['weight_kg' => 4.2, 'height_cm' => 54, 'method' => 'LENGTH', 'oedema' => '0', 'source' => 'POSYANDU']], (string) Str::uuid());
        $workflow = app(ManagePopulationReconciliation::class);
        $reconciliation = $workflow->prepare($actor, $birth, 'REF-RESMI', ['nik' => '7312024108260999']);
        $workflow->reconcile($actor, $reconciliation);
        $this->assertSame($birth->fresh()->child_resident_id, $e->subject->fresh()->resident_id);
        $this->assertSame($e->id, $r->fresh()->enrollment_id);
    }

    public function test_records_are_encrypted_audited_idempotent_and_validated_independently(): void
    {
        $e = $this->target();
        $token = (string) Str::uuid();
        $action = app(RecordStuntingService::class);
        $r = $action->handle($this->kader, $e->uid, $this->input(), $token);
        $this->assertSame($r->id, $action->handle($this->kader, $e->uid, $this->input(), $token)->id);
        $this->assertStringNotContainsString('SECRET_CLINICAL', DB::table('stunting_records')->value('payload'));
        $this->assertStringNotContainsString('SECRET_CLINICAL', UserActivityLog::where('action', 'like', 'STUNTING_%')->get()->toJson());
        $action->transition($this->kader, $r->uid, 'SUBMIT');
        $action->transition($this->bidan, $r->uid, 'VALIDATE');
        $this->assertSame('VALIDATED', $r->fresh()->status);
        $report = app(StuntingReport::class)->data($this->bidan, ['start' => '2026-09-01', 'end' => '2026-09-16']);
        $this->assertSame(1, $report['rows'][0]['validated']);
    }

    public function test_self_validation_is_rejected(): void
    {
        $e = $this->target();
        $a = app(RecordStuntingService::class);
        $r = $a->handle($this->bidan, $e->uid, $this->input(), (string) Str::uuid());
        $a->transition($this->bidan, $r->uid, 'SUBMIT');
        $this->expectException(HttpException::class);
        $a->transition($this->bidan, $r->uid, 'VALIDATE');
    }

    public function test_correction_keeps_original_and_has_one_successor(): void
    {
        $e = $this->target();
        $r = $this->valid($e);
        $input = $this->input();
        $input['payload']['weight_kg'] = 9.1;
        $input['payload']['correction_reason'] = 'Koreksi alat';
        $a = app(RecordStuntingService::class);
        $new = $a->handle($this->kader, $e->uid, $input, (string) Str::uuid(), $r->uid);
        $this->assertSame($r->id, $new->supersedes_id);
        $this->assertEquals(9, $r->fresh()->payload['weight_kg']);
        $this->expectException(ValidationException::class);
        $a->handle($this->kader, $e->uid, $input, (string) Str::uuid(), $r->uid);
    }

    public function test_revoked_assignment_hides_details_and_prevents_reminder_delivery(): void
    {
        $e = $this->target();
        $v = app(ManageStuntingFollowUp::class)->schedule($this->kader, $e->uid, ['kind' => 'HOME_VISIT', 'scheduled_at' => '2026-09-17T10:00', 'responsible_user_id' => $this->kader->id, 'notes' => 'PRIVATE_VISIT'], (string) Str::uuid());
        $this->assertStringNotContainsString('PRIVATE_VISIT', $v->agenda->toJson());
        StuntingStaffAssignment::where('user_id', $this->kader->id)->update(['ends_at' => '2026-09-15']);
        $this->actingAs($this->kader);
        session(['smart_village_role_code' => 'kader_posyandu']);
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_children'])->assertDontSee('Anak Uji Stunting');
        try {
            Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_children'])->call('showDetail', $e->uid);
            $this->fail('Detail di luar penugasan harus ditolak.');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }
        (new SendStuntingReminders)->handle();
        $this->assertSame(0, $this->kader->notifications()->count());
        $this->assertNotNull($v->fresh()->reminded_at);
    }

    public function test_all_permitted_sections_render_with_real_records_and_modals(): void
    {
        $e = $this->target();
        $r = $this->valid($e);
        $this->actingAs($this->bidan);
        session(['smart_village_role_code' => 'bidan']);
        foreach (StuntingWorkspace::SECTIONS as $section => [$label,$permission]) {
            if ($this->bidan->hasPermission('stunting.'.$permission)) {
                Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_'.$section])->assertOk()->assertSee($label);
            }
        }
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_children'])->call('showDetail', $e->uid)->assertSee('Grafik pertumbuhan')->call('closeDetail')->call('openForm', 'target')->assertSee('Tambah Data Stunting');
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_records'])->call('showDetail', $r->uid)->assertSee('Hasil tervalidasi')->call('closeDetail')->call('openForm', 'record')->assertSee('Berat badan');
    }

    public function test_aggregate_user_cannot_access_individual_ui_and_exports_have_no_names(): void
    {
        $this->valid($this->target());
        $user = User::where('username', 'kepala_desa')->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role_code' => 'kepala_desa']);
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_children'])->assertForbidden();
        $response = $this->get(route('stunting.report', ['format' => 'csv', 'start' => '2026-09-01', 'end' => '2026-09-16']));
        $response->assertOk();
        $this->assertStringNotContainsString('Anak Uji Stunting', $response->streamedContent());
        $this->get(route('stunting.report', ['format' => 'pdf', 'start' => '2026-09-01', 'end' => '2026-09-16']))->assertOk();
    }

    public function test_report_snapshot_is_frozen_and_revoked_after_scope_change(): void
    {
        $this->valid($this->target());
        $u = User::where('username', 'kepala_desa')->firstOrFail()->useActiveRole('kepala_desa');
        $service = app(StuntingReport::class);
        $s = $service->finalize($u, ['start' => '2026-09-01', 'end' => '2026-09-16']);
        $this->assertSame(1, $s->payload['rows'][0]['validated']);
        $u->update(['scope_id' => Village::whereKeyNot($u->scope_id)->value('id')]);
        $this->expectException(HttpException::class);
        $service->snapshot($u, $s->uid);
    }

    public function test_personal_exports_require_individual_permission_even_for_old_snapshots(): void
    {
        $this->valid($this->target());
        $this->actingAs($this->bidan);
        session(['smart_village_role_code' => 'bidan']);
        $params = ['format' => 'csv', 'start' => '2026-09-01', 'end' => '2026-09-16', 'detail' => 1];
        $response = $this->get(route('stunting.report', $params));
        $response->assertOk();
        $this->assertStringContainsString('Anak Uji Stunting', $response->streamedContent());
        $this->assertStringNotContainsString('SECRET_CLINICAL', $response->streamedContent());
        $this->get(route('stunting.report', [...$params, 'format' => 'pdf']))->assertOk();
        $chief = User::where('username', 'kepala_desa')->firstOrFail();
        $this->actingAs($chief);
        session(['smart_village_role_code' => 'kepala_desa']);
        $this->get(route('stunting.report', $params))->assertForbidden();
        $tpps = $this->staff('tpps_desa');
        $service = app(StuntingReport::class);
        $snapshot = $service->finalize($tpps, ['start' => '2026-09-01', 'end' => '2026-09-16', 'detail' => true]);
        $this->assertSame('Anak Uji Stunting', $snapshot->payload['individual_rows'][0]['name']);
        Role::where('code', 'tpps_desa')->firstOrFail()->permissions()->detach(Permission::where('code', 'stunting.individual')->value('id'));
        $this->expectException(HttpException::class);
        $service->snapshot($tpps, $snapshot->uid);
    }

    public function test_anc_episode_and_role_restrictions(): void
    {
        $mother = $this->child->replicate(['uid', 'nik']);
        $mother->fill(['nik' => '7312025609950998', 'full_name' => 'Ibu Uji', 'gender' => 'FEMALE', 'birth_date' => '1995-09-16']);
        $mother->save();
        $e = app(ManageStuntingTargets::class)->register($this->kader, ['kind' => 'PREGNANCY', 'resident_id' => $mother->id, 'posyandu_id' => $this->posyandu->id, 'starts_at' => '2026-08-01', 'expected_delivery_at' => '2027-02-01']);
        $a = app(RecordStuntingService::class);
        $data = ['kind' => 'ANC', 'recorded_at' => '2026-09-01', 'payload' => ['gestational_weeks' => 18, 'weight_kg' => 55, 'risk' => 'UNKNOWN', 'clinical_basis' => 'Pemeriksaan belum lengkap']];
        $r = $a->handle($this->bidan, $e->uid, $data, (string) Str::uuid());
        $other = $this->staff('bidan');
        $a->transition($this->bidan, $r->uid, 'SUBMIT');
        $a->transition($other, $r->uid, 'VALIDATE');
        $report = app(StuntingReport::class)->data($other, ['start' => '2026-09-01', 'end' => '2026-09-16']);
        $this->assertSame(1, $report['rows'][0]['anc_recipients']);
        $this->expectException(HttpException::class);
        $a->handle($this->kader, $e->uid, $data, (string) Str::uuid());
    }

    public function test_legacy_notes_backfill_roundtrip_and_import_remains_draft(): void
    {
        $e = $this->target();
        $operator = User::where('username', 'operator_desa')->firstOrFail()->useActiveRole('operator_desa');
        $legacy = app(RecordResidentHealthMeasurement::class)->handle($operator, $this->child,
            ['measured_at' => '2026-09-01', 'height_cm' => 74, 'weight_kg' => 9, 'notes' => 'LEGACY_SECRET'], (string) Str::uuid());
        $this->assertStringNotContainsString('LEGACY_SECRET', $legacy->getRawOriginal('notes'));
        DB::table('resident_health_measurements')->where('id', $legacy->id)->update(['notes' => 'OLD_PLAINTEXT']);
        $migration = require database_path('migrations/2026_09_16_000003_encrypt_legacy_health_notes.php');
        $migration->up();
        $migration->up();
        $this->assertSame('OLD_PLAINTEXT', $legacy->fresh()->notes);
        $this->assertStringNotContainsString('OLD_PLAINTEXT', DB::table('resident_health_measurements')->where('id', $legacy->id)->value('notes'));
        $migration->down();
        $this->assertSame('OLD_PLAINTEXT', $legacy->fresh()->notes);
        $migration->up();
        Role::where('code', 'bidan')->firstOrFail()->permissions()->attach(Permission::where('code', 'kesehatan_penduduk.view')->firstOrFail());
        $action = app(ImportStuntingMeasurement::class);
        $record = $action->handle($this->bidan, $e->uid, $legacy->uid, 'LENGTH', false, (string) Str::uuid());
        $this->assertSame('DRAFT', $record->status);
        $this->assertSame($legacy->id, $record->legacy_measurement_id);
        $this->assertSame($record->id, $action->handle($this->bidan, $e->uid, $legacy->uid, 'LENGTH', false, (string) Str::uuid())->id);
        $this->assertSame('OLD_PLAINTEXT', $record->payload['notes']);
    }

    public function test_production_validation_requires_clinical_signoff(): void
    {
        $e = $this->target();
        $action = app(RecordStuntingService::class);
        $r = $action->handle($this->kader, $e->uid, $this->input(), (string) Str::uuid());
        $action->transition($this->kader, $r->uid, 'SUBMIT');
        app()->instance('env', 'production');
        config(['stunting.clinical_standard_reviewed' => false]);
        try {
            $action->transition($this->bidan, $r->uid, 'VALIDATE');
            $this->fail('Standar belum disahkan.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        } finally {
            app()->instance('env', 'testing');
        }
        $this->assertSame('SUBMITTED', $r->fresh()->status);
    }

    public function test_growth_boundaries_method_conversion_and_oedema_are_explicit(): void
    {
        $calculator = app(ChildGrowthCalculator::class);
        $dob = CarbonImmutable::parse('2023-01-01');
        foreach ([730 => 'HEIGHT', 731 => 'LENGTH'] as $days => $method) {
            $assessment = $calculator->assess($dob->toDateString(), $dob->addDays($days)->toDateString(), 'MALE', ['weight_kg' => 12, 'height_cm' => 85, 'method' => $method, 'oedema' => true]);
            $this->assertEquals($days === 730 ? 0.7 : -0.7, $assessment['adjustment_cm']);
            $this->assertNull($assessment['z_scores']['wfa']);
            $this->assertSame('UNAVAILABLE', $assessment['classifications']['wfa']);
        }
        $this->assertSame('NORMAL', $calculator->classify('hfa', -2));
        $this->assertSame('STUNTED', $calculator->classify('hfa', -3));
        $this->assertSame('SEVERELY_STUNTED', $calculator->classify('hfa', -3.001));
    }

    public function test_evidence_is_encrypted_and_download_access_is_rechecked(): void
    {
        Storage::fake('local');
        $e = $this->target();
        $r = app(RecordStuntingService::class)->handle($this->kader, $e->uid, $this->input(), (string) Str::uuid());
        $file = UploadedFile::fake()->image('private-child.jpg');
        $a = app(AttachStuntingEvidence::class)->handle($this->kader, $r->uid, $file);
        $this->assertNotSame($file->getContent(), Storage::disk('local')->get($a->path));
        $this->actingAs($this->kader);
        session(['smart_village_role_code' => 'kader_posyandu']);
        $this->get(route('stunting.evidence', $a->uid))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        StuntingStaffAssignment::where('user_id', $this->kader->id)->update(['ends_at' => '2026-09-15']);
        $this->get(route('stunting.evidence', $a->uid))->assertNotFound();
    }

    public function test_transfer_requires_destination_request_source_approval_and_can_be_revoked(): void
    {
        $source = $this->target();
        $this->valid($source);
        app(ManageStuntingTargets::class)->close($this->kader, $source->uid, ['ends_at' => '2026-09-02', 'closure_reason' => 'MOVED']);
        $oldPos = $this->posyandu;
        $this->posyandu = VillageOrganization::create(['village_id' => $oldPos->village_id, 'type' => 'POSYANDU', 'name' => 'Posyandu Tujuan', 'is_active' => true]);
        $destinationBidan = $this->staff('bidan');
        $destination = app(ManageStuntingTargets::class)->register($destinationBidan, ['kind' => 'CHILD', 'resident_id' => $this->child->id, 'posyandu_id' => $this->posyandu->id, 'starts_at' => '2026-09-03']);
        $action = app(ManageStuntingTransfer::class);
        $this->assertSame(0, $action->sharedRecords($destinationBidan, $destination)->count());
        $request = $action->request($destinationBidan, ['enrollment_id' => $destination->id, 'source_enrollment_id' => $source->id, 'consent_reference' => 'Persetujuan wali REF-123']);
        $action->decide($this->bidan, $request->uid, 'APPROVED', 'Dasar persetujuan diperiksa');
        $this->assertSame(1, $action->sharedRecords($destinationBidan, $destination)->count());
        $this->assertFalse(app(StuntingScope::class)->apply($destinationBidan, StuntingRecord::query())->where('enrollment_id', $source->id)->exists());
        $action->decide($destinationBidan, $request->uid, 'REVOKED', 'Persetujuan dicabut');
        $this->assertSame(0, $action->sharedRecords($destinationBidan, $destination)->count());
    }

    public function test_livewire_create_form_references_and_dashboard_menu(): void
    {
        $this->actingAs($this->kader);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'kader_posyandu', 'smart_village_user_id' => $this->kader->id]);
        Livewire::test(Dashboard::class)->assertSee('Kesehatan')->call('showPage', 'health')->assertSee('Stunting')->call('showPage', 'stunting_children')->assertSet('activePage', 'stunting_children');
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_children'])->call('openForm', 'target')
            ->set('referenceSearch.resident_id', 'Anak Uji')->assertSee('Anak Uji Stunting')->call('chooseReference', 'resident_id:'.$this->child->id)
            ->set('referenceSearch.posyandu_id', 'Posyandu')->call('chooseReference', 'posyandu_id:'.$this->posyandu->id)
            ->set('form.starts_at', '2026-08-01')->call('save')->assertHasNoErrors()->assertSet('formOpen', false)->assertSee('Anak Uji Stunting');
    }

    public function test_unmeasured_cohort_and_zero_denominator_and_historical_identity(): void
    {
        $e = $this->target();
        $s = app(StuntingReport::class);
        $filters = ['start' => '2026-09-01', 'end' => '2026-09-16'];
        $this->assertNull($s->data($this->bidan, $filters)['rows'][0]['case_percent']);
        $this->actingAs($this->bidan);
        session(['smart_village_role_code' => 'bidan']);
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_children'])->set('unmeasuredOnly', true)->assertSee('Anak Uji Stunting');
        $this->valid($e);
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_children'])->set('unmeasuredOnly', true)->assertDontSee('Anak Uji Stunting');
        $this->child->update(['birth_date' => '2018-09-16']);
        $report = $s->data($this->bidan, $filters);
        $this->assertSame(1, $report['rows'][0]['children']);
        $this->assertSame(1, $report['rows'][0]['validated']);
    }

    public function test_internal_reminders_are_idempotent_and_do_not_contain_patient_data(): void
    {
        $e = $this->target();
        $v = app(ManageStuntingFollowUp::class)->schedule($this->kader, $e->uid, ['kind' => 'HOME_VISIT', 'scheduled_at' => '2026-09-17T10:00', 'responsible_user_id' => $this->kader->id], (string) Str::uuid());
        (new SendStuntingReminders)->handle();
        (new SendStuntingReminders)->handle();
        $this->assertSame(1, $this->kader->notifications()->count());
        $this->assertStringNotContainsString('Anak Uji Stunting', $this->kader->notifications()->first()->toJson());
        $this->assertNotNull($v->fresh()->reminded_at);
    }

    public function test_individual_map_requires_permission_and_consent_and_respects_scope(): void
    {
        $e = $this->target();
        $this->valid($e);
        FamilyCardLocation::create(['family_card_id' => $e->family_card_id, 'village_id' => $e->village_id,
            'latitude' => -4.1234567, 'longitude' => 119.1234567, 'source' => 'GPS', 'privacy_consent_reference' => 'PERSETUJUAN-UJI',
            'is_current' => true, 'recorded_by' => $this->kader->id, 'recorded_at' => now()]);
        $chief = User::where('username', 'kepala_desa')->firstOrFail();
        $this->actingAs($chief);
        session(['smart_village_role_code' => 'kepala_desa']);
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_map'])->assertDontSee('119.1234567')->set('individualMap', true)->assertForbidden();
        $this->actingAs($this->bidan);
        session(['smart_village_role_code' => 'bidan']);
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_map'])->set('individualMap', true)->assertSee('119.1234567')->assertSee('Anak Uji Stunting');
    }

    public function test_cross_assignment_record_id_cannot_be_read_or_mutated(): void
    {
        $e = $this->target();
        $r = $this->valid($e);
        $this->posyandu = VillageOrganization::create(['village_id' => Village::whereKeyNot($e->village_id)->value('id'), 'type' => 'POSYANDU', 'name' => 'Posyandu Desa Lain', 'is_active' => true]);
        $other = $this->staff('bidan');
        $this->assertFalse(app(StuntingScope::class)->apply($other, StuntingRecord::query())->whereKey($r->id)->exists());
        $this->expectException(ModelNotFoundException::class);
        app(RecordStuntingService::class)->transition($other, $r->uid, 'RETURN', 'Tidak boleh');
    }

    public function test_tpps_can_review_administrative_risk_but_not_clinical_measurement(): void
    {
        $e = $this->target();
        $tpps = $this->staff('tpps_desa');
        $action = app(RecordStuntingService::class);
        $data = ['kind' => 'RISK', 'recorded_at' => '2026-09-01', 'payload' => ['water_risk' => 'UNKNOWN', 'sanitation_risk' => 'NO', 'housing_risk' => 'NO', 'economic_risk' => 'NO', 'parent_education_risk' => 'NO', 'health_risk' => 'NO', 'evidence' => 'Survei lapangan', 'ddk_missing_reason' => 'Belum ada DDK']];
        $r = $action->handle($this->kader, $e->uid, $data, (string) Str::uuid());
        $action->transition($this->kader, $r->uid, 'SUBMIT');
        $action->transition($tpps, $r->uid, 'VALIDATE');
        $this->assertSame('VALIDATED', $r->fresh()->status);
        $this->actingAs($tpps);
        session(['smart_village_role_code' => 'tpps_desa']);
        Livewire::test(StuntingWorkspace::class, ['section' => 'stunting_records'])->call('openForm', 'record')->assertSet('form.kind', 'RISK');
        $measurement = $action->handle($this->kader, $e->uid, $this->input(), (string) Str::uuid());
        $action->transition($this->kader, $measurement->uid, 'SUBMIT');
        $this->expectException(HttpException::class);
        $action->transition($tpps, $measurement->uid, 'VALIDATE');
    }

    public function test_latest_household_risk_wins_across_siblings(): void
    {
        $first = $this->target();
        $sibling = $this->child->replicate(['uid', 'nik']);
        $sibling->fill(['nik' => '7312021609250997', 'full_name' => 'Saudara Uji']);
        $sibling->save();
        $this->child = $sibling;
        $second = $this->target();
        $action = app(RecordStuntingService::class);
        foreach ([[$first, '2026-09-01', 'YES'], [$second, '2026-09-02', 'NO']] as [$target, $date, $water]) {
            $r = $action->handle($this->kader, $target->uid, ['kind' => 'RISK', 'recorded_at' => $date, 'payload' => [
                'water_risk' => $water, 'sanitation_risk' => 'NO', 'housing_risk' => 'NO', 'economic_risk' => 'NO', 'parent_education_risk' => 'NO', 'health_risk' => 'NO', 'evidence' => 'Pemeriksaan rumah terbaru', 'ddk_missing_reason' => 'Belum tersedia',
            ]], (string) Str::uuid());
            $action->transition($this->kader, $r->uid, 'SUBMIT');
            $action->transition($this->bidan, $r->uid, 'VALIDATE');
        }
        $report = app(StuntingReport::class)->data($this->bidan, ['start' => '2026-09-01', 'end' => '2026-09-16']);
        $this->assertSame(2, $report['rows'][0]['children']);
        $this->assertSame(0, $report['rows'][0]['risk_families']);
    }

    public function test_risk_unknown_is_not_low_and_intervention_education_workflow(): void
    {
        $e = $this->target();
        $data = ['kind' => 'RISK', 'recorded_at' => '2026-09-01', 'payload' => ['water_risk' => 'UNKNOWN', 'sanitation_risk' => 'NO', 'housing_risk' => 'NO', 'economic_risk' => 'NO', 'parent_education_risk' => 'NO', 'health_risk' => 'NO', 'evidence' => 'Verifikasi lapangan', 'ddk_missing_reason' => 'DDK belum tersedia']];
        $r = app(RecordStuntingService::class)->handle($this->kader, $e->uid, $data, (string) Str::uuid());
        $this->assertSame('INCOMPLETE', $r->payload['risk_summary']);
        $action = app(ManageStuntingFollowUp::class);
        $i = $action->intervention($this->bidan, $e->uid, ['category' => 'SENSITIVE', 'service_code' => 'WATER', 'starts_at' => '2026-09-01', 'due_at' => '2026-10-01', 'responsible_user_id' => $this->kader->id, 'plan' => 'Perbaikan akses air'], (string) Str::uuid());
        $chief = User::where('username', 'kepala_desa')->firstOrFail()->useActiveRole('kepala_desa');
        $action->decideIntervention($chief, $i->uid, 'APPROVED');
        $this->assertSame('APPROVED', $i->fresh()->status);
        $m = $action->education($this->kader, ['village_id' => $e->village_id, 'title' => 'Pola asuh', 'category' => 'PARENTING', 'content' => 'Materi uji', 'source_url' => 'https://www.who.int/']);
        $action->publish($this->bidan, $m->uid);
        $this->assertSame('PUBLISHED', $m->fresh()->status);
    }
}
