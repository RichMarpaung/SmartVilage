<?php

namespace Tests\Feature;

use App\Actions\ManageOutgoingLetter;
use App\Livewire\Dashboard;
use App\Livewire\OutgoingLetters;
use App\Models\OutgoingLetter;
use App\Models\OutgoingLetterVersion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OutgoingLettersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_outgoing_letter_runs_end_to_end_with_separated_roles(): void
    {
        $workflow = app(ManageOutgoingLetter::class);
        $operator = $this->user('operator_desa');
        $administrationHead = $this->user('kaur_tata_usaha');
        $secretary = $this->user('sekretaris_desa');
        $head = $this->user('kepala_desa');

        $this->activate($operator, 'operator_desa');
        $letter = $workflow->create($operator, $this->payload($head));
        $workflow->submit($operator, $letter);

        $this->activate($administrationHead, 'kaur_tata_usaha');
        $workflow->precheck($administrationHead, $letter, true);
        $this->activate($secretary, 'sekretaris_desa');
        $workflow->review($secretary, $letter, true);
        $this->activate($head, 'kepala_desa');
        $workflow->approve($head, $letter);
        $workflow->sign($head, $letter);

        $this->activate($administrationHead, 'kaur_tata_usaha');
        $letter = $workflow->number($administrationHead, $letter);
        $this->assertSame('005/001/73.12.02.2005/2026', $letter->letter_number);

        $this->activate($operator, 'operator_desa');
        $workflow->distribute($operator, $letter, [
            'channel' => 'HAND_DELIVERY',
            'destination' => 'Kantor Kecamatan Liliraja',
            'notes' => 'Diterima petugas loket.',
        ]);
        $this->activate($administrationHead, 'kaur_tata_usaha');
        $workflow->archive($administrationHead, $letter);

        $this->assertSame('ARCHIVED', $letter->fresh()->status);
        $this->assertDatabaseHas('digital_archives', ['source_type' => OutgoingLetter::class, 'source_id' => $letter->id]);
        $this->assertDatabaseHas('letter_distributions', ['outgoing_letter_id' => $letter->id, 'channel' => 'HAND_DELIVERY']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $administrationHead->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $secretary->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $head->id]);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'OUTGOING_LETTER_ARCHIVED', 'subject_type' => OutgoingLetter::class]);
    }

    public function test_precheck_can_request_revision_and_operator_can_resubmit(): void
    {
        $workflow = app(ManageOutgoingLetter::class);
        $operator = $this->user('operator_desa');
        $administrationHead = $this->user('kaur_tata_usaha');
        $head = $this->user('kepala_desa');

        $this->activate($operator, 'operator_desa');
        $letter = $workflow->create($operator, $this->payload($head));
        $workflow->submit($operator, $letter);

        $this->activate($administrationHead, 'kaur_tata_usaha');
        $workflow->precheck($administrationHead, $letter, false, 'Perbaiki alamat tujuan.');
        $this->assertSame('REVISION_REQUIRED', $letter->fresh()->status);

        $this->activate($operator, 'operator_desa');
        $workflow->update($operator, $letter, ['recipient_address' => 'Alamat tujuan yang lengkap.']);
        $workflow->submit($operator, $letter);

        $this->assertSame('IN_PRECHECK', $letter->fresh()->status);
        $this->assertNull($letter->fresh()->revision_note);
    }

    public function test_revision_requires_note_and_roles_cannot_skip_workflow(): void
    {
        $workflow = app(ManageOutgoingLetter::class);
        $operator = $this->user('operator_desa');
        $administrationHead = $this->user('kaur_tata_usaha');
        $head = $this->user('kepala_desa');

        $this->activate($operator, 'operator_desa');
        $letter = $workflow->create($operator, $this->payload($head));
        $workflow->submit($operator, $letter);
        $this->activate($administrationHead, 'kaur_tata_usaha');

        try {
            $workflow->precheck($administrationHead, $letter, false);
            $this->fail('Catatan revisi seharusnya wajib.');
        } catch (ValidationException) {
            $this->assertSame('IN_PRECHECK', $letter->fresh()->status);
        }

        $this->activate($operator, 'operator_desa');
        $this->expectException(HttpException::class);
        $workflow->approve($operator, $letter);
    }

    public function test_outgoing_letter_numbers_are_sequential_per_village_and_year(): void
    {
        $workflow = app(ManageOutgoingLetter::class);
        $first = $this->advanceToSigned($workflow, 'Undangan pertama');
        $second = $this->advanceToSigned($workflow, 'Undangan kedua');
        $administrationHead = $this->user('kaur_tata_usaha');
        $this->activate($administrationHead, 'kaur_tata_usaha');

        $this->assertStringStartsWith('005/001/', $workflow->number($administrationHead, $first)->letter_number);
        $this->assertStringStartsWith('005/002/', $workflow->number($administrationHead, $second)->letter_number);
    }

    public function test_outgoing_letter_ui_stores_private_versions_and_exposes_authorized_printing(): void
    {
        Storage::fake('local');
        $operator = $this->user('operator_desa');
        $head = $this->user('kepala_desa');
        $this->activate($operator, 'operator_desa');
        session(['smart_village_user_id' => $operator->id, 'smart_village_user_name' => $operator->name]);

        Livewire::test(Dashboard::class)
            ->assertSee('Surat Keluar')
            ->call('showPage', 'administration_outgoing')
            ->assertSet('activePage', 'administration_outgoing')
            ->assertSee('Buat Draft');

        Livewire::test(OutgoingLetters::class)
            ->call('openCreate')
            ->set('form', $this->payload($head))
            ->set('documentFile', UploadedFile::fake()->create('draft-surat.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Draft surat keluar berhasil dibuat.');

        $letter = OutgoingLetter::query()->firstOrFail();
        $version = OutgoingLetterVersion::query()->firstOrFail();
        Storage::disk('local')->assertExists($version->path);
        $this->get(route('outgoing-letter-versions.show', $version->uid))->assertOk();
        $this->assertPdfResponse(
            $this->get(route('outgoing-letters.print', $letter->uid)),
            "surat-keluar-{$letter->uid}.pdf",
        );
        Livewire::test(OutgoingLetters::class)
            ->assertSee($letter->subject)
            ->assertSee('Draft');
    }

    private function advanceToSigned(ManageOutgoingLetter $workflow, string $subject): OutgoingLetter
    {
        $operator = $this->user('operator_desa');
        $administrationHead = $this->user('kaur_tata_usaha');
        $secretary = $this->user('sekretaris_desa');
        $head = $this->user('kepala_desa');
        $this->activate($operator, 'operator_desa');
        $letter = $workflow->create($operator, [...$this->payload($head), 'subject' => $subject]);
        $workflow->submit($operator, $letter);
        $this->activate($administrationHead, 'kaur_tata_usaha');
        $workflow->precheck($administrationHead, $letter, true);
        $this->activate($secretary, 'sekretaris_desa');
        $workflow->review($secretary, $letter, true);
        $this->activate($head, 'kepala_desa');
        $workflow->approve($head, $letter);
        $workflow->sign($head, $letter);

        return $letter;
    }

    private function payload(User $head): array
    {
        return [
            'recipient_name' => 'Camat Liliraja',
            'recipient_institution' => 'Kantor Kecamatan Liliraja',
            'recipient_address' => 'Liliraja, Kabupaten Soppeng',
            'subject' => 'Undangan rapat koordinasi',
            'body' => 'Dengan hormat, kami mengundang Bapak/Ibu untuk menghadiri rapat koordinasi.',
            'classification_code' => '005',
            'security_level' => 'NORMAL',
            'priority' => 'NORMAL',
            'signer_id' => $head->id,
        ];
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function activate(User $user, string $roleCode): void
    {
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $roleCode]);
    }
}
