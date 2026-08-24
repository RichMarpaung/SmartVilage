<?php

namespace App\Livewire;

use App\Actions\ManageResidentDocuments;
use App\Models\DocumentApplication;
use App\Models\Resident;
use App\Models\ResidentDocument;
use App\Models\User;
use App\Support\AdministrationScope;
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

    public $documentFile;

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
            'applicationForm.document_type' => ['required', Rule::in(ResidentDocument::TYPES)],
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
        $this->documentForm = ['resident_id' => $resident?->id ?? '', 'type' => 'KTP_EL', 'document_number' => '', 'issued_on' => '', 'expires_on' => '', 'source_reference' => '', 'notes' => ''];
        $this->documentFile = null;
        $this->uploadFormOpen = true;
        $this->resetValidation();
    }

    public function uploadDocument(ManageResidentDocuments $manager): void
    {
        $validated = $this->validate([
            'documentForm.resident_id' => ['required', 'integer'],
            'documentForm.type' => ['required', Rule::in(ResidentDocument::TYPES)],
            'documentForm.document_number' => ['nullable', 'string', 'max:255'],
            'documentForm.issued_on' => ['nullable', 'date'],
            'documentForm.expires_on' => ['nullable', 'date', 'after_or_equal:documentForm.issued_on'],
            'documentForm.source_reference' => ['nullable', 'string', 'max:255'],
            'documentForm.notes' => ['nullable', 'string', 'max:3000'],
            'documentFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ])['documentForm'];
        $resident = $this->availableResidents()->whereKey($validated['resident_id'])->firstOrFail();
        $manager->storeDocument($this->user(), $resident, $this->documentFile, $validated);
        $this->uploadFormOpen = false;
        $this->tab = 'documents';
        $this->notice = 'Dokumen disimpan privat dan versi baru tercatat.';
    }

    public function render(): View
    {
        $detail = $this->detailUid ? $this->applicationsQuery()->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.resident-documents', [
            'applications' => $this->applicationsQuery()->latest()->paginate(12, pageName: 'applications-page'),
            'documents' => $this->documentsQuery()->latest()->paginate(12, pageName: 'documents-page'),
            'detail' => $detail,
            'residents' => $this->availableResidents()->orderBy('full_name')->limit(500)->get(),
            'types' => $this->typeLabels(),
            'nextStatuses' => $detail ? $this->nextStatuses($detail->status) : [],
            'canCreate' => $this->user()->hasPermission('dokumen_penduduk.create'),
            'canProcess' => $this->user()->hasPermission('dokumen_penduduk.process'),
            'canUpload' => $this->user()->hasPermission('dokumen_penduduk.upload'),
            'canDownload' => $this->user()->hasPermission('dokumen_penduduk.download'),
        ]);
    }

    private function applicationsQuery(): Builder
    {
        $user = $this->user();
        $query = DocumentApplication::query()->with(['resident', 'handler', 'events.actor']);
        if ($user->isCitizen()) {
            $familyCard = $user->resident?->family_card_number;
            $query->whereHas('resident', fn (Builder $resident) => $resident->where('family_card_number', $familyCard));
        } else {
            app(AdministrationScope::class)->apply($user, $query, 'document_applications.village_id');
        }

        return $query
            ->when($this->search, fn (Builder $builder) => $builder->whereHas('resident', fn (Builder $resident) => $resident->where('full_name', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $builder) => $builder->where('status', $this->status));
    }

    private function documentsQuery(): Builder
    {
        $user = $this->user();
        $query = ResidentDocument::query()->with(['resident', 'versions.uploader']);
        if ($user->isCitizen()) {
            $familyCard = $user->resident?->family_card_number;
            $query->whereHas('resident', fn (Builder $resident) => $resident->where('family_card_number', $familyCard));
        } else {
            app(AdministrationScope::class)->apply($user, $query, 'resident_documents.village_id');
        }

        return $query->when($this->search, fn (Builder $builder) => $builder->whereHas('resident', fn (Builder $resident) => $resident->where('full_name', 'like', '%'.$this->search.'%')));
    }

    private function availableResidents(): Builder
    {
        $user = $this->user();
        if ($user->isCitizen()) {
            return Resident::query()->whereKey($user->resident_id);
        }

        return app(AdministrationScope::class)->apply($user, Resident::query(), 'residents.village_id')->whereNull('deleted_at');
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
