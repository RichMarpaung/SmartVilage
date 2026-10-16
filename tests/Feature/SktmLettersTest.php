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
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\LetterWorkflow;
use App\Support\VillageLetterPresentation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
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

    public function test_sktm_is_automatically_numbered_when_signed_and_can_be_printed_and_archived(): void
    {
        $letter = $this->create();
        $flow = app(ManageOutgoingLetter::class);
        $flow->submit($this->activate('operator_desa'), $letter);
        $flow->precheck($this->activate('kasi_pemerintahan'), $letter->fresh(), true);
        $head = $this->activate('kepala_desa');
        $this->assertFalse($head->hasPermission('surat_keluar.number'));
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('showDetail', $letter->uid)
            ->assertSee('Nomor surat otomatis diterbitkan')
            ->call('approve')->assertHasNoErrors()
            ->assertSee('SKTM ditandatangani dan nomor surat otomatis diterbitkan. Surat siap dicetak.')
            ->assertSee('Unduh / Cetak SKTM')->assertDontSee('Terbitkan Nomor Surat');
        $letter = $letter->fresh();
        $this->assertSame('NUMBERED', $letter->status);
        $this->assertSame($head->id, $letter->numbered_by);
        $this->assertStringStartsWith('400.12/001/Kec.'.$letter->village->district->name.'/', $letter->letter_number);
        $this->assertStringEndsWith('/'.now()->year, $letter->letter_number);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'OUTGOING_LETTER_NUMBERED', 'subject_id' => $letter->id, 'actor_id' => $head->id]);
        $this->assertDatabaseMissing('notifications', ['data->outgoing_letter_uid' => $letter->uid, 'data->event' => 'NUMBERING_REQUESTED']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $letter->created_by, 'data->outgoing_letter_uid' => $letter->uid, 'data->event' => 'ISSUED']);
        $run = app(LetterWorkflow::class)->run($letter);
        $this->assertFalse(collect($run->history)->contains('event', 'Menunggu penomoran'));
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
        $this->assertSame('NUMBERED', $letter->fresh()->status);
        $this->assertSame($secretary->id, $letter->fresh()->numbered_by);
        $this->assertStringContainsString('Sekretaris Desa', $this->html($letter->fresh()));
    }

    public function test_automatic_sktm_numbers_share_the_outgoing_sequence_and_cannot_be_issued_twice(): void
    {
        $flow = app(ManageOutgoingLetter::class);
        $first = $this->create();
        $flow->submit($this->activate('operator_desa'), $first);
        $flow->precheck($this->activate('kasi_pemerintahan'), $first->fresh(), true);
        $head = $this->activate('kepala_desa');
        $flow->approve($head, $first->fresh());
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])->call('showDetail', $first->uid)
            ->call('approve')->assertForbidden();
        $flow->sign($head, $first->fresh());
        $this->assertSame(1, $first->fresh()->number_sequence);
        $this->assertDatabaseHas('letter_number_sequences', ['village_id' => $first->village_id, 'type' => 'OUTGOING_LETTER', 'year' => now()->year, 'current_number' => 1]);

        $general = OutgoingLetter::create(['village_id' => $first->village_id, 'letter_type' => 'GENERAL',
            'recipient_name' => 'Kecamatan', 'subject' => 'Surat keluar umum', 'body' => 'Isi surat',
            'classification_code' => '005', 'status' => 'SIGNED', 'signer_id' => $head->id,
            'signed_by' => $head->id, 'signed_at' => now(), 'created_by' => $first->created_by]);
        $flow->number($this->activate('kaur_tata_usaha'), $general);
        $this->assertSame(2, $general->fresh()->number_sequence);

        $second = $this->create();
        $flow->submit($this->activate('operator_desa'), $second);
        $flow->precheck($this->activate('kasi_pemerintahan'), $second->fresh(), true);
        $flow->approve($this->activate('kepala_desa'), $second->fresh());
        $this->assertSame(3, $second->fresh()->number_sequence);
    }

    public function test_legacy_approved_sktm_is_automatically_numbered_when_signed(): void
    {
        $letter = $this->create();
        $letter->update(['status' => 'APPROVED']);
        $head = $this->activate('kepala_desa');
        app(ManageOutgoingLetter::class)->sign($head, $letter);
        $this->assertSame('NUMBERED', $letter->fresh()->status);
        $this->assertNotNull($letter->fresh()->letter_number);
        $this->assertSame($head->id, $letter->fresh()->signed_by);
    }

    public function test_other_village_signer_cannot_sign_or_allocate_a_sktm_number(): void
    {
        $letter = $this->create();
        $flow = app(ManageOutgoingLetter::class);
        $flow->submit($this->activate('operator_desa'), $letter);
        $flow->precheck($this->activate('kasi_pemerintahan'), $letter->fresh(), true);
        $head = $this->activate('kepala_desa');
        $head->update(['scope_id' => Village::where('id', '!=', $letter->village_id)->value('id')]);
        try {
            $flow->approve($head, $letter->fresh());
            $this->fail('Penandatangan dari desa lain harus ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame('PENDING_APPROVAL', $letter->fresh()->status);
        $this->assertNull($letter->fresh()->letter_number);
        $this->assertDatabaseMissing('letter_number_sequences', ['village_id' => $letter->village_id, 'type' => 'OUTGOING_LETTER']);
    }

    public function test_signing_and_automatic_numbering_are_rolled_back_together_on_failure(): void
    {
        $letter = $this->create();
        $flow = app(ManageOutgoingLetter::class);
        $flow->submit($this->activate('operator_desa'), $letter);
        $flow->precheck($this->activate('kasi_pemerintahan'), $letter->fresh(), true);
        UserActivityLog::creating(function (UserActivityLog $log): void {
            if ($log->action === 'OUTGOING_LETTER_NUMBERED') {
                throw new \RuntimeException('Pencatatan audit gagal');
            }
        });
        try {
            $flow->approve($this->activate('kepala_desa'), $letter->fresh());
            $this->fail('Kegagalan penerbitan harus membatalkan tanda tangan.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Pencatatan audit gagal', $e->getMessage());
        }
        $letter->refresh();
        $this->assertSame('PENDING_APPROVAL', $letter->status);
        $this->assertNull($letter->signed_at);
        $this->assertNull($letter->letter_number);
        $this->assertSame('SIGNING', app(LetterWorkflow::class)->run($letter)->state);
        $this->assertDatabaseMissing('letter_number_sequences', ['village_id' => $letter->village_id, 'type' => 'OUTGOING_LETTER']);
    }

    public function test_existing_signed_sktm_can_still_be_numbered_by_the_administration_officer(): void
    {
        $letter = $this->create();
        $head = $this->activate('kepala_desa');
        $letter->update(['status' => 'SIGNED', 'signed_by' => $head->id, 'signed_at' => now()]);
        $numbered = app(ManageOutgoingLetter::class)->number($this->activate('kaur_tata_usaha'), $letter);
        $this->assertSame('NUMBERED', $numbered->status);
        $this->assertNotNull($numbered->letter_number);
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
