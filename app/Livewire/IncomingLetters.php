<?php

namespace App\Livewire;

use App\Actions\ManageIncomingLetter;
use App\Models\IncomingLetter;
use App\Models\IncomingLetterAttachment;
use App\Models\LetterDisposition;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\UploadedFileMetadata;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class IncomingLetters extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $status = '';

    public string $villageSearch = '';

    public bool $formOpen = false;

    public ?string $detailUid = null;

    public array $form = [];

    public $attachment;

    public array $dispositionForm = ['recipient_id' => '', 'instruction' => '', 'due_date' => '', 'priority' => 'NORMAL'];

    public string $completionNote = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('surat_masuk.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('surat_masuk.create'), 403);
        $this->form = [
            'village_id' => $this->user()->scope_type === 'village' ? $this->user()->scope_id : '',
            'sender_name' => '', 'sender_institution' => '',
            'letter_date' => now()->toDateString(), 'received_date' => now()->toDateString(),
            'subject' => '', 'summary' => '', 'classification_code' => '',
            'security_level' => 'NORMAL', 'priority' => 'NORMAL',
        ];
        $this->attachment = null;
        $this->villageSearch = '';
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageIncomingLetter $workflow): void
    {
        $user = $this->user();
        abort_unless($user->hasPermission('surat_masuk.create'), 403);
        if ($user->scope_type === 'village') {
            $this->form['village_id'] = $user->scope_id;
        }

        $validated = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.sender_name' => ['required', 'string', 'max:255'],
            'form.sender_institution' => ['nullable', 'string', 'max:255'],
            'form.letter_date' => ['required', 'date'],
            'form.received_date' => ['required', 'date', 'after_or_equal:form.letter_date'],
            'form.subject' => ['required', 'string', 'max:255'],
            'form.summary' => ['nullable', 'string', 'max:5000'],
            'form.classification_code' => ['nullable', 'string', 'max:64'],
            'form.security_level' => ['required', 'in:NORMAL,RESTRICTED,CONFIDENTIAL'],
            'form.priority' => ['required', 'in:NORMAL,HIGH,URGENT'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $attachmentMetadata = $this->attachment ? UploadedFileMetadata::capture($this->attachment) : null;
        $letter = DB::transaction(function () use ($workflow, $user, $validated, $attachmentMetadata): IncomingLetter {
            $letter = $workflow->create($user, $validated['form']);
            if ($this->attachment) {
                $path = $this->attachment->store("administration/{$letter->village_id}/incoming/{$letter->uid}", 'local');
                IncomingLetterAttachment::query()->create([
                    'incoming_letter_id' => $letter->id,
                    'disk' => 'local',
                    'path' => $path,
                    ...$attachmentMetadata,
                    'uploaded_by' => $user->id,
                ]);
            }

            return $letter;
        });

        $this->formOpen = false;
        $this->detailUid = $letter->uid;
        $this->notice = 'Surat masuk berhasil dicatat.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedLetters()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
        $this->resetValidation();
    }

    public function register(ManageIncomingLetter $workflow): void
    {
        $letter = $this->detailLetter();
        $workflow->register($this->user(), $letter);
        $this->notice = 'Nomor agenda berhasil diterbitkan.';
    }

    public function createDisposition(ManageIncomingLetter $workflow): void
    {
        $validated = $this->validate([
            'dispositionForm.recipient_id' => ['required', 'integer', 'exists:users,id'],
            'dispositionForm.instruction' => ['required', 'string', 'max:3000'],
            'dispositionForm.due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'dispositionForm.priority' => ['required', 'in:NORMAL,HIGH,URGENT'],
        ]);
        $recipient = User::query()->findOrFail($validated['dispositionForm']['recipient_id']);
        $workflow->createDisposition($this->user(), $this->detailLetter(), $recipient, $validated['dispositionForm']);
        $this->dispositionForm = ['recipient_id' => '', 'instruction' => '', 'due_date' => '', 'priority' => 'NORMAL'];
        $this->notice = 'Disposisi berhasil dibuat.';
    }

    public function startDisposition(string $uid, ManageIncomingLetter $workflow): void
    {
        $workflow->startDisposition($this->user(), $this->detailDisposition($uid));
        $this->notice = 'Disposisi mulai diproses.';
    }

    public function completeDisposition(string $uid, ManageIncomingLetter $workflow): void
    {
        $this->validate(['completionNote' => ['required', 'string', 'max:3000']]);
        $workflow->completeDisposition($this->user(), $this->detailDisposition($uid), $this->completionNote);
        $this->completionNote = '';
        $this->notice = 'Disposisi berhasil diselesaikan.';
    }

    public function archive(ManageIncomingLetter $workflow): void
    {
        $workflow->archive($this->user(), $this->detailLetter());
        $this->notice = 'Surat masuk berhasil diarsipkan.';
    }

    public function render(AdministrationScope $scope): View
    {
        $user = $this->user();
        $query = $scope->apply($user, IncomingLetter::query(), 'incoming_letters.village_id')
            ->with(['creator', 'attachments', 'dispositions.sender', 'dispositions.recipient'])
            ->when($this->search, fn ($builder) => $builder->where(function ($nested) {
                $term = '%'.$this->search.'%';
                $nested->where('letter_number', 'like', $term)->orWhere('agenda_number', 'like', $term)
                    ->orWhere('sender_name', 'like', $term)->orWhere('subject', 'like', $term);
            }))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))
            ->latest('received_date');
        $detail = $this->detailUid ? (clone $query)->where('uid', $this->detailUid)->firstOrFail() : null;
        $villages = collect();
        if ($user->scope_type !== 'village') {
            $villages = $scope->apply($user, Village::query(), 'villages.id')
                ->when($this->villageSearch, function ($builder): void {
                    $term = '%'.$this->villageSearch.'%';
                    $builder->where(fn ($nested) => $nested->where('name', 'like', $term)->orWhere('code', 'like', $term));
                })
                ->orderBy('name')
                ->limit(50)
                ->get(['id', 'name', 'code']);
        }

        return view('livewire.incoming-letters', [
            'letters' => $query->paginate(10),
            'detail' => $detail,
            'recipients' => $user->scope_type === 'village'
                ? User::query()->where('scope_type', 'village')->where('scope_id', $user->scope_id)
                    ->where('is_active', true)->whereKeyNot($user->id)->orderBy('name')->get()
                : collect(),
            'canCreate' => $user->hasPermission('surat_masuk.create'),
            'canRegister' => $user->hasPermission('surat_masuk.register'),
            'canDisposition' => $user->hasPermission('disposisi.create'),
            'canArchive' => $user->hasPermission('surat_masuk.archive'),
            'villages' => $villages,
            'requiresVillageSelection' => $user->scope_type !== 'village',
        ]);
    }

    private function scopedLetters()
    {
        return app(AdministrationScope::class)->apply($this->user(), IncomingLetter::query(), 'incoming_letters.village_id');
    }

    private function detailLetter(): IncomingLetter
    {
        abort_unless($this->detailUid, 404);

        return $this->scopedLetters()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function detailDisposition(string $uid): LetterDisposition
    {
        return $this->detailLetter()->dispositions()->where('uid', $uid)->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
