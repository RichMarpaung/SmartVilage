<?php

namespace Tests\Feature;

use App\Actions\ManageIncomingLetter;
use App\Livewire\Dashboard;
use App\Livewire\IncomingLetters;
use App\Models\IncomingLetter;
use App\Models\IncomingLetterAttachment;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class IncomingLettersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_create_and_register_incoming_letters_with_sequential_agenda_numbers(): void
    {
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');
        $workflow = app(ManageIncomingLetter::class);

        $first = $workflow->register($operator, $workflow->create($operator, $this->payload('001/UND/VII/2026')));
        $second = $workflow->register($operator, $workflow->create($operator, $this->payload('002/UND/VII/2026')));

        $villageCode = Village::query()->findOrFail($operator->scope_id)->code;
        $this->assertSame("SM/{$villageCode}/2026/00001", $first->letter_number);
        $this->assertSame("SM/{$villageCode}/2026/00002", $second->letter_number);
        $this->assertSame('AGD/2026/00001', $first->agenda_number);
        $this->assertSame('AGD/2026/00002', $second->agenda_number);
        $this->assertSame('REGISTERED', $second->status);
        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'INCOMING_LETTER_REGISTERED',
            'subject_type' => IncomingLetter::class,
            'village_id' => $operator->scope_id,
        ]);
    }

    public function test_super_admin_must_choose_a_village_and_receives_an_automatic_letter_number(): void
    {
        $superAdmin = $this->user('super_admin');
        $village = Village::query()->firstOrFail();
        $this->actingAs($superAdmin);
        session([
            'smart_village_role' => 'super-admin',
            'smart_village_role_code' => 'super_admin',
            'smart_village_user_id' => $superAdmin->id,
            'smart_village_user_name' => $superAdmin->name,
        ]);

        Livewire::test(IncomingLetters::class)
            ->call('openCreate')
            ->set('form', collect($this->payload())->except('letter_number')->all())
            ->call('save')
            ->assertHasErrors(['form.village_id' => 'required'])
            ->set('form.village_id', $village->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Surat masuk berhasil dicatat.');

        $letter = IncomingLetter::query()->sole();
        $this->assertSame($village->id, $letter->village_id);
        $this->assertSame("SM/{$village->code}/2026/00001", $letter->letter_number);
    }

    public function test_incoming_letter_runs_from_disposition_to_archive_with_separated_roles(): void
    {
        $operator = $this->user('operator_desa');
        $head = $this->user('kepala_desa');
        $secretary = $this->user('sekretaris_desa');
        $administrationHead = $this->user('kaur_tata_usaha');
        $workflow = app(ManageIncomingLetter::class);

        $this->activate($operator, 'operator_desa');
        $letter = $workflow->register($operator, $workflow->create($operator, $this->payload()));

        $this->activate($head, 'kepala_desa');
        $disposition = $workflow->createDisposition($head, $letter, $secretary, [
            'instruction' => 'Siapkan bahan tindak lanjut.',
            'due_date' => now()->addDays(3)->toDateString(),
            'priority' => 'HIGH',
        ]);

        $this->activate($secretary, 'sekretaris_desa');
        $workflow->startDisposition($secretary, $disposition);
        $workflow->completeDisposition($secretary, $disposition, 'Bahan tindak lanjut telah disiapkan.');

        $this->assertSame('COMPLETED', $letter->fresh()->status);
        $this->activate($administrationHead, 'kaur_tata_usaha');
        $workflow->archive($administrationHead, $letter);

        $this->assertSame('ARCHIVED', $letter->fresh()->status);
        $this->assertDatabaseHas('digital_archives', ['source_type' => IncomingLetter::class, 'source_id' => $letter->id]);
        $this->assertDatabaseHas('disposition_events', ['event_type' => 'STARTED']);
        $this->assertDatabaseHas('disposition_events', ['event_type' => 'COMPLETED']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $secretary->id]);
    }

    public function test_secretary_can_forward_a_disposition_and_child_completion_finishes_the_letter(): void
    {
        $operator = $this->user('operator_desa');
        $head = $this->user('kepala_desa');
        $secretary = $this->user('sekretaris_desa');
        $administrationHead = $this->user('kaur_tata_usaha');
        $workflow = app(ManageIncomingLetter::class);

        $this->activate($operator, 'operator_desa');
        $letter = $workflow->register($operator, $workflow->create($operator, $this->payload()));
        $this->activate($head, 'kepala_desa');
        $parent = $workflow->createDisposition($head, $letter, $secretary, ['instruction' => 'Koordinasikan tindak lanjut.']);

        $this->activate($secretary, 'sekretaris_desa');
        $child = $workflow->forwardDisposition($secretary, $parent, $administrationHead, ['instruction' => 'Siapkan dokumen pendukung.']);
        $this->assertSame('FORWARDED', $parent->fresh()->status);

        $this->activate($administrationHead, 'kaur_tata_usaha');
        $workflow->completeDisposition($administrationHead, $child, 'Dokumen pendukung selesai.');

        $this->assertSame('COMPLETED', $letter->fresh()->status);
        $this->assertSame($parent->id, $child->parent_id);
    }

    public function test_operator_cannot_disposition_or_archive_and_registered_letter_cannot_be_edited(): void
    {
        $operator = $this->user('operator_desa');
        $secretary = $this->user('sekretaris_desa');
        $workflow = app(ManageIncomingLetter::class);
        $this->activate($operator, 'operator_desa');
        $letter = $workflow->register($operator, $workflow->create($operator, $this->payload()));

        try {
            $workflow->createDisposition($operator, $letter, $secretary, ['instruction' => 'Tidak boleh.']);
            $this->fail('Operator seharusnya tidak dapat membuat disposisi.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->expectException(ValidationException::class);
        $workflow->update($operator, $letter, ['subject' => 'Perubahan ilegal']);
    }

    public function test_incoming_letters_are_available_in_dashboard_and_attachment_download_is_scoped(): void
    {
        Storage::fake('local');
        $operator = $this->user('operator_desa');
        $this->activate($operator, 'operator_desa');

        Livewire::test(Dashboard::class)
            ->assertSee('Administrasi Desa')
            ->call('showPage', 'administration_incoming')
            ->assertSet('activePage', 'administration_incoming')
            ->assertSee('Surat Masuk');

        Livewire::test(IncomingLetters::class)
            ->call('openCreate')
            ->set('form', $this->payload())
            ->set('attachment', UploadedFile::fake()->create('surat-kecamatan.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Surat masuk berhasil dicatat.');

        $attachment = IncomingLetterAttachment::query()->firstOrFail();
        Storage::disk('local')->assertExists($attachment->path);
        $this->get(route('incoming-letter-attachments.show', $attachment->uid))->assertOk();
        Livewire::test(Dashboard::class)
            ->assertSee('Ringkasan Persuratan')
            ->assertSee('Belum Diregistrasi');

        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $operator->update(['scope_id' => $outsideVillage->id]);
        $this->get(route('incoming-letter-attachments.show', $attachment->uid))->assertForbidden();
    }

    private function payload(string $number = '001/PEM/VII/2026'): array
    {
        return [
            'letter_number' => $number,
            'sender_name' => 'Camat Liliraja',
            'sender_institution' => 'Kantor Kecamatan Liliraja',
            'letter_date' => '2026-07-18',
            'received_date' => '2026-07-19',
            'subject' => 'Undangan rapat koordinasi',
            'summary' => 'Rapat koordinasi pemerintahan desa.',
            'classification_code' => '005',
            'security_level' => 'NORMAL',
            'priority' => 'NORMAL',
        ];
    }

    private function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function activate(User $user, string $roleCode): void
    {
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);
    }
}
