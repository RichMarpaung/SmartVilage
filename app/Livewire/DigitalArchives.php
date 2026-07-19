<?php

namespace App\Livewire;

use App\Actions\ManageDigitalArchive;
use App\Models\DigitalArchive;
use App\Models\User;
use App\Support\AdministrationScope;
use App\Support\UploadedFileMetadata;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class DigitalArchives extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $category = '';

    public string $status = '';

    public bool $formOpen = false;

    public ?string $detailUid = null;

    public array $form = [];

    public $documentFile;

    public $versionFile;

    public string $correctedText = '';

    public ?string $reviewingOcrUid = null;

    public array $retentionForm = ['decision' => 'KEEP', 'reason' => '', 'new_date' => ''];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('arsip_digital.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('arsip_digital.upload'), 403);
        $this->form = [
            'title' => '', 'category' => 'OTHER', 'document_number' => '',
            'document_date' => now()->toDateString(), 'classification_code' => '',
            'description' => '', 'access_level' => 'INTERNAL',
            'retention_until' => now()->addYears(config('administration.default_retention_years'))->toDateString(),
        ];
        $this->documentFile = null;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageDigitalArchive $archives): void
    {
        $validated = $this->validate([
            'form.title' => ['required', 'string', 'max:255'],
            'form.category' => ['required', 'in:DECREE,VILLAGE_REGULATION,REPORT,MINUTES,AGREEMENT,OTHER'],
            'form.document_number' => ['nullable', 'string', 'max:255'],
            'form.document_date' => ['nullable', 'date'],
            'form.classification_code' => ['nullable', 'string', 'max:64'],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.access_level' => ['required', 'in:PUBLIC,INTERNAL,RESTRICTED,CONFIDENTIAL'],
            'form.retention_until' => ['nullable', 'date'],
            'documentFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:20480'],
        ]);
        $metadata = UploadedFileMetadata::capture($this->documentFile);
        $path = $this->documentFile->store("administration/{$this->user()->scope_id}/archives/uploads", 'local');
        $archive = $archives->createStandalone($this->user(), $validated['form'], ['disk' => 'local', 'path' => $path, ...$metadata]);
        $this->formOpen = false;
        $this->detailUid = $archive->uid;
        $this->notice = 'Dokumen berhasil disimpan sebagai arsip digital.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedArchives()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->correctedText = '';
        $this->reviewingOcrUid = null;
        $this->notice = null;
    }

    public function addVersion(ManageDigitalArchive $archives): void
    {
        $this->validate(['versionFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:20480']]);
        $archive = $this->detailArchive();
        $metadata = UploadedFileMetadata::capture($this->versionFile);
        $path = $this->versionFile->store("administration/{$archive->village_id}/archives/{$archive->uid}", 'local');
        $archives->addVersion($this->user(), $archive, ['disk' => 'local', 'path' => $path, ...$metadata]);
        $this->versionFile = null;
        $this->notice = 'Versi arsip baru berhasil ditambahkan.';
    }

    public function runOcr(string $versionUid, ManageDigitalArchive $archives): void
    {
        $version = $this->detailArchive()->versions()->where('uid', $versionUid)->firstOrFail();
        $archives->queueOcr($this->user(), $version);
        $this->notice = 'Dokumen masuk antrean OCR.';
    }

    public function openOcrReview(string $jobUid): void
    {
        $job = $this->detailArchive()->ocrJobs()->where('ocr_jobs.uid', $jobUid)->firstOrFail();
        $this->correctedText = $job->corrected_text ?: $job->raw_text ?: '';
        $this->reviewingOcrUid = $job->uid;
    }

    public function confirmOcr(string $jobUid, ManageDigitalArchive $archives): void
    {
        $this->validate(['correctedText' => ['required', 'string', 'max:200000']]);
        $job = $this->detailArchive()->ocrJobs()->where('ocr_jobs.uid', $jobUid)->firstOrFail();
        $archives->confirmOcr($this->user(), $job, $this->correctedText);
        $this->correctedText = '';
        $this->reviewingOcrUid = null;
        $this->notice = 'Hasil OCR telah dikonfirmasi dan dapat dicari.';
    }

    public function decideRetention(ManageDigitalArchive $archives): void
    {
        $validated = $this->validate([
            'retentionForm.decision' => ['required', 'in:KEEP,EXTEND,ARCHIVE,PROPOSE_DESTRUCTION'],
            'retentionForm.reason' => ['required', 'string', 'max:3000'],
            'retentionForm.new_date' => ['nullable', 'date', 'after:today'],
        ]);
        $archives->decideRetention($this->user(), $this->detailArchive(), $validated['retentionForm']['decision'], $validated['retentionForm']['reason'], $validated['retentionForm']['new_date'] ?: null);
        $this->retentionForm = ['decision' => 'KEEP', 'reason' => '', 'new_date' => ''];
        $this->notice = 'Keputusan retensi berhasil dicatat.';
    }

    public function render(AdministrationScope $scope): View
    {
        $user = $this->user();
        $query = $scope->apply($user, DigitalArchive::query(), 'digital_archives.village_id')
            ->with(['versions.ocrJobs', 'retentionDecisions', 'source'])
            ->when($this->search, fn ($builder) => $builder->where(function ($nested) {
                $term = '%'.$this->search.'%';
                $nested->where('archive_number', 'like', $term)->orWhere('title', 'like', $term)
                    ->orWhere('classification_code', 'like', $term)->orWhere('search_text', 'like', $term);
            }))
            ->when($this->category, fn ($builder) => $builder->where('category', $this->category))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))
            ->latest('document_date');
        $detail = $this->detailUid ? (clone $query)->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.digital-archives', [
            'archives' => $query->paginate(12), 'detail' => $detail,
            'canUpload' => $user->hasPermission('arsip_digital.upload'),
            'canManage' => $user->hasPermission('arsip_digital.manage'),
            'canRetentionReview' => $user->hasPermission('arsip_digital.retention_review'),
        ]);
    }

    private function scopedArchives()
    {
        return app(AdministrationScope::class)->apply($this->user(), DigitalArchive::query(), 'digital_archives.village_id');
    }

    private function detailArchive(): DigitalArchive
    {
        abort_unless($this->detailUid, 404);

        return $this->scopedArchives()->where('uid', $this->detailUid)->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
