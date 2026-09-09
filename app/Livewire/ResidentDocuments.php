<?php

namespace App\Livewire;

use App\Actions\ManageArchiveFolders;
use App\Actions\ManageDigitalArchive;
use App\Actions\ManageResidentDocuments;
use App\Models\ArchiveFolder;
use App\Models\DocumentApplication;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\ResidentDocument;
use App\Models\User;
use App\Support\ArchiveAccess;
use App\Support\PopulationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ResidentDocuments extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $tab = 'applications';

    public string $search = '';

    public string $status = '';

    public ?string $detailUid = null;

    public bool $applicationFormOpen = false;

    public array $applicationForm = ['resident_id' => '', 'document_type' => 'KTP_EL', 'notes' => ''];

    public string $nextStatus = '';

    public string $transitionNotes = '';

    public string $externalReference = '';

    public bool $uploadFormOpen = false;

    public array $documentForm = ['resident_id' => '', 'type' => 'KTP_EL', 'document_number' => '', 'issued_on' => '', 'expires_on' => '', 'source_reference' => '', 'notes' => ''];

    public string $issuedRegencySearch = '';

    public string $selectedIssuedRegencyLabel = '';

    public $documentFile;

    public bool $saveToArchive = false;

    public string $archiveFolderId = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('dokumen_penduduk.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['applications', 'documents'], true), 404);
        $this->tab = $tab;
        $this->detailUid = null;
        $this->resetPage();
    }

    public function openApplicationForm(): void
    {
        abort_unless($this->user()->hasPermission('dokumen_penduduk.create'), 403);
        $resident = $this->availableResidents()->first();
        $this->applicationForm = ['resident_id' => $resident?->id ?? '', 'document_type' => 'KTP_EL', 'notes' => ''];
        $this->applicationFormOpen = true;
        $this->resetValidation();
    }

    public function saveApplication(ManageResidentDocuments $manager): void
    {
        $validated = $this->validate([
            'applicationForm.resident_id' => ['required', 'integer'],
            'applicationForm.document_type' => ['required', Rule::in(DocumentApplication::TYPES)],
            'applicationForm.notes' => ['nullable', 'string', 'max:3000'],
        ])['applicationForm'];
        $resident = $this->availableResidents()->whereKey($validated['resident_id'])->firstOrFail();
        $application = $manager->createApplication($this->user(), $resident, $validated);
        $this->applicationFormOpen = false;
        $this->detailUid = $application->uid;
        $this->notice = 'Pengajuan dokumen berhasil dibuat dalam mode lokal/manual.';
    }

    public function showApplication(string $uid): void
    {
        $this->applicationsQuery()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->nextStatus = '';
        $this->transitionNotes = '';
        $this->externalReference = '';
    }

    public function updateApplicationStatus(ManageResidentDocuments $manager): void
    {
        $this->validate([
            'nextStatus' => ['required', Rule::in(DocumentApplication::STATUSES)],
            'transitionNotes' => ['nullable', 'string', 'max:3000'],
            'externalReference' => ['nullable', 'string', 'max:255'],
        ]);
        $application = $this->applicationsQuery()->where('uid', $this->detailUid)->firstOrFail();
        $manager->transition($this->user(), $application, $this->nextStatus, $this->transitionNotes, $this->externalReference);
        $this->notice = 'Status pengajuan berhasil diperbarui.';
        $this->nextStatus = '';
        $this->transitionNotes = '';
    }

    public function openUploadForm(): void
    {
        abort_unless($this->user()->hasPermission('dokumen_penduduk.upload'), 403);
        $resident = $this->availableResidents()->first();
        $this->documentForm = ['resident_id' => $resident?->id ?? '', 'type' => 'KTP_EL', 'document_number' => '', 'issued_on' => '', 'issued_regency_id' => '', 'issued_place_manual' => '', 'issued_place_manual_reason' => '', 'expires_on' => '', 'source_reference' => '', 'notes' => ''];
        $this->issuedRegencySearch = '';
        $this->selectedIssuedRegencyLabel = '';
        $this->documentFile = null;
        $this->saveToArchive = $this->user()->hasPermission('arsip_digital.upload');
        $this->archiveFolderId = $resident && $this->saveToArchive
            ? (string) app(ManageArchiveFolders::class)->defaultFolder($resident->village_id, 'RESIDENT_DOCUMENT')->id
            : '';
        $this->uploadFormOpen = true;
        $this->resetValidation();
    }

    public function uploadDocument(ManageResidentDocuments $manager, ManageDigitalArchive $archives): void
    {
        $validated = $this->validate([
            'documentForm.resident_id' => ['required', 'integer'],
            'documentForm.type' => ['required', Rule::in(ResidentDocument::TYPES)],
            'documentForm.document_number' => ['nullable', 'string', 'max:255'],
            'documentForm.issued_on' => ['nullable', 'date'],
            'documentForm.issued_regency_id' => ['nullable', 'integer', 'exists:regencies,id'],
            'documentForm.issued_place_manual' => ['nullable', 'string', 'max:255'],
            'documentForm.issued_place_manual_reason' => ['nullable', 'required_with:documentForm.issued_place_manual', 'string', 'max:255'],
            'documentForm.expires_on' => ['nullable', 'date', 'after_or_equal:documentForm.issued_on'],
            'documentForm.source_reference' => ['nullable', 'string', 'max:255'],
            'documentForm.notes' => ['nullable', 'string', 'max:3000'],
            'documentFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'saveToArchive' => ['boolean'],
            'archiveFolderId' => [$this->saveToArchive ? 'required' : 'nullable', 'integer', 'exists:archive_folders,id'],
        ])['documentForm'];
        $validated = collect($validated)->map(fn ($value) => $value === '' ? null : $value)->all();
        $resident = $this->availableResidents()->whereKey($validated['resident_id'])->firstOrFail();
        $document = $manager->storeDocument($this->user(), $resident, $this->documentFile, $validated);
        if ($this->saveToArchive) {
            $version = $document->versions()->where('is_current', true)->firstOrFail();
            $archives->archiveSourceFile($this->user(), $document, $document->village_id, [
                'title' => ($this->typeLabels()[$document->type] ?? $document->type).' — '.$resident->full_name,
                'category' => 'RESIDENT_DOCUMENT',
                'document_number' => $document->document_number,
                'document_date' => $document->issued_on,
                'description' => 'Dokumen resmi penduduk yang tersimpan pada modul Dokumen Penduduk.',
                'access_level' => in_array('RESTRICTED', app(ArchiveAccess::class)->allowedLevels($this->user()), true) ? 'RESTRICTED' : 'INTERNAL',
                'archive_folder_id' => (int) $this->archiveFolderId,
                'search_text' => implode(' ', array_filter([$resident->full_name, $resident->national_id_number, $document->document_number, $document->type])),
            ], $version->only(['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum']));
        }
        $this->uploadFormOpen = false;
        $this->tab = 'documents';
        $this->notice = $this->saveToArchive
            ? 'Dokumen disimpan privat dan salinannya masuk ke folder arsip pilihan.'
            : 'Dokumen disimpan privat dan versi baru tercatat.';
    }

    public function render(): View
    {
        $user = $this->user();
        $detail = $this->detailUid ? $this->applicationsQuery()->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.resident-documents', [
            'applications' => $this->applicationsQuery()->latest()->paginate(12, pageName: 'applications-page'),
            'documents' => $this->documentsQuery()->latest()->paginate(12, pageName: 'documents-page'),
            'detail' => $detail,
            'residents' => $this->availableResidents()->orderBy('full_name')->limit(500)->get(),
            'types' => $this->typeLabels(),
            'applicationTypes' => array_intersect_key($this->typeLabels(), array_flip(DocumentApplication::TYPES)),
            'documentTypes' => array_intersect_key($this->typeLabels(), array_flip(ResidentDocument::TYPES)),
            'nextStatuses' => $detail ? $this->nextStatuses($detail->status) : [],
            'canCreate' => $user->hasPermission('dokumen_penduduk.create'),
            'canProcess' => $user->hasPermission('dokumen_penduduk.process'),
            'canUpload' => $user->hasPermission('dokumen_penduduk.upload'),
            'canDownload' => $user->hasPermission('dokumen_penduduk.download'),
            'issuedRegencyOptions' => $this->issuedRegencyOptions(),
            'canArchiveUpload' => $user->hasPermission('arsip_digital.upload'),
            'archiveFolderOptions' => $this->archiveFolderOptions(),
        ]);
    }

    public function updatedDocumentFormResidentId(): void
    {
        $resident = $this->availableResidents()->whereKey($this->documentForm['resident_id'] ?? null)->first();
        $this->archiveFolderId = $resident && $this->saveToArchive
            ? (string) app(ManageArchiveFolders::class)->defaultFolder($resident->village_id, 'RESIDENT_DOCUMENT')->id
            : '';
    }

    public function updatedIssuedRegencySearch(): void
    {
        if ($this->issuedRegencySearch !== $this->selectedIssuedRegencyLabel) {
            $this->documentForm['issued_regency_id'] = '';
            $this->selectedIssuedRegencyLabel = '';
        }
    }

    public function selectIssuedRegency(int $id): void
    {
        $regency = Regency::query()->with('province')->findOrFail($id);
        $label = $regency->name.' · '.($regency->province?->name ?? '-');
        $this->documentForm['issued_regency_id'] = $regency->id;
        $this->issuedRegencySearch = $label;
        $this->selectedIssuedRegencyLabel = $label;
        $this->documentForm['issued_place_manual'] = '';
        $this->documentForm['issued_place_manual_reason'] = '';
    }

    private function applicationsQuery(): Builder
    {
        $user = $this->user();
        $query = DocumentApplication::query()->with(['resident', 'handler', 'events.actor']);
        $query->whereHas('resident', fn (Builder $resident) => app(PopulationScope::class)->applyResidents($user, $resident));

        return $query
            ->when($this->search, fn (Builder $builder) => $builder->whereHas('resident', fn (Builder $resident) => $resident->where('full_name', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $builder) => $builder->where('status', $this->status));
    }

    private function documentsQuery(): Builder
    {
        $user = $this->user();
        $query = ResidentDocument::query()->with(['resident', 'versions.uploader']);
        $query->whereHas('resident', fn (Builder $resident) => app(PopulationScope::class)->applyResidents($user, $resident));

        return $query->when($this->search, fn (Builder $builder) => $builder->whereHas('resident', fn (Builder $resident) => $resident->where('full_name', 'like', '%'.$this->search.'%')));
    }

    private function availableResidents(): Builder
    {
        $user = $this->user();
        if ($user->isCitizen()) {
            return Resident::query()->whereKey($user->resident_id);
        }

        return app(PopulationScope::class)->applyResidents($user, Resident::query())->whereNull('deleted_at');
    }

    private function issuedRegencyOptions(): array
    {
        if (mb_strlen(trim($this->issuedRegencySearch)) < 2) {
            return [];
        }

        $term = '%'.trim($this->issuedRegencySearch).'%';

        return Regency::query()->with('province')
            ->where('name', 'like', $term)->orderBy('name')->limit(20)->get()
            ->map(fn (Regency $regency) => [
                'value' => $regency->id,
                'label' => $regency->name,
                'description' => $regency->province?->name,
            ])->all();
    }

    private function archiveFolderOptions(): array
    {
        if (! $this->user()->hasPermission('arsip_digital.upload')) {
            return [];
        }
        $resident = $this->availableResidents()->whereKey($this->documentForm['resident_id'] ?? null)->first();
        if (! $resident) {
            return [];
        }
        app(ManageArchiveFolders::class)->ensureDefaults($resident->village_id);
        $folders = ArchiveFolder::query()->where('village_id', $resident->village_id)
            ->orderBy('sort_order')->orderBy('name')->get();
        $options = [];
        $walk = function (?int $parentId, int $depth) use (&$walk, &$options, $folders): void {
            foreach ($folders->where('parent_id', $parentId) as $folder) {
                $options[] = ['id' => $folder->id, 'label' => str_repeat('— ', $depth).$folder->name];
                $walk($folder->id, $depth + 1);
            }
        };
        $walk(null, 0);

        return $options;
    }

    private function user(): User
    {
        return auth()->user() ?? abort(401);
    }

    private function nextStatuses(string $status): array
    {
        return [
            'DRAFT' => ['DOCUMENTS_INCOMPLETE', 'DOCUMENTS_COMPLETE'],
            'DOCUMENTS_INCOMPLETE' => ['DOCUMENTS_COMPLETE'],
            'DOCUMENTS_COMPLETE' => ['DOCUMENTS_INCOMPLETE', 'SENT_TO_DUKCAPIL'],
            'SENT_TO_DUKCAPIL' => ['IN_PROCESS'],
            'IN_PROCESS' => ['COMPLETED'],
            'COMPLETED' => ['DOCUMENT_RECEIVED'],
        ][$status] ?? [];
    }

    private function typeLabels(): array
    {
        return ['KTP_EL' => 'KTP-el', 'KIA' => 'Kartu Identitas Anak', 'KK' => 'Kartu Keluarga', 'BIRTH_CERTIFICATE' => 'Akta Kelahiran', 'DEATH_CERTIFICATE' => 'Akta Kematian', 'MARRIAGE_CERTIFICATE' => 'Akta Perkawinan', 'DIVORCE_CERTIFICATE' => 'Akta Perceraian', 'PASSPORT' => 'Paspor', 'RESIDENCE_PERMIT' => 'Izin Tinggal'];
    }
}
