<?php

namespace App\Livewire;

use App\Actions\ManageArchiveFolders;
use App\Actions\ManageOutgoingLetter;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\OutgoingLetter;
use App\Models\OutgoingLetterVersion;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\UploadedFileMetadata;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class OutgoingLetters extends Component
{
    use InteractsWithAdministrationVillage, WithFileUploads, WithPagination;

    public string $search = '';

    public string $status = '';

    public bool $formOpen = false;

    public ?string $detailUid = null;

    public array $form = [];

    public $documentFile;

    public $distributionProof;

    public string $reviewNote = '';

    public array $distributionForm = ['channel' => 'HAND_DELIVERY', 'destination' => '', 'notes' => ''];

    public string $archiveFolderId = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('surat_keluar.view'), 403);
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
        abort_unless($this->user()->hasPermission('surat_keluar.create'), 403);
        $this->form = [
            'recipient_name' => '', 'recipient_institution' => '', 'recipient_address' => '',
            'subject' => '', 'body' => '', 'classification_code' => '',
            'security_level' => 'NORMAL', 'priority' => 'NORMAL', 'signer_id' => '',
        ];
        $this->initializeAdministrationVillage();
        $this->form['signer_id'] = $this->heads()->first()?->id ?? '';
        $this->documentFile = null;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageOutgoingLetter $workflow): void
    {
        $this->enforceAdministrationVillageScope();
        $validated = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.recipient_name' => ['required', 'string', 'max:255'],
            'form.recipient_institution' => ['nullable', 'string', 'max:255'],
            'form.recipient_address' => ['nullable', 'string', 'max:2000'],
            'form.subject' => ['required', 'string', 'max:255'],
            'form.body' => ['required', 'string', 'max:30000'],
            'form.classification_code' => ['nullable', 'string', 'max:64'],
            'form.security_level' => ['required', 'in:NORMAL,RESTRICTED,CONFIDENTIAL'],
            'form.priority' => ['required', 'in:NORMAL,HIGH,URGENT'],
            'form.signer_id' => ['required', 'integer', 'exists:users,id'],
            'documentFile' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);
        $letter = $workflow->create($this->user(), $validated['form']);
        if ($this->documentFile) {
            $this->storeVersion($letter, 'DRAFT');
        }
        $this->formOpen = false;
        $this->detailUid = $letter->uid;
        $this->notice = 'Draft surat keluar berhasil dibuat.';
    }

    public function showDetail(string $uid): void
    {
        $letter = $this->scopedLetters()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->archiveFolderId = (string) app(ManageArchiveFolders::class)
            ->defaultFolder($letter->village_id, 'OUTGOING_LETTER')->id;
        $this->notice = null;
        $this->reviewNote = '';
        $this->distributionForm = [
            'channel' => 'HAND_DELIVERY',
            'destination' => $letter->recipient_institution ?: $letter->recipient_name,
            'notes' => '',
        ];
    }

    public function submit(ManageOutgoingLetter $workflow): void
    {
        $workflow->submit($this->user(), $this->detailLetter());
        $this->notice = 'Draft diajukan kepada Kaur Tata Usaha.';
    }

    public function precheck(bool $accepted, ManageOutgoingLetter $workflow): void
    {
        $workflow->precheck($this->user(), $this->detailLetter(), $accepted, $this->reviewNote);
        $this->reviewNote = '';
        $this->notice = $accepted ? 'Pemeriksaan awal selesai.' : 'Draft dikembalikan untuk diperbaiki.';
    }

    public function review(bool $accepted, ManageOutgoingLetter $workflow): void
    {
        $workflow->review($this->user(), $this->detailLetter(), $accepted, $this->reviewNote);
        $this->reviewNote = '';
        $this->notice = $accepted ? 'Surat diteruskan kepada Kepala Desa.' : 'Draft dikembalikan untuk diperbaiki.';
    }

    public function approve(ManageOutgoingLetter $workflow): void
    {
        $workflow->approve($this->user(), $this->detailLetter());
        $this->notice = 'Surat keluar disetujui.';
    }

    public function sign(ManageOutgoingLetter $workflow): void
    {
        $workflow->sign($this->user(), $this->detailLetter());
        $this->notice = 'Tanda tangan lokal telah dicatat.';
    }

    public function number(ManageOutgoingLetter $workflow): void
    {
        $workflow->number($this->user(), $this->detailLetter());
        $this->notice = 'Nomor surat berhasil diterbitkan.';
    }

    public function distribute(ManageOutgoingLetter $workflow): void
    {
        $validated = $this->validate([
            'distributionForm.channel' => ['required', 'in:HAND_DELIVERY,EMAIL,POST,COURIER,OTHER'],
            'distributionForm.destination' => ['required', 'string', 'max:255'],
            'distributionForm.notes' => ['nullable', 'string', 'max:2000'],
            'distributionProof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $letter = $this->detailLetter();
        $distribution = $workflow->distribute($this->user(), $letter, $validated['distributionForm']);
        if ($this->distributionProof) {
            $path = $this->distributionProof->store("administration/{$letter->village_id}/outgoing/{$letter->uid}/distribution-proofs", 'local');
            $distribution->update(['proof_disk' => 'local', 'proof_path' => $path]);
        }
        $this->distributionForm = ['channel' => 'HAND_DELIVERY', 'destination' => '', 'notes' => ''];
        $this->distributionProof = null;
        $this->notice = 'Distribusi surat berhasil dicatat.';
    }

    public function archive(ManageOutgoingLetter $workflow): void
    {
        $this->validate(['archiveFolderId' => ['required', 'integer', 'exists:archive_folders,id']]);
        $workflow->archive($this->user(), $this->detailLetter(), (int) $this->archiveFolderId);
        $this->notice = 'Surat keluar berhasil diarsipkan.';
    }

    public function uploadVersion(): void
    {
        abort_unless($this->user()->hasPermission('surat_keluar.update'), 403);
        $this->validate(['documentFile' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240']]);
        $letter = $this->detailLetter();
        abort_unless(in_array($letter->status, ['DRAFT', 'REVISION_REQUIRED'], true), 403);
        $this->storeVersion($letter, 'DRAFT');
        $this->documentFile = null;
        $this->notice = 'Versi dokumen berhasil diunggah.';
    }

    public function render(AdministrationScope $scope): View
    {
        $user = $this->user();
        $query = $scope->apply($user, OutgoingLetter::query(), 'outgoing_letters.village_id')
            ->with(['creator', 'signer', 'versions', 'distributions'])
            ->when($this->search, fn ($builder) => $builder->where(function ($nested) {
                $term = '%'.$this->search.'%';
                $nested->where('letter_number', 'like', $term)->orWhere('recipient_name', 'like', $term)
                    ->orWhere('recipient_institution', 'like', $term)->orWhere('subject', 'like', $term);
            }))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))
            ->latest();
        $detail = $this->detailUid ? (clone $query)->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.outgoing-letters', [
            'letters' => $query->paginate(10), 'detail' => $detail, 'heads' => $this->heads(),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'canCreate' => $user->hasPermission('surat_keluar.create'),
            'canUpdate' => $user->hasPermission('surat_keluar.update'),
            'canPrecheck' => $user->hasPermission('surat_keluar.precheck'),
            'canReview' => $user->hasPermission('surat_keluar.review'),
            'canApprove' => $user->hasPermission('surat_keluar.approve'),
            'canSign' => $user->hasPermission('surat_keluar.sign'),
            'canNumber' => $user->hasPermission('surat_keluar.number'),
            'canDistribute' => $user->hasPermission('surat_keluar.distribute'),
            'canArchive' => $user->hasPermission('surat_keluar.archive'),
            'archiveFolderOptions' => $detail ? app(ManageArchiveFolders::class)->options($detail->village_id) : [],
        ]);
    }

    private function storeVersion(OutgoingLetter $letter, string $stage): void
    {
        DB::transaction(function () use ($letter, $stage): void {
            $locked = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);
            $next = ($locked->versions()->max('version_number') ?? 0) + 1;
            $metadata = UploadedFileMetadata::capture($this->documentFile);
            $path = $this->documentFile->store("administration/{$locked->village_id}/outgoing/{$locked->uid}", 'local');
            OutgoingLetterVersion::query()->create([
                'outgoing_letter_id' => $locked->id, 'version_number' => $next, 'stage' => $stage,
                'disk' => 'local', 'path' => $path, ...$metadata, 'created_by' => $this->user()->id,
            ]);
        });
    }

    private function heads()
    {
        $villageId = (int) ($this->form['village_id'] ?? ($this->user()->scope_type === 'village' ? $this->user()->scope_id : 0));

        return User::query()->where('scope_type', 'village')->where('scope_id', $villageId)
            ->where('is_active', true)->whereHas('roles', fn ($query) => $query->where('code', 'kepala_desa'))->orderBy('name')->get();
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->form['signer_id'] = $village ? $this->heads()->first()?->id ?? '' : '';
    }

    private function scopedLetters()
    {
        return app(AdministrationScope::class)->apply($this->user(), OutgoingLetter::query(), 'outgoing_letters.village_id');
    }

    private function detailLetter(): OutgoingLetter
    {
        abort_unless($this->detailUid, 404);

        return $this->scopedLetters()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
