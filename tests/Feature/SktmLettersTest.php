<?php

namespace Tests\Feature;

use App\Actions\ManageLetterWorkflowSettings;
use App\Actions\ManageOutgoingLetter;
use App\Livewire\Dashboard;
use App\Livewire\OutgoingLetters;
use App\Livewire\PopulationWorkflowInbox;
use App\Livewire\PublicServices;
use App\Models\OutgoingLetter;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\LetterWorkflow;
use App\Support\VillageLetterPresentation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SktmLettersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_operator_can_create_sktm_from_resident_and_reviewer_can_access_it(): void
    {
        $actor = $this->activate('operator_desa');
        $resident = $this->resident($actor);
        Livewire::test(Dashboard::class)->call('showPage', 'public_service_sktm')->assertSet('activePage', 'public_service_sktm')->assertSee('Surat Keterangan Tidak Mampu (SKTM)');
        $ui = Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])
            ->call('openCreate')->call('selectResident', $resident->id)
            ->assertSee($resident->full_name)
            ->set('form.purpose', 'Keringanan biaya pendidikan')
            ->set('form.economic_condition', 'Pendapatan keluarga belum mencukupi kebutuhan dasar')
            ->set('form.supporting_reference', 'Pengantar RT nomor 01 tanggal 19 September 2026')
            ->call('save')->assertHasNoErrors();
        $letter = OutgoingLetter::where('letter_type', 'SKTM')->firstOrFail();
        $this->assertSame($resident->id, $letter->resident_id);
        $this->assertSame($resident->nik, $letter->sktm_details['identity_snapshot']['nik']);
        $ui->call('submit')->assertHasNoErrors();
        $this->assertSame('sktm', app(LetterWorkflow::class)->run($letter)->letter_type);
        $this->assertStringContainsString('DRAFT', $this->html($letter->fresh()));
        $this->activate('kasi_pemerintahan');
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('showDetail', $letter->uid)
            ->assertSee('Verifikasi & Lanjutkan', false)->call('precheck', true)->assertHasNoErrors();
        $this->assertSame('PENDING_APPROVAL', $letter->fresh()->status);
        $this->assertNull($letter->fresh()->letter_number);
        Livewire::test(PublicServices::class, ['section' => 'public_service_applications'])->set('serviceFilter', 'SKTM')->set('statusFilter', 'VERIFIED')->assertSee($resident->full_name)->assertSee('Menunggu Tanda Tangan');
        Livewire::test(PopulationWorkflowInbox::class)->set('type', 'SKTM')->assertSee($resident->full_name)->assertSee('Menunggu tanda tangan');
        $this->assertPdfResponse($this->get(route('outgoing-letters.print', $letter->uid)));
    }

    public function test_sktm_can_be_signed_numbered_printed_and_archived_with_frozen_identity(): void
    {
        $letter = $this->create();
        $flow = app(ManageOutgoingLetter::class);
        $flow->submit($this->activate('operator_desa'), $letter);
        $flow->precheck($this->activate('kasi_pemerintahan'), $letter->fresh(), true);
        $flow->approve($this->activate('kepala_desa'), $letter->fresh());
        $run = app(LetterWorkflow::class)->run($letter);
        $this->assertSame('SIGNED', $run->state);
        $this->assertNull($run->issued_at);
        $this->assertStringContainsString('DRAFT', $this->html($letter->fresh()));
        $letter = $flow->number($this->activate('kaur_tata_usaha'), $letter->fresh());
        $this->assertSame('ISSUED', $run->fresh()->state);
        $this->assertNotNull($run->fresh()->issued_at);
        $originalName = $letter->resident->full_name;
        $letter->resident->update(['full_name' => 'Nama diubah setelah surat diterbitkan']);
        $html = $this->html($letter->fresh());
        $this->assertStringContainsString('SURAT KETERANGAN TIDAK MAMPU', $html);
        $this->assertStringContainsString($originalName, $html);
        $this->assertStringNotContainsString('Nama diubah setelah surat diterbitkan', $html);
        $this->assertStringNotContainsString('DRAFT', $html);
        $this->assertStringContainsString($letter->letter_number, $html);
        $this->assertPdfResponse($this->get(route('outgoing-letters.print', $letter->uid)));
        $flow->distribute($this->activate('operator_desa'), $letter, ['channel' => 'HAND_DELIVERY', 'destination' => $originalName]);
        $flow->archive($this->activate('kaur_tata_usaha'), $letter->fresh());
        $this->assertDatabaseHas('digital_archives', ['source_type' => OutgoingLetter::class, 'source_id' => $letter->id]);
        $this->assertSame('ARCHIVED', $letter->fresh()->status);
    }

    public function test_returned_sktm_can_be_edited_and_resubmitted_with_history(): void
    {
        $letter = $this->create();
        $flow = app(ManageOutgoingLetter::class);
        $flow->submit($this->activate('operator_desa'), $letter);
        $flow->precheck($this->activate('kasi_pemerintahan'), $letter, true);
        $flow->returnBySigner($this->activate('kepala_desa'), $letter, 'Lengkapi dasar keterangan');
        $this->activate('operator_desa');
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('openEdit', $letter->uid)
            ->set('form.supporting_reference', 'Pengantar RT dan hasil pemeriksaan lapangan desa')
            ->call('save')->assertHasNoErrors()->call('submit')->assertHasNoErrors();
        $this->assertSame('IN_PRECHECK', $letter->fresh()->status);
        $this->assertSame('Pengantar RT dan hasil pemeriksaan lapangan desa', $letter->fresh()->sktm_details['supporting_reference']);
        $history = app(LetterWorkflow::class)->run($letter)->history;
        $this->assertSame('Diajukan ulang', end($history)['event']);
        $this->assertTrue(collect($history)->contains('note', 'Lengkapi dasar keterangan'));
    }

    public function test_cross_village_resident_and_print_access_are_rejected(): void
    {
        $letter = $this->create();
        $actor = $this->activate('operator_desa');
        $otherVillage = Village::where('id', '!=', $actor->scope_id)->firstOrFail();
        $resident = $this->resident($actor)->replicate(['uid']);
        $resident->setRelations([]);
        $resident->fill(['village_id' => $otherVillage->id, 'full_name' => 'Warga desa lain', 'nik' => '7371999999999999', 'family_card_number' => '7371999999999998', 'family_card_id' => null, 'hamlet_id' => null, 'neighborhood_unit_id' => null])->save();
        try {
            app(ManageOutgoingLetter::class)->create($actor, [...$this->payload($actor), 'resident_id' => $resident->id]);
            $this->fail('Penduduk desa lain seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('resident_id', $e->errors());
        }
        $actor->update(['scope_id' => $otherVillage->id]);
        $this->get(route('outgoing-letters.print', $letter->uid))->assertForbidden();
        $this->expectException(ModelNotFoundException::class);
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('showDetail', $letter->uid);
    }

    public function test_sktm_workflow_is_configurable_and_cannot_be_skipped_or_edited_after_submission(): void
    {
        $operator = $this->activate('operator_desa');
        app(ManageLetterWorkflowSettings::class)->save($operator, $operator->scope_id, [
            'letter_type' => 'sktm', 'verifier_position_ids' => [Position::where('code', 'kaur_tata_usaha')->value('id')],
            'signer_position_id' => Position::where('code', 'sekretaris_desa')->value('id'),
        ]);
        $letter = $this->create();
        app(ManageOutgoingLetter::class)->submit($operator, $letter);
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('openEdit', $letter->uid)->assertForbidden();
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('showDetail', $letter->uid)->call('approve')->assertForbidden();
        app(ManageOutgoingLetter::class)->precheck($this->activate('kaur_tata_usaha'), $letter->fresh(), true);
        $secretary = $this->activate('sekretaris_desa');
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('showDetail', $letter->uid)->call('approve')->assertHasNoErrors();
        $this->assertSame($secretary->id, $letter->fresh()->signed_by);
        $this->assertStringContainsString('Sekretaris Desa', $this->html($letter->fresh()));
    }

    private function html(OutgoingLetter $letter): string
    {
        return view('outgoing-letters.print', ['letter' => $letter, 'presentation' => app(VillageLetterPresentation::class)->for($letter)])->render();
    }

    private function create(): OutgoingLetter
    {
        $actor = $this->activate('operator_desa');

        return app(ManageOutgoingLetter::class)->create($actor, $this->payload($actor));
    }

    private function payload(User $actor): array
    {
        return ['letter_type' => 'SKTM', 'village_id' => $actor->scope_id, 'resident_id' => $this->resident($actor)->id,
            'purpose' => 'Keringanan biaya sekolah', 'economic_condition' => 'Pendapatan keluarga tidak tetap',
            'supporting_reference' => 'Pengantar RT nomor 01 tahun 2026', 'security_level' => 'NORMAL', 'priority' => 'NORMAL'];
    }

    private function resident(User $actor): Resident
    {
        return Resident::where('village_id', $actor->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
    }

    private function activate(string $code): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $code, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
