<?php

namespace Tests\Feature;

use App\Actions\ConfigureComplaintRouting;
use App\Actions\ManageComplaint;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Support\ComplaintScope;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ComplaintAgencyFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_agency_account_only_receives_matching_assigned_complaints_and_first_follow_up_confirms_response(): void
    {
        $this->seed(DatabaseSeeder::class);
        $village = Village::query()->with('district')->where('code', '73.12.02.2005')->firstOrFail();
        $pupr = Institution::query()->where('code', 'dinas_pupr')->firstOrFail();
        $dishub = Institution::query()->where('code', 'dinas_perhubungan')->firstOrFail();
        $role = Role::query()->where('code', 'petugas_dinas')->firstOrFail();
        $agency = User::query()->create([
            'name' => 'Petugas PUPR', 'email' => 'pupr-flow@example.test', 'username' => 'pupr_flow',
            'password' => 'password-baru', 'institution_id' => $pupr->id,
            'scope_type' => 'regency', 'scope_id' => $village->district->regency_id, 'is_active' => true,
        ]);
        $agency->roles()->attach($role);
        $agency->useActiveRole('petugas_dinas');
        $this->assertTrue(app(ConfigureComplaintRouting::class)->eligible($agency, $village->id, $pupr->id));
        $this->assertFalse(app(ConfigureComplaintRouting::class)->eligible($agency, $village->id, $dishub->id));

        $secretary = User::query()->where('username', 'sekretaris_desa')->firstOrFail()->useActiveRole('sekretaris_desa');
        $this->actingAs($secretary);
        $category = ComplaintCategory::query()->where('code', 'INFRASTRUKTUR')->firstOrFail();
        $payload = [
            'village_id' => $village->id, 'complaint_category_id' => $category->id, 'urgency' => 'NORMAL',
            'response_sla_minutes' => 60, 'resolution_sla_minutes' => 1440, 'is_active' => true,
            'recipients' => [['user_id' => $agency->id, 'institution_id' => $dishub->id]],
        ];
        try {
            app(ConfigureComplaintRouting::class)->handle($secretary, $payload);
            $this->fail('Instansi penerima harus sama dengan instansi akun.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('recipients.0.user_id', $exception->errors());
        }
        $payload['recipients'][0]['institution_id'] = $pupr->id;
        app(ConfigureComplaintRouting::class)->handle($secretary, $payload);

        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail()->useActiveRole('masyarakat');
        $this->actingAs($citizen);
        $manager = app(ManageComplaint::class);
        $draft = $manager->saveDraft($citizen, [
            'village_id' => $village->id, 'submission_channel' => 'PORTAL', 'type' => 'COMPLAINT',
            'urgency' => 'NORMAL', 'complaint_category_id' => $category->id, 'confidentiality' => 'NORMAL',
            'title' => 'Jalan berlubang dekat pasar', 'description' => 'Jalan berlubang perlu diperiksa oleh dinas terkait.',
            'location_text' => 'Dekat pasar Desa Jampu',
        ]);
        $submitted = $manager->submit($citizen, $draft);
        $this->assertSame('SUBMITTED', $submitted->status);
        $this->assertSame(0, app(ComplaintScope::class)->apply($agency, Complaint::query())->count());

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail()->useActiveRole('operator_desa');
        $this->actingAs($operator);
        $assigned = $manager->review($operator, $submitted, 'VERIFIED', null);
        $this->assertSame('ASSIGNED', $assigned->status);
        $this->assertSame(1, app(ComplaintScope::class)->apply($agency, Complaint::query())->count());
        $this->assertNull($assigned->assignments()->firstOrFail()->read_at);

        $this->actingAs($agency);
        $progress = $manager->followUp($agency, $assigned, [
            'action_type' => 'FIELD_CHECK', 'public_summary' => 'Petugas PUPR sudah memeriksa jalan.',
            'result_status' => 'IN_PROGRESS',
        ]);
        $this->assertSame('IN_PROGRESS', $progress->status);
        $this->assertNotNull($progress->first_response_at);
        $this->assertNotNull($progress->assignments()->firstOrFail()->read_at);
        $this->assertNotNull($progress->assignments()->firstOrFail()->started_at);
    }
}
