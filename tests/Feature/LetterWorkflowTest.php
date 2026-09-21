<?php

namespace Tests\Feature;

use App\Actions\ManageBirthRegistration;
use App\Actions\ManageLetterWorkflowSettings;
use App\Livewire\BirthRegistrations;
use App\Livewire\LetterWorkflowSettings;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Support\LetterWorkflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LetterWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_verification_cannot_issue_and_only_assigned_signer_can_sign(): void
    {
        $operator = $this->activate('operator_desa');
        $source = $this->birth($operator);
        $reviewer = $this->activate('kasi_pemerintahan');
        app(ManageBirthRegistration::class)->verify($reviewer, $source, false);
        $this->assertSame('VERIFIED', $source->fresh()->status);
        $this->assertNull($source->fresh()->approved_at);
        $this->get(route('birth-registrations.print', $source->uid))->assertNotFound();
        Livewire::test(BirthRegistrations::class)->call('openReview', $source->uid)->assertForbidden();
        $head = $this->activate('kepala_desa');
        Livewire::test(BirthRegistrations::class)->call('openReview', $source->uid)->assertSee('Setujui & Tanda Tangani', false)->call('approve')->assertHasNoErrors();
        $this->assertSame('APPROVED', $source->fresh()->status);
        $run = app(LetterWorkflow::class)->run($source);
        $this->assertNotNull($run->signed_at);
        $this->assertNotNull($run->issued_at);
        $this->assertSame($head->id, $source->fresh()->approved_by);
    }

    public function test_multiple_verifications_and_secretary_signer_without_global_approval_permission(): void
    {
        $operator = $this->activate('operator_desa');
        $this->configure($operator, ['kasi_pemerintahan', 'kaur_tata_usaha'], 'sekretaris_desa');
        $source = $this->birth($operator);
        $kasi = $this->activate('kasi_pemerintahan');
        app(ManageBirthRegistration::class)->verify($kasi, $source, true);
        $this->assertSame('PENDING', $source->fresh()->status);
        $this->assertStringContainsString('tahap 2', app(LetterWorkflow::class)->description($source));
        $kaur = $this->activate('kaur_tata_usaha');
        Livewire::test(BirthRegistrations::class)->call('openReview', $source->uid)->call('verifyAndForward')->assertHasNoErrors();
        $this->assertSame('VERIFIED', $source->fresh()->status);
        $secretary = $this->activate('sekretaris_desa');
        Livewire::test(BirthRegistrations::class)->call('openReview', $source->uid)->call('approve')->assertHasNoErrors();
        $this->assertSame($secretary->id, $source->fresh()->approved_by);
    }

    public function test_settings_do_not_change_existing_tasks_and_reassignment_is_audited(): void
    {
        $operator = $this->activate('operator_desa');
        $source = $this->birth($operator);
        $this->configure($operator, ['kaur_tata_usaha'], 'sekretaris_desa');
        $run = app(LetterWorkflow::class)->run($source);
        $this->assertSame('Kasi Pemerintahan', $run->steps[0]['position_name']);
        app(ManageLetterWorkflowSettings::class)->reassign($operator, $run->id, Position::where('code', 'kaur_tata_usaha')->value('id'), 'Pemeriksa sedang berhalangan');
        $this->assertSame('Kaur Tata Usaha dan Umum', $run->fresh()->steps[0]['position_name']);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'LETTER_TASK_REASSIGNED']);
        $this->activate('kasi_pemerintahan');
        Livewire::test(BirthRegistrations::class)->call('openReview', $source->uid)->assertForbidden();
    }

    public function test_return_for_correction_requires_note_and_resubmission_keeps_history(): void
    {
        $operator = $this->activate('operator_desa');
        $source = $this->birth($operator);
        $kasi = $this->activate('kasi_pemerintahan');
        Livewire::test(BirthRegistrations::class)->call('openReview', $source->uid)->set('reviewNote', '')->call('reject')->assertHasErrors('reviewNote');
        app(ManageBirthRegistration::class)->reject($kasi, $source, 'Perbaiki nama anak');
        $this->assertSame('REJECTED', $source->fresh()->status);
        $this->activate('operator_desa');
        // Re-submission starts a new routing snapshot and retains the correction history.
        $source->update(['status' => 'PENDING']);
        app(LetterWorkflow::class)->start($source, $operator, true);
        $history = app(LetterWorkflow::class)->run($source)->history;
        $this->assertSame('Diajukan ulang', end($history)['event']);
        $this->assertTrue(collect($history)->contains('note', 'Perbaiki nama anak'));
    }

    public function test_settings_permission_and_cross_village_reassignment_are_enforced(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(LetterWorkflowSettings::class)->call('edit', 'birth')->assertSee('Jabatan penandatangan')->call('save')->assertHasNoErrors();
        $other = Village::where('id', '!=', $operator->scope_id)->firstOrFail();
        Livewire::test(LetterWorkflowSettings::class)->call('selectVillage', $other->id)->assertForbidden();
        $this->activate('kasi_pemerintahan');
        Livewire::test(LetterWorkflowSettings::class)->assertForbidden();
    }

    private function configure(User $actor, array $verifiers, string $signer): void
    {
        // A configured assignee must also be able to open the service screen.
        Role::where('code', 'kaur_tata_usaha')->firstOrFail()->permissions()->syncWithoutDetaching([Permission::where('code', 'pelayanan_publik.view')->value('id')]);
        app(ManageLetterWorkflowSettings::class)->save($actor, $actor->scope_id, ['letter_type' => 'birth', 'verifier_position_ids' => collect($verifiers)->map(fn ($code) => Position::where('code', $code)->value('id'))->all(), 'signer_position_id' => Position::where('code', $signer)->value('id')]);
    }

    private function birth(User $actor): BirthRegistration
    {
        $source = BirthRegistration::create(['family_card_id' => FamilyCard::where('village_id', $actor->scope_id)->value('id'), 'registration_number' => 'FLOW-'.str()->random(8), 'child_name' => 'Anak Uji', 'gender' => 'MALE', 'birth_date' => today()->subDays(2), 'birth_place' => 'Desa', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FATHER', 'status' => 'PENDING', 'approval_required' => true, 'submitted_by' => $actor->id]);
        app(LetterWorkflow::class)->start($source, $actor);

        return $source;
    }

    private function activate(string $code): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $code, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
