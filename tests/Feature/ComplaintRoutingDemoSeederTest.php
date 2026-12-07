<?php

namespace Tests\Feature;

use App\Actions\AuthenticatePortalUser;
use App\Actions\ManageComplaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintRoutingRule;
use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ComplaintRoutingDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintRoutingDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_routes_have_valid_recipients_and_preserve_existing_settings_on_rerun(): void
    {
        $this->seed(DatabaseSeeder::class);
        Model::withoutEvents(fn () => $this->seed(ComplaintRoutingDemoSeeder::class));

        $this->assertSame(3, ComplaintRoutingRule::query()->count());
        $this->assertSame(0, ComplaintRoutingRule::query()->whereNull('uid')->count());
        $this->assertSame(0, Role::query()->whereNull('uid')->count());
        $this->assertSame(0, Institution::query()->whereNull('uid')->count());
        $this->assertSame(0, User::query()->whereNull('uid')->count());
        $this->assertDatabaseHas('institutions', ['code' => 'dinas_pupr', 'is_active' => true]);
        $accident = ComplaintRoutingRule::query()->where('urgency', 'EMERGENCY')
            ->whereHas('category', fn ($query) => $query->where('code', 'KECELAKAAN'))
            ->with('recipients.user', 'recipients.institution')->firstOrFail();
        $this->assertSame(10, $accident->response_sla_minutes);
        $this->assertEqualsCanonicalizing(['dinas_perhubungan', 'puskesmas'], $accident->recipients->pluck('institution.code')->all());
        foreach ($accident->recipients as $recipient) {
            $this->assertTrue($recipient->user->hasPermission('pengaduan.follow_up'));
            $this->assertSame((int) $accident->village_id, (int) $recipient->user->scope_id);
            $this->assertSame($recipient->institution_id, $recipient->user->institution_id);
        }
        $this->assertSame('village', app(AuthenticatePortalUser::class)->resolvePortal($accident->recipients->first()->user)[1]);

        $accident->update(['response_sla_minutes' => 12]);
        $this->seed(ComplaintRoutingDemoSeeder::class);
        $this->assertSame(3, ComplaintRoutingRule::query()->count());
        $this->assertSame(12, $accident->fresh()->response_sla_minutes);
        $this->assertSame(2, $accident->recipients()->count());

        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail()->useActiveRole('masyarakat');
        $this->actingAs($citizen);
        $category = ComplaintCategory::query()->where('code', 'KECELAKAAN')->firstOrFail();
        $manager = app(ManageComplaint::class);
        $draft = $manager->saveDraft($citizen, [
            'village_id' => $citizen->resident->village_id,
            'submission_channel' => 'PORTAL',
            'type' => 'COMPLAINT',
            'urgency' => 'EMERGENCY',
            'complaint_category_id' => $category->id,
            'confidentiality' => 'NORMAL',
            'title' => 'Kecelakaan jalan untuk uji seed',
            'description' => 'Kecelakaan memerlukan penanganan dua petugas berbeda.',
            'location_text' => 'Jalan Desa Jampu',
        ]);
        $submitted = $manager->submit($citizen, $draft);
        $this->assertSame('ASSIGNED', $submitted->status);
        $this->assertSame(2, $submitted->assignments()->count());
        $this->assertEqualsCanonicalizing(
            ['dinas_perhubungan', 'puskesmas'],
            $submitted->assignments()->with('institution')->get()->pluck('institution.code')->all(),
        );
        $this->assertSame(12, $submitted->response_sla_minutes);
        $this->assertSame(5, Institution::query()->whereIn('code', ['dinas_pupr', 'dinas_perhubungan', 'puskesmas', 'dinas_pemadam_kebakaran', 'bpbd'])->count());

        $road = $manager->saveDraft($citizen, [
            'village_id' => $citizen->resident->village_id,
            'submission_channel' => 'PORTAL',
            'type' => 'COMPLAINT',
            'urgency' => 'NORMAL',
            'complaint_category_id' => ComplaintCategory::query()->where('code', 'INFRASTRUKTUR')->firstOrFail()->id,
            'confidentiality' => 'NORMAL',
            'title' => 'Jalan rusak untuk uji seed',
            'description' => 'Permukaan jalan rusak dan perlu ditangani petugas.',
            'location_text' => 'Jalan Desa Jampu',
        ]);
        $road = $manager->submit($citizen, $road);
        $this->assertSame('SUBMITTED', $road->status);
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail()->useActiveRole('operator_desa');
        $this->actingAs($operator);
        $road = $manager->review($operator, $road, 'VERIFIED', null);
        $this->assertSame('ASSIGNED', $road->status);
        $this->assertSame('dinas_pupr', $road->assignments()->with('institution')->firstOrFail()->institution->code);
    }
}
