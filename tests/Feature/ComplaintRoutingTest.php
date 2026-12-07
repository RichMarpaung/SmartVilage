<?php

namespace Tests\Feature;

use App\Actions\ConfigureComplaintRouting;
use App\Actions\ManageComplaint;
use App\Livewire\ComplaintRoutingSettings;
use App\Livewire\ComplaintWorkspace;
use App\Livewire\EmergencyComplaintTicker;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ComplaintRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_settings_save_multiple_recipients_and_preview_destination(): void
    {
        $admin = $this->activate('sekretaris_desa');
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $institution = Institution::query()->firstOrFail();
        $category = ComplaintCategory::query()->where('code', 'KECELAKAAN')->firstOrFail();
        Livewire::test(ComplaintRoutingSettings::class)->call('openCreate')
            ->set('form.complaint_category_id', $category->id)->set('form.urgency', 'EMERGENCY')
            ->call('selectInstitution', $institution->id)->call('selectRecipient', $operator->id)
            ->call('selectRecipient', $admin->id)->call('save')->assertHasNoErrors();
        $this->assertDatabaseCount('complaint_routing_recipients', 2);
        $this->assertDatabaseHas('complaint_routing_rules', ['urgency' => 'EMERGENCY', 'response_sla_minutes' => 15]);
        $this->activate('masyarakat');
        Livewire::test(ComplaintWorkspace::class)->call('openCreate')->set('form.complaint_category_id', $category->id)
            ->assertSet('form.urgency', 'EMERGENCY')->assertSee($institution->name)->assertSee('respons 15 menit');
    }

    public function test_livewire_draft_normalizes_empty_optional_fields_and_accepts_zero_coordinates(): void
    {
        $this->activate('masyarakat');
        $category = ComplaintCategory::query()->where('code', 'INFRASTRUKTUR')->firstOrFail();
        Livewire::test(ComplaintWorkspace::class)->call('openCreate')
            ->set('form.complaint_category_id', $category->id)->set('form.title', 'Jalan membutuhkan perbaikan')
            ->set('form.description', 'Laporan kondisi jalan lingkungan untuk diperiksa petugas.')
            ->set('form.location_text', 'Dekat balai desa')->call('save')->assertHasNoErrors()->assertSet('formOpen', false);
        $record = Complaint::query()->firstOrFail();
        $this->assertNull($record->hamlet_id);
        $this->assertNull($record->neighborhood_unit_id);
        $this->assertNull($record->latitude);
        Livewire::test(ComplaintWorkspace::class)->call('openEdit', $record->uid)
            ->set('form.latitude', 0)->set('form.longitude', 0)->set('form.location_text', '')
            ->call('save')->assertHasNoErrors();
        $this->assertEquals(0, $record->fresh()->latitude);
    }

    public function test_emergency_dispatch_is_immediate_atomic_and_notifies_all_recipients(): void
    {
        $this->configure('KECELAKAAN', 'EMERGENCY');
        $citizen = $this->activate('masyarakat');
        $manager = app(ManageComplaint::class);
        $draft = $manager->saveDraft($citizen, $this->payload('KECELAKAAN'));
        $submitted = $manager->submit($citizen, $draft);
        $this->assertSame('EMERGENCY', $submitted->urgency);
        $this->assertSame('ASSIGNED', $submitted->status);
        $this->assertNull($submitted->verified_at);
        $this->assertCount(2, $submitted->assignments);
        $this->assertTrue($submitted->response_due_at->equalTo($submitted->submitted_at->copy()->addMinutes(15)));
        $this->assertTrue($submitted->resolution_due_at->equalTo($submitted->submitted_at->copy()->addMinutes(120)));
        $this->assertDatabaseCount('notifications', 2);
        foreach ($submitted->assignments as $assignment) {
            $this->assertTrue($assignment->response_due_at->equalTo($submitted->response_due_at));
        }
        try {
            $manager->submit($citizen, $submitted);
            $this->fail('Pengajuan ulang tidak boleh membuat tugas ganda.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $this->assertDatabaseCount('complaint_assignments', 2);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_normal_report_dispatches_only_after_verification_and_sla_starts_at_submission(): void
    {
        $this->configure('INFRASTRUKTUR', 'NORMAL', 60, 360);
        $citizen = $this->activate('masyarakat');
        $manager = app(ManageComplaint::class);
        $record = $manager->submit($citizen, $manager->saveDraft($citizen, $this->payload('INFRASTRUKTUR')));
        $this->assertSame('SUBMITTED', $record->status);
        $this->assertDatabaseCount('complaint_assignments', 0);
        $deadline = $record->submitted_at->copy()->addMinutes(60);
        $this->assertTrue($record->response_due_at->equalTo($deadline));
        $this->travel(30)->minutes();
        $operator = $this->activate('operator_desa');
        $verified = $manager->review($operator, $record, 'VERIFIED', null);
        $this->assertSame('ASSIGNED', $verified->status);
        $this->assertCount(2, $verified->assignments);
        $this->assertTrue($verified->response_due_at->equalTo($deadline));
    }

    public function test_missing_or_stale_emergency_route_cannot_partially_submit(): void
    {
        $citizen = $this->activate('masyarakat');
        $manager = app(ManageComplaint::class);
        $draft = $manager->saveDraft($citizen, $this->payload('KEBAKARAN'));
        try {
            $manager->submit($citizen, $draft);
            $this->fail('Darurat membutuhkan penerima aktif.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('routing', $exception->errors());
        }
        $this->assertSame('DRAFT', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->ticket_number);
        $this->assertDatabaseCount('notifications', 0);
        $this->configure('KEBAKARAN', 'EMERGENCY');
        User::query()->where('username', 'operator_desa')->update(['is_active' => false]);
        $citizen = $this->activate('masyarakat');
        try {
            $manager->submit($citizen, $draft);
            $this->fail('Penerima tidak aktif harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('routing', $exception->errors());
        }
        $this->assertSame('DRAFT', $draft->fresh()->status);
        $this->assertDatabaseCount('complaint_assignments', 0);
    }

    public function test_each_recipient_can_follow_up_and_complaint_resolves_only_after_all_finish(): void
    {
        $this->configure('KECELAKAAN', 'EMERGENCY');
        $role = Role::query()->create(['code' => 'petugas_darurat_test', 'name' => 'Petugas Darurat Test']);
        $role->permissions()->sync(Permission::query()->whereIn('code', ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.resolve'])->pluck('id'));
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $secretary = User::query()->where('username', 'sekretaris_desa')->firstOrFail();
        $operator->roles()->attach($role);
        $secretary->roles()->attach($role);
        $citizen = $this->activate('masyarakat');
        $manager = app(ManageComplaint::class);
        $record = $manager->submit($citizen, $manager->saveDraft($citizen, $this->payload('KECELAKAAN')));
        $operator->useActiveRole($role->code);
        $this->actingAs($operator);
        $record = $manager->followUp($operator, $record, $this->followUp());
        $record = $manager->resolve($operator, $record, 'Pemeriksaan lalu lintas oleh penerima pertama sudah selesai.');
        $this->assertSame('IN_PROGRESS', $record->status);
        $this->assertNull($record->resolved_at);
        $this->assertSame('PENDING', $record->assignments->firstWhere('to_user_id', $secretary->id)->status);
        $this->travel(16)->minutes();
        $this->assertTrue($record->responseIsOverdue());
        try {
            $manager->followUp($operator, $record, $this->followUp());
            $this->fail('Penerima yang sudah selesai tidak boleh mengubah tugas penerima lain.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $secretary->useActiveRole($role->code);
        $this->actingAs($secretary);
        $record = $manager->followUp($secretary, $record, $this->followUp());
        $record = $manager->resolve($secretary, $record, 'Pemeriksaan kesehatan oleh penerima kedua sudah selesai.');
        $this->assertSame('RESOLVED', $record->status);
        $this->assertFalse($record->responseIsOverdue());
        $this->assertNotNull($record->resolved_at);
    }

    public function test_coordinator_can_select_remaining_recipient_and_reopening_resets_tasks_and_sla(): void
    {
        $this->configure('KECELAKAAN', 'EMERGENCY');
        $citizen = $this->activate('masyarakat');
        $manager = app(ManageComplaint::class);
        $record = $manager->submit($citizen, $manager->saveDraft($citizen, $this->payload('KECELAKAAN')));
        $operator = $this->activate('operator_desa');
        $record = $manager->followUp($operator, $record, $this->followUp());
        $record = $manager->resolve($operator, $record, 'Tugas penerima pertama sudah dituntaskan oleh petugas.');
        $remaining = $record->assignments->firstWhere('status', 'PENDING');
        $record = $manager->resolve($operator, $record, 'Koordinator mencatat penyelesaian tugas penerima kedua.', $remaining->id);
        $this->assertSame('RESOLVED', $record->status);
        $head = $this->activate('kepala_desa');
        $manager->close($head, $record);
        $this->travel(1)->hours();
        $reopened = $manager->reopen($head, $record->fresh(), 'Penanganan membutuhkan pemeriksaan kembali oleh penerima.');
        $this->assertSame('REOPENED', $reopened->status);
        $this->assertNull($reopened->resolved_at);
        $this->assertNull($reopened->first_response_at);
        $this->assertNull($reopened->public_resolution_summary);
        $this->assertSame(2, $reopened->assignments()->where('status', 'PENDING')->whereNull('completion_note')->count());
        $this->assertTrue($reopened->response_due_at->equalTo(now()->addMinutes(15)->startOfSecond()));
    }

    public function test_settings_reject_cross_scope_recipients_and_unauthorized_operators(): void
    {
        $admin = $this->activate('sekretaris_desa');
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $operator->update(['scope_id' => Village::query()->whereKeyNot($admin->scope_id)->value('id')]);
        try {
            app(ConfigureComplaintRouting::class)->handle($admin, $this->routingPayload('KEBAKARAN', 'EMERGENCY'));
            $this->fail('Penerima di luar cakupan harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('recipients.0.user_id', $exception->errors());
        }
        $this->activate('operator_desa');
        Livewire::test(ComplaintRoutingSettings::class)->assertForbidden();
        $this->assertDatabaseCount('complaint_routing_rules', 0);
    }

    public function test_emergency_ticker_is_scoped_and_hides_reporter_and_description(): void
    {
        $this->configure('KEBAKARAN', 'EMERGENCY');
        $citizen = $this->activate('masyarakat');
        $manager = app(ManageComplaint::class);
        $record = $manager->submit($citizen, $manager->saveDraft($citizen, $this->payload('KEBAKARAN')));

        // Masyarakat tidak pernah melihat running text darurat
        Livewire::test(EmergencyComplaintTicker::class)->assertDontSee($record->ticket_number);

        // Akun desa yang TIDAK ditugaskan pada pengaduan darurat ini (mis. kepala_desa) tidak melihat ticker
        $this->activate('kepala_desa');
        Livewire::test(EmergencyComplaintTicker::class)->assertDontSee($record->ticket_number);

        // Akun yang ditugaskan langsung (operator_desa) melihat ticker tanpa uraian rahasia
        $operator = $this->activate('operator_desa');
        Livewire::test(EmergencyComplaintTicker::class)->assertSee($record->ticket_number)->assertDontSee($record->description);

        // Di luar cakupan desa tidak muncul
        $record->update(['village_id' => Village::query()->whereKeyNot($record->village_id)->value('id')]);
        Livewire::test(EmergencyComplaintTicker::class)->assertDontSee($record->ticket_number);

        // Setelah tugas petugas tersebut selesai, ticker tidak lagi tampil untuknya
        $record->update(['village_id' => $citizen->resident->village_id]);
        $record->assignments()->where('to_user_id', $operator->id)->update(['status' => 'COMPLETED', 'completed_at' => now()]);
        Livewire::test(EmergencyComplaintTicker::class)->assertDontSee($record->ticket_number);

        // Penerima lain yang masih aktif (sekretaris_desa) tetap melihat hingga pengaduan selesai
        $this->activate('sekretaris_desa');
        Livewire::test(EmergencyComplaintTicker::class)->assertSee($record->ticket_number);

        $record->update(['status' => 'RESOLVED']);
        Livewire::test(EmergencyComplaintTicker::class)->assertDontSee($record->ticket_number);
    }

    public function test_settings_reject_duplicate_recipients_and_invalid_sla(): void
    {
        $admin = $this->activate('sekretaris_desa');
        $payload = $this->routingPayload('KEBAKARAN', 'EMERGENCY');
        $payload['recipients'][] = $payload['recipients'][0];
        $payload['resolution_sla_minutes'] = 1;
        $this->expectException(ValidationException::class);
        app(ConfigureComplaintRouting::class)->handle($admin, $payload);
    }

    private function configure(string $category, string $urgency, int $response = 15, int $resolution = 120): void
    {
        $admin = $this->activate('sekretaris_desa');
        app(ConfigureComplaintRouting::class)->handle($admin, $this->routingPayload($category, $urgency, $response, $resolution));
    }

    private function routingPayload(string $category, string $urgency, int $response = 15, int $resolution = 120): array
    {
        return [
            'village_id' => User::query()->where('username', 'sekretaris_desa')->value('scope_id'),
            'complaint_category_id' => ComplaintCategory::query()->where('code', $category)->value('id'),
            'urgency' => $urgency, 'response_sla_minutes' => $response, 'resolution_sla_minutes' => $resolution, 'is_active' => true,
            'recipients' => [
                ['user_id' => User::query()->where('username', 'operator_desa')->value('id'), 'institution_id' => Institution::query()->where('code', 'kantor_desa')->value('id')],
                ['user_id' => User::query()->where('username', 'sekretaris_desa')->value('id'), 'institution_id' => null],
            ],
        ];
    }

    private function payload(string $category): array
    {
        return [
            'village_id' => auth()->user()->resident->village_id,
            'submission_channel' => 'PORTAL', 'type' => 'COMPLAINT', 'urgency' => 'NORMAL',
            'complaint_category_id' => ComplaintCategory::query()->where('code', $category)->value('id'),
            'priority' => 'NORMAL', 'confidentiality' => 'CONFIDENTIAL', 'title' => 'Kejadian memerlukan penanganan petugas',
            'description' => 'Uraian rahasia kejadian untuk petugas berwenang.', 'location_text' => 'Dekat balai desa.',
        ];
    }

    private function followUp(): array
    {
        return ['action_type' => 'FIELD_CHECK', 'public_summary' => 'Petugas sudah memeriksa lokasi kejadian.', 'internal_notes' => '', 'result_status' => 'IN_PROGRESS'];
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail()->useActiveRole($username);
        $this->actingAs($user);
        session(['smart_village_role_code' => $username, 'smart_village_role' => $user->isCitizen() ? 'citizen' : 'village']);

        return $user;
    }
}
