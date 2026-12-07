<?php

namespace Tests\Feature;

use App\Actions\AuthenticatePortalUser;
use App\Actions\ManageComplaint;
use App\Livewire\ComplaintWorkspace;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Institution;
use App\Models\User;
use App\Support\ComplaintScope;
use Database\Seeders\ComplaintInstitutionSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MamujuTengahComplaintDemoSeeder;
use Database\Seeders\MamujuTengahOpdSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MamujuTengahOpdWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(MamujuTengahOpdSeeder::class);
        $this->seed(MamujuTengahComplaintDemoSeeder::class);
    }

    public function test_all_seventeen_mamuju_tengah_opds_have_operator_and_division_accounts_and_seeded_complaints(): void
    {
        foreach (ComplaintInstitutionSeeder::mamujuTengahOpds() as $opd) {
            $institution = Institution::query()->where('code', $opd['code'])->with('divisions')->first();
            $this->assertNotNull($institution, "OPD {$opd['code']} belum ada.");
            $this->assertGreaterThanOrEqual(2, $institution->divisions->count());

            $operator = User::query()->where('username', 'operator_'.$opd['short'])->with('roles')->first();
            $this->assertNotNull($operator, "Akun operator_{$opd['short']} belum ada.");
            $this->assertTrue($operator->hasRole('operator_dinas'));
            $this->assertSame($institution->id, $operator->institution_id);
            $this->assertNull($operator->institution_division_id);
            $this->assertSame('regency', app(AuthenticatePortalUser::class)->resolvePortal($operator)[1]);

            foreach ($institution->divisions as $division) {
                $staff = User::query()->where('username', 'bidang_'.$opd['short'].'_'.$division->code)->first();
                $this->assertNotNull($staff);
                $this->assertTrue($staff->hasRole('petugas_dinas'));
                $this->assertSame($institution->id, $staff->institution_id);
                $this->assertSame($division->id, $staff->institution_division_id);
            }
        }

        $this->assertSame(18, Complaint::query()->whereHas('village', fn ($q) => $q->where('code', '76.06.04.2002'))->count());
    }

    public function test_emergency_complaint_routes_to_operator_dinas_who_disposes_strictly_to_own_division(): void
    {
        $citizen = User::query()->where('username', 'warga_topoyo')->firstOrFail()->useActiveRole('masyarakat');
        $this->actingAs($citizen);
        session(['smart_village_role' => 'citizen', 'smart_village_role_code' => 'masyarakat']);

        $manager = app(ManageComplaint::class);
        $category = ComplaintCategory::query()->whereNull('village_id')->where('code', 'KECELAKAAN')->firstOrFail();

        $draft = $manager->saveDraft($citizen, [
            'village_id' => $citizen->resident->village_id,
            'submission_channel' => 'PORTAL',
            'type' => 'COMPLAINT',
            'urgency' => 'EMERGENCY',
            'complaint_category_id' => $category->id,
            'confidentiality' => 'NORMAL',
            'title' => 'Laka lantas di bundaran Topoyo perlu tanggap darurat',
            'description' => 'Kendaraan bertabrakan di bundaran Topoyo dan membutuhkan pengaturan lalu lintas serta ambulans.',
            'location_text' => 'Bundaran Pusat Topoyo',
        ]);
        $submitted = $manager->submit($citizen, $draft);

        $this->assertSame('ASSIGNED', $submitted->status);
        $this->assertCount(2, $submitted->assignments);

        $operatorDishub = User::query()->where('username', 'operator_dishub')->firstOrFail()->useActiveRole('operator_dinas');
        $operatorDinkes = User::query()->where('username', 'operator_dinkes')->firstOrFail()->useActiveRole('operator_dinas');
        $bidangLalin = User::query()->where('username', 'bidang_dishub_lalu_lintas')->firstOrFail()->useActiveRole('petugas_dinas');
        $bidangPupr = User::query()->where('username', 'bidang_pupr_bina_marga')->firstOrFail()->useActiveRole('petugas_dinas');

        $this->assertTrue($submitted->assignments->contains('to_user_id', $operatorDishub->id));
        $this->assertTrue($submitted->assignments->contains('to_user_id', $operatorDinkes->id));

        $this->actingAs($operatorDishub);
        session(['smart_village_role' => 'regency', 'smart_village_role_code' => 'operator_dinas']);

        // Cannot dispose across institutions (e.g. Dishub operator -> PUPR division)
        try {
            $manager->assign($operatorDishub, $submitted->fresh(), $bidangPupr->id, 'Coba lintas dinas');
            $this->fail('Operator Dinas tidak boleh mendisposisikan ke dinas lain.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_list'])
            ->assertSee('Laka lantas di bundaran Topoyo perlu tanggap darurat')
            ->assertDontSee('Kerusakan Aspal Ruas Jalan Poros Topoyo')
            ->call('showDetail', $submitted->uid)
            ->assertSee('Disposisi ke Bidang')
            ->call('openAction', $submitted->uid, 'assign')
            ->assertSee('Disposisi ke Bidang Terkait')
            ->call('selectAssignee', $bidangLalin->id)
            ->set('actionForm.instruction', 'Segera amankan arus lalu lintas dan evakuasi kendaraan di bundaran Topoyo.')
            ->call('executeAction')
            ->assertHasNoErrors();

        $dishubOpAssignment = $submitted->assignments()->where('to_user_id', $operatorDishub->id)->firstOrFail();
        $dinkesOpAssignment = $submitted->assignments()->where('to_user_id', $operatorDinkes->id)->firstOrFail();
        $lalinAssignment = $submitted->assignments()->where('to_user_id', $bidangLalin->id)->firstOrFail();

        $this->assertSame('FORWARDED', $dishubOpAssignment->status);
        $this->assertSame('PENDING', $dinkesOpAssignment->status);
        $this->assertSame($dishubOpAssignment->id, $lalinAssignment->parent_id);
        $this->assertSame($bidangLalin->institution_division_id, $lalinAssignment->institution_division_id);
        $this->assertTrue(app(ComplaintScope::class)->allows($operatorDishub, $submitted->fresh()));

        // Bidang user receives task and follows up
        $this->actingAs($bidangLalin);
        session(['smart_village_role' => 'regency', 'smart_village_role_code' => 'petugas_dinas']);
        $this->assertTrue(app(ComplaintScope::class)->allows($bidangLalin, $submitted->fresh()));

        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_list'])
            ->call('showDetail', $submitted->uid)
            ->call('openAction', $submitted->uid, 'follow_up')
            ->set('actionForm.action_type', 'FIELD_CHECK')
            ->set('actionForm.public_summary', 'Bidang Lalin Dishub sudah memasang traffic cone dan mengurai kemacetan.')
            ->call('executeAction')
            ->assertHasNoErrors();

        $this->assertSame('IN_PROGRESS', $submitted->fresh()->status);
        $this->assertSame('IN_PROGRESS', $lalinAssignment->fresh()->status);
    }
}
