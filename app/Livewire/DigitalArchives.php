<?php

namespace App\Livewire;

use App\Actions\ManageDigitalArchive;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\DigitalArchive;
use App\Models\User;
use App\Support\AdministrationScope;
use App\Support\UploadedFileMetadata;
use Illuminate\Contracts\View\View;
use League\Flysystem\FilesystemException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class DigitalArchives extends Component
{
    use InteractsWithAdministrationVillage, WithFileUploads, WithPagination;

    public string $search = '';

    public string $category = '';

    public string $status = '';

    public bool $formOpen = false;

    #[Url(as: 'archive', history: true, except: null)]
    public ?string $detailUid = null;

    #[Url(as: 'archive-tab', except: 'summary')]
    public string $detailTab = 'summary';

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

        if (! $this->detailUid || ! in_array($this->detailTab, ['summary', 'versions', 'retention', 'history'], true)) {
            $this->detailTab = 'summary';
        }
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
        $this->initializeAdministrationVillage();
        $this->documentFile = null;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageDigitalArchive $archives): void
    {
        $this->enforceAdministrationVillageScope();
        if (! $this->uploadIsAvailable($this->documentFile)) {
            $this->rejectUnavailableUpload('documentFile');

            return;
        }

        try {
            $validated = $this->validate([
                'form.village_id' => ['required', 'integer', 'exists:villages,id'],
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
            $scope = app(AdministrationScope::class);
            $scope->apply($this->user(), \App\Models\Village::query(), 'villages.id')->findOrFail((int) $validated['form']['village_id']);
            $metadata = UploadedFileMetadata::capture($this->documentFile);
            $path = $this->documentFile->store("administration/{$validated['form']['village_id']}/archives/uploads", 'local');
        } catch (FilesystemException) {
            $this->rejectUnavailableUpload('documentFile');

            return;
        }

        $archive = $archives->createStandalone($this->user(), $validated['form'], ['disk' => 'local', 'path' => $path, ...$metadata]);
        $this->formOpen = false;
        $this->detailUid = $archive->uid;
        $this->detailTab = 'summary';
        $this->notice = 'Dokumen berhasil disimpan sebagai arsip digital.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedArchives()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->detailTab = 'summary';
        $this->correctedText = '';
        $this->reviewingOcrUid = null;
        $this->notice = null;
    }

    public function selectDetailTab(string $tab): void
    {
        abort_unless($this->detailUid && in_array($tab, ['summary', 'versions', 'retention', 'history'], true), 404);
        $this->detailTab = $tab;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->detailTab = 'summary';
        $this->correctedText = '';
        $this->reviewingOcrUid = null;
        $this->resetValidation();
    }

    public function addVersion(ManageDigitalArchive $archives): void
    {
        if (! $this->uploadIsAvailable($this->versionFile)) {
            $this->rejectUnavailableUpload('versionFile');

            return;
        }

        $archive = $this->detailArchive();

        try {
            $this->validate(['versionFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:20480']]);
            $metadata = UploadedFileMetadata::capture($this->versionFile);
            $path = $this->versionFile->store("administration/{$archive->village_id}/archives/{$archive->uid}", 'local');
        } catch (FilesystemException) {
            $this->rejectUnavailableUpload('versionFile');

            return;
        }

        $archives->addVersion($this->user(), $archive, ['disk' => 'local', 'path' => $path, ...$metadata]);
        $this->versionFile = null;
        $this->detailTab = 'versions';
        $this->notice = 'Versi arsip baru berhasil ditambahkan.';
    }

    public function runOcr(string $versionUid, ManageDigitalArchive $archives): void
    {
        $version = $this->detailArchive()->versions()->where('uid', $versionUid)->firstOrFail();
        $archives->queueOcr($this->user(), $version);
        $this->detailTab = 'versions';
        $this->notice = 'Dokumen masuk antrean OCR.';
    }

    public function openOcrReview(string $jobUid): void
    {
        abort_unless($this->user()->hasPermission('arsip_digital.manage'), 403);
        $job = $this->detailArchive()->ocrJobs()->where('ocr_jobs.uid', $jobUid)->firstOrFail();
        $this->correctedText = $job->corrected_text ?: $job->raw_text ?: '';
        $this->reviewingOcrUid = $job->uid;
        $this->detailTab = 'versions';
    }

    public function confirmOcr(string $jobUid, ManageDigitalArchive $archives): void
    {
        abort_unless($this->user()->hasPermission('arsip_digital.manage'), 403);
        $this->validate(['correctedText' => ['required', 'string', 'max:200000']]);
        $job = $this->detailArchive()->ocrJobs()->where('ocr_jobs.uid', $jobUid)->firstOrFail();
        $archives->confirmOcr($this->user(), $job, $this->correctedText);
        $this->correctedText = '';
        $this->reviewingOcrUid = null;
        $this->notice = 'Hasil OCR telah dikonfirmasi dan dapat dicari.';
    }

    public function decideRetention(ManageDigitalArchive $archives): void
    {
        $this->detailTab = 'retention';
        $decision = $this->retentionForm['decision'] ?? 'KEEP';
        $validated = $this->validate([
            'retentionForm.decision' => ['required', 'in:KEEP,EXTEND,ARCHIVE,PROPOSE_DESTRUCTION'],
            'retentionForm.reason' => ['required', 'string', 'max:3000'],
            'retentionForm.new_date' => $decision === 'EXTEND'
                ? ['required', 'date', 'after:today']
                : ['nullable'],
        ], [
            'retentionForm.reason.required' => 'Alasan keputusan wajib diisi.',
            'retentionForm.new_date.required' => 'Tanggal retensi baru wajib diisi untuk keputusan perpanjangan.',
            'retentionForm.new_date.after' => 'Tanggal retensi baru harus setelah hari ini.',
        ]);
        $newDate = $decision === 'EXTEND' ? data_get($validated, 'retentionForm.new_date') : null;
        $archives->decideRetention($this->user(), $this->detailArchive(), $decision, $validated['retentionForm']['reason'], $newDate);
        $this->retentionForm = ['decision' => 'KEEP', 'reason' => '', 'new_date' => ''];
        $this->notice = 'Keputusan berhasil disimpan dan tercatat dalam riwayat retensi.';
    }

    public function render(AdministrationScope $scope): View
    {
        $user = $this->user();
        $relations = ['versions.ocrJobs.reviewer', 'retentionDecisions.decider', 'source'];
        $query = $scope->apply($user, DigitalArchive::query(), 'digital_archives.village_id')
            ->with($relations)
            ->when($this->search, fn ($builder) => $builder->where(function ($nested) {
                $term = '%'.$this->search.'%';
                $nested->where('archive_number', 'like', $term)->orWhere('title', 'like', $term)
                    ->orWhere('classification_code', 'like', $term)->orWhere('search_text', 'like', $term);
            }))
            ->when($this->category, fn ($builder) => $builder->where('category', $this->category))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))
            ->latest('document_date');
        $detail = $this->detailUid
            ? $scope->apply($user, DigitalArchive::query(), 'digital_archives.village_id')
                ->with($relations)
                ->where('uid', $this->detailUid)
                ->first()
            : null;

        if ($this->detailUid && ! $detail) {
            $this->detailUid = null;
            $this->detailTab = 'summary';
            $this->notice = 'Arsip tidak lagi tersedia atau berada di luar cakupan akses Anda.';
        }

        return view('livewire.digital-archives', [
            'archives' => $query->paginate(12), 'detail' => $detail,
            'canUpload' => $user->hasPermission('arsip_digital.upload'),
            'canManage' => $user->hasPermission('arsip_digital.manage'),
            'canRetentionReview' => $user->hasPermission('arsip_digital.retention_review'),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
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

    private function uploadIsAvailable(mixed $upload): bool
    {
        if (! $upload instanceof TemporaryUploadedFile) {
            return true;
        }

        try {
            return $upload->exists();
        } catch (FilesystemException) {
            return false;
        }
    }

    private function rejectUnavailableUpload(string $property): void
    {
        $this->{$property} = null;
        $this->addError($property, 'File unggahan sementara sudah tidak tersedia. Silakan pilih ulang file, lalu simpan kembali.');
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
