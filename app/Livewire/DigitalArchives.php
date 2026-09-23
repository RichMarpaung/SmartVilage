<?php

namespace App\Livewire;

use App\Actions\ManageArchiveFolders;
use App\Actions\ManageDigitalArchive;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\ArchiveFolder;
use App\Models\DigitalArchive;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\ArchiveAccess;
use App\Support\UploadedFileMetadata;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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

    #[Url(as: 'folder', history: true, except: null)]
    public ?string $folderUid = null;

    public string $archiveVillageId = '';

    public string $archiveVillageSearch = '';

    public string $selectedArchiveVillageLabel = '';

    public bool $formOpen = false;

    public bool $folderFormOpen = false;

    public string $folderName = '';

    public string $folderParentId = '';

    public string $moveArchiveFolderId = '';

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

        if ($this->user()->scope_type === 'village') {
            $this->archiveVillageId = (string) $this->user()->scope_id;
            app(ManageArchiveFolders::class)->ensureDefaults((int) $this->archiveVillageId);
        }

        if (! $this->detailUid || ! in_array($this->detailTab, ['summary', 'versions', 'retention', 'history'], true)) {
            $this->detailTab = 'summary';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedArchiveVillageId(): void
    {
        $this->folderUid = null;
        $this->resetPage();
        if ($this->archiveVillageId !== '') {
            app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id')
                ->findOrFail((int) $this->archiveVillageId);
            app(ManageArchiveFolders::class)->ensureDefaults((int) $this->archiveVillageId);
        }
    }

    public function updatedArchiveVillageSearch(): void
    {
        if ($this->archiveVillageSearch === $this->selectedArchiveVillageLabel) {
            return;
        }

        $this->archiveVillageId = '';
        $this->selectedArchiveVillageLabel = '';
        $this->updatedArchiveVillageId();
    }

    public function selectArchiveVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->archiveVillageId = (string) $village->id;
        $this->archiveVillageSearch = $village->name;
        $this->selectedArchiveVillageLabel = $village->name;
        $this->updatedArchiveVillageId();
    }

    public function updatedFormCategory(): void
    {
        if (! empty($this->form['village_id'])) {
            $this->form['archive_folder_id'] = app(ManageArchiveFolders::class)
                ->defaultFolder((int) $this->form['village_id'], $this->form['category'] ?? 'OTHER')->id;
        }
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('arsip_digital.upload'), 403);
        $this->form = [
            'title' => '', 'category' => 'OTHER', 'document_number' => '',
            'document_date' => now()->toDateString(), 'classification_code' => '',
            'description' => '', 'access_level' => 'INTERNAL',
            'archive_folder_id' => '',
            'retention_until' => now()->addYears(config('administration.default_retention_years'))->toDateString(),
        ];
        $this->initializeAdministrationVillage();
        if (! empty($this->form['village_id'])) {
            $activeFolder = $this->selectedFolder();
            $this->form['archive_folder_id'] = $activeFolder?->id ?? app(ManageArchiveFolders::class)
                ->defaultFolder((int) $this->form['village_id'], 'OTHER')->id;
        }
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
                'form.category' => ['required', 'in:DECREE,VILLAGE_REGULATION,HEAD_REGULATION,PUBLIC_SERVICE_LETTER,RESIDENT_DOCUMENT,PHOTO,VIDEO,REPORT,MINUTES,AGREEMENT,OTHER'],
                'form.document_number' => ['nullable', 'string', 'max:255'],
                'form.document_date' => ['nullable', 'date'],
                'form.classification_code' => ['nullable', 'string', 'max:64'],
                'form.description' => ['nullable', 'string', 'max:5000'],
                'form.access_level' => ['required', Rule::in(app(ArchiveAccess::class)->allowedLevels($this->user()))],
                'form.archive_folder_id' => ['required', 'integer', 'exists:archive_folders,id'],
                'form.retention_until' => ['nullable', 'date'],
                'documentFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,mp4,webm,mov', 'max:204800'],
            ]);
            $scope = app(AdministrationScope::class);
            $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail((int) $validated['form']['village_id']);
            $metadata = UploadedFileMetadata::capture($this->documentFile);
            $path = $this->documentFile->store("administration/{$validated['form']['village_id']}/archives/uploads", 'local');
        } catch (FilesystemException) {
            $this->rejectUnavailableUpload('documentFile');

            return;
        }

        try {
            $archive = $archives->createStandalone($this->user(), $validated['form'], ['disk' => 'local', 'path' => $path, ...$metadata]);
        } finally {
            Storage::disk('local')->delete($path);
        }
        $this->formOpen = false;
        $this->detailUid = $archive->uid;
        $this->detailTab = 'summary';
        $this->notice = 'Dokumen berhasil disimpan sebagai arsip digital.';
    }

    public function showDetail(string $uid): void
    {
        $archive = $this->scopedArchives()->where('uid', $uid)->firstOrFail();
        $this->archiveVillageId = (string) $archive->village_id;
        app(ManageArchiveFolders::class)->ensureDefaults($archive->village_id);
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
            $this->validate(['versionFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,mp4,webm,mov', 'max:204800']]);
            $metadata = UploadedFileMetadata::capture($this->versionFile);
            $path = $this->versionFile->store("administration/{$archive->village_id}/archives/{$archive->uid}", 'local');
        } catch (FilesystemException) {
            $this->rejectUnavailableUpload('versionFile');

            return;
        }

        try {
            $version = $archives->addVersion($this->user(), $archive, ['disk' => 'local', 'path' => $path, ...$metadata]);
        } finally {
            Storage::disk('local')->delete($path);
        }
        $this->versionFile = null;
        $this->detailTab = 'versions';
        $this->notice = $version->wasRecentlyCreated
            ? 'Versi arsip baru berhasil ditambahkan.'
            : 'File yang sama sudah tersimpan sebagai versi arsip.';
    }

    public function selectFolder(?string $uid = null): void
    {
        if ($uid !== null) {
            $this->folderQuery()->where('uid', $uid)->firstOrFail();
        }
        $this->folderUid = $uid;
        $this->detailUid = null;
        $this->resetPage();
    }

    public function openFolderCreate(): void
    {
        abort_unless($this->user()->hasPermission('arsip_digital.manage'), 403);
        abort_if($this->archiveVillageId === '', 422, 'Pilih desa terlebih dahulu.');
        $parent = $this->selectedFolder();
        $this->folderName = '';
        $this->folderParentId = $parent ? (string) $parent->id : '';
        $this->folderFormOpen = true;
        $this->resetValidation('folderName');
    }

    public function createFolder(ManageArchiveFolders $folders): void
    {
        $this->validate(['folderName' => ['required', 'string', 'max:120']]);
        $parent = $this->folderParentId !== '' ? $this->folderQuery()->findOrFail((int) $this->folderParentId) : null;
        $created = $folders->create($this->user(), (int) $this->archiveVillageId, $parent, $this->folderName);
        $this->folderFormOpen = false;
        $this->folderUid = $created->uid;
        $this->notice = 'Folder arsip berhasil dibuat.';
    }

    public function moveArchive(ManageArchiveFolders $folders): void
    {
        $this->validate(['moveArchiveFolderId' => ['required', 'integer', 'exists:archive_folders,id']]);
        $folder = $this->folderQuery()->findOrFail((int) $this->moveArchiveFolderId);
        $folders->moveArchive($this->user(), $this->detailArchive(), $folder);
        $this->folderUid = $folder->uid;
        $this->detailUid = null;
        $this->moveArchiveFolderId = '';
        $this->notice = 'Arsip berhasil dipindahkan.';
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

    public function render(AdministrationScope $scope, ArchiveAccess $access): View
    {
        $user = $this->user();
        $relations = ['folder.parent', 'versions.ocrJobs.reviewer', 'retentionDecisions.decider', 'source', 'links'];
        $query = $access->apply($user, $scope->apply($user, DigitalArchive::query(), 'digital_archives.village_id'))
            ->with($relations)
            ->when($this->search, fn ($builder) => $builder->where(function ($nested) {
                $term = '%'.$this->search.'%';
                $nested->where('archive_number', 'like', $term)->orWhere('title', 'like', $term)
                    ->orWhere('classification_code', 'like', $term)->orWhere('search_text', 'like', $term);
            }))
            ->when($this->category, fn ($builder) => $builder->where('category', $this->category))
            ->when($this->status, fn ($builder) => $builder->where('status', $this->status))
            ->when($this->archiveVillageId, fn ($builder) => $builder->where('village_id', $this->archiveVillageId))
            ->when($this->folderUid, function ($builder) {
                $folder = $this->selectedFolder();
                $builder->where('archive_folder_id', $folder?->id);
            })
            ->latest('document_date');
        $detail = $this->detailUid
            ? $access->apply($user, $scope->apply($user, DigitalArchive::query(), 'digital_archives.village_id'))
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
            'folders' => $this->archiveVillageId !== '' ? $this->folderQuery()->withCount(['children', 'archives'])->get() : collect(),
            'selectedFolder' => $this->selectedFolder(),
            'folderChildren' => $this->folderChildren(),
            'folderBreadcrumbs' => $this->folderBreadcrumbs(),
            'folderOptions' => $this->folderOptions(),
            'allowedAccessLevels' => $access->allowedLevels($user),
            'archiveVillageOptions' => $this->archiveVillageOptions($scope),
            'canUpload' => $user->hasPermission('arsip_digital.upload'),
            'canManage' => $user->hasPermission('arsip_digital.manage'),
            'canRetentionReview' => $user->hasPermission('arsip_digital.retention_review'),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
        ]);
    }

    private function archiveVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->archiveVillageSearch);
        if ($this->user()->scope_type === 'village' || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn ($query) => $query
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => $village->code,
            ])
            ->all();
    }

    private function scopedArchives()
    {
        $query = app(AdministrationScope::class)->apply($this->user(), DigitalArchive::query(), 'digital_archives.village_id');

        return app(ArchiveAccess::class)->apply($this->user(), $query);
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

    protected function administrationVillageChanged(?Village $village): void
    {
        if ($village) {
            $this->archiveVillageId = (string) $village->id;
        }
        $this->form['archive_folder_id'] = $village
            ? app(ManageArchiveFolders::class)->defaultFolder($village->id, $this->form['category'] ?? 'OTHER')->id
            : '';
    }

    private function folderQuery()
    {
        abort_if($this->archiveVillageId === '', 404);

        return ArchiveFolder::query()->where('village_id', (int) $this->archiveVillageId);
    }

    private function selectedFolder(): ?ArchiveFolder
    {
        if (! $this->folderUid || $this->archiveVillageId === '') {
            return null;
        }

        return $this->folderQuery()->where('uid', $this->folderUid)->first();
    }

    private function folderChildren()
    {
        $selected = $this->selectedFolder();

        return $this->archiveVillageId === ''
            ? collect()
            : $this->folderQuery()->where('parent_id', $selected?->id)->withCount(['children', 'archives'])->orderBy('sort_order')->orderBy('name')->get();
    }

    private function folderBreadcrumbs(): array
    {
        if (! $this->folderUid || $this->archiveVillageId === '') {
            return [];
        }

        $folders = $this->folderQuery()->get()->keyBy('id');
        $current = $folders->firstWhere('uid', $this->folderUid);
        $breadcrumbs = [];
        while ($current) {
            array_unshift($breadcrumbs, ['uid' => $current->uid, 'name' => $current->name]);
            $current = $current->parent_id ? $folders->get($current->parent_id) : null;
        }

        return $breadcrumbs;
    }

    private function folderOptions(): array
    {
        if ($this->archiveVillageId === '') {
            return [];
        }
        $folders = $this->folderQuery()->orderBy('sort_order')->orderBy('name')->get();
        $options = [];
        $walk = function (?int $parentId, int $depth) use (&$walk, &$options, $folders): void {
            foreach ($folders->where('parent_id', $parentId) as $folder) {
                $options[] = ['id' => $folder->id, 'uid' => $folder->uid, 'label' => str_repeat('— ', $depth).$folder->name];
                $walk($folder->id, $depth + 1);
            }
        };
        $walk(null, 0);

        return $options;
    }
}
