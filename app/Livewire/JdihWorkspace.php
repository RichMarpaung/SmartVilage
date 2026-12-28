<?php

namespace App\Livewire;

use App\Models\JdihDocument;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class JdihWorkspace extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $documentType = '';

    public string $yearFilter = '';

    public string $statusFilter = '';

    public bool $formOpen = false;

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    public array $form = [];

    public $documentFile = null;

    public ?string $existingDocumentName = null;

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('jdih.view'), 403);
        $this->resetForm();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDocumentType(): void
    {
        $this->resetPage();
    }

    public function updatedYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function selectDocumentType(string $type): void
    {
        $this->documentType = $this->documentType === $type ? '' : $type;
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
        $this->editingUid = null;
        $this->resetForm();
        $this->resetValidation();
        $this->formOpen = true;
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeManage();
        $doc = $this->findEditableDocument($uid);

        $this->editingUid = $doc->uid;
        $this->form = [
            'document_type' => $doc->document_type,
            'title' => $doc->title,
            'regulation_number' => $doc->regulation_number ?? '',
            'year' => (string) $doc->year,
            'main_entry_heading' => $doc->main_entry_heading ?? '',
            'subject' => $doc->subject ?? '',
            'stipulated_place' => $doc->stipulated_place ?? '',
            'stipulated_at' => $doc->stipulated_at?->format('Y-m-d') ?? '',
            'promulgated_at' => $doc->promulgated_at?->format('Y-m-d') ?? '',
            'effective_at' => $doc->effective_at?->format('Y-m-d') ?? '',
            'source' => $doc->source ?? '',
            'language' => $doc->language ?? 'Indonesia',
            'legal_field' => $doc->legal_field ?? '',
            'location' => $doc->location ?? '',
            'status' => $doc->status,
            'abstract' => $doc->abstract ?? '',
        ];
        $this->existingDocumentName = $doc->document_name;
        $this->documentFile = null;
        $this->resetValidation();
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->resetForm();
        $this->resetValidation();
    }

    public function showDetail(string $uid): void
    {
        $this->detailUid = $this->visibleQuery()->where('uid', $uid)->firstOrFail()->uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function save(): void
    {
        $this->authorizeManage();

        $validated = $this->validate([
            'form.document_type' => ['required', Rule::in(array_keys(JdihDocument::DOCUMENT_TYPES))],
            'form.title' => ['required', 'string', 'max:255'],
            'form.regulation_number' => ['nullable', 'string', 'max:120'],
            'form.year' => ['required', 'integer', 'min:1945', 'max:2100'],
            'form.main_entry_heading' => ['nullable', 'string', 'max:255'],
            'form.subject' => ['nullable', 'string', 'max:255'],
            'form.stipulated_place' => ['nullable', 'string', 'max:120'],
            'form.stipulated_at' => ['nullable', 'date'],
            'form.promulgated_at' => ['nullable', 'date'],
            'form.effective_at' => ['nullable', 'date'],
            'form.source' => ['nullable', 'string', 'max:150'],
            'form.language' => ['required', 'string', 'max:80'],
            'form.legal_field' => ['nullable', 'string', 'max:150'],
            'form.location' => ['nullable', 'string', 'max:150'],
            'form.status' => ['required', Rule::in(array_keys(JdihDocument::STATUSES))],
            'form.abstract' => ['nullable', 'string', 'max:3000'],
            'documentFile' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'form.document_type.required' => 'Tipe dokumen wajib dipilih.',
            'form.title.required' => 'Judul dokumen wajib diisi.',
            'form.year.required' => 'Tahun wajib diisi.',
            'form.language.required' => 'Bahasa wajib diisi.',
            'form.status.required' => 'Status dokumen wajib dipilih.',
            'documentFile.mimes' => 'Dokumen harus berformat PDF, DOC, atau DOCX.',
            'documentFile.max' => 'Ukuran dokumen maksimal 10 MB.',
        ]);

        $data = $validated['form'];
        $payload = [
            'document_type' => $data['document_type'],
            'title' => trim($data['title']),
            'regulation_number' => trim((string) ($data['regulation_number'] ?? '')) ?: null,
            'year' => (int) $data['year'],
            'main_entry_heading' => trim((string) ($data['main_entry_heading'] ?? '')) ?: null,
            'subject' => trim((string) ($data['subject'] ?? '')) ?: null,
            'stipulated_place' => trim((string) ($data['stipulated_place'] ?? '')) ?: null,
            'stipulated_at' => ($data['stipulated_at'] ?? '') !== '' ? $data['stipulated_at'] : null,
            'promulgated_at' => ($data['promulgated_at'] ?? '') !== '' ? $data['promulgated_at'] : null,
            'effective_at' => ($data['effective_at'] ?? '') !== '' ? $data['effective_at'] : null,
            'source' => trim((string) ($data['source'] ?? '')) ?: null,
            'language' => trim($data['language']) ?: 'Indonesia',
            'legal_field' => trim((string) ($data['legal_field'] ?? '')) ?: null,
            'location' => trim((string) ($data['location'] ?? '')) ?: null,
            'status' => $data['status'],
            'abstract' => trim((string) ($data['abstract'] ?? '')) ?: null,
            'updated_by' => $this->user()->id,
        ];

        $doc = $this->editingUid ? $this->findEditableDocument($this->editingUid) : null;

        if ($this->documentFile) {
            if ($doc?->document_path && Storage::disk('local')->exists($doc->document_path)) {
                Storage::disk('local')->delete($doc->document_path);
            }

            $storedPath = $this->documentFile->store('jdih/documents', 'local');
            $payload['document_path'] = $storedPath;
            $payload['document_name'] = $this->documentFile->getClientOriginalName();
            $payload['document_mime'] = $this->documentFile->getMimeType();
            $payload['document_size'] = $this->documentFile->getSize();
        }

        if ($doc) {
            $doc->update($payload);
            $this->notice = 'Dokumen hukum "'.$doc->title.'" berhasil diperbarui.';
        } else {
            $villageId = $this->user()->scope_type === 'village' ? (int) $this->user()->scope_id : null;
            $created = JdihDocument::query()->create([
                ...$payload,
                'uid' => (string) Str::ulid(),
                'village_id' => $villageId,
                'created_by' => $this->user()->id,
            ]);
            $this->notice = 'Dokumen hukum "'.$created->title.'" berhasil ditambahkan.';
        }

        $this->closeForm();
    }

    public function delete(string $uid): void
    {
        $this->authorizeManage();
        $doc = $this->findEditableDocument($uid);

        if ($doc->document_path && Storage::disk('local')->exists($doc->document_path)) {
            Storage::disk('local')->delete($doc->document_path);
        }

        $title = $doc->title;
        $doc->delete();

        if ($this->detailUid === $uid) {
            $this->detailUid = null;
        }

        $this->notice = 'Dokumen hukum "'.$title.'" berhasil dihapus.';
    }

    public function render(): View
    {
        $query = $this->visibleQuery()
            ->when($this->search !== '', function (Builder $builder): void {
                $term = '%'.trim($this->search).'%';
                $builder->where(fn (Builder $nested) => $nested
                    ->where('title', 'like', $term)
                    ->orWhere('regulation_number', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('main_entry_heading', 'like', $term)
                    ->orWhere('legal_field', 'like', $term));
            })
            ->when($this->documentType !== '', fn (Builder $builder) => $builder->where('document_type', $this->documentType))
            ->when($this->yearFilter !== '', fn (Builder $builder) => $builder->where('year', (int) $this->yearFilter))
            ->when($this->statusFilter !== '', fn (Builder $builder) => $builder->where('status', $this->statusFilter))
            ->orderByDesc('year')
            ->orderByDesc('stipulated_at')
            ->orderByDesc('id');

        $documents = $query->paginate(10);

        $typeCounts = $this->visibleQuery()
            ->selectRaw('document_type, count(*) as total')
            ->groupBy('document_type')
            ->pluck('total', 'document_type')
            ->all();

        $availableYears = $this->visibleQuery()
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->all();

        $detail = $this->detailUid
            ? $this->visibleQuery()->with('village')->where('uid', $this->detailUid)->first()
            : null;

        return view('livewire.jdih-workspace', [
            'documents' => $documents,
            'typeCounts' => $typeCounts,
            'totalDocuments' => array_sum($typeCounts),
            'availableYears' => $availableYears,
            'detail' => $detail,
            'canManage' => $this->user()->hasPermission('jdih.manage'),
        ]);
    }

    private function visibleQuery(): Builder
    {
        $scopedVillageIds = app(AdministrationScope::class)
            ->apply($this->user(), Village::query(), 'villages.id')
            ->select('villages.id');

        return JdihDocument::query()->where(fn (Builder $query) => $query
            ->whereNull('village_id')
            ->orWhereIn('village_id', $scopedVillageIds));
    }

    private function findEditableDocument(string $uid): JdihDocument
    {
        $doc = $this->visibleQuery()->where('uid', $uid)->firstOrFail();

        if ($this->user()->scope_type === 'village') {
            abort_if((int) $doc->village_id !== (int) $this->user()->scope_id, 403);
        }

        return $doc;
    }

    private function resetForm(): void
    {
        $villageName = $this->user()->scope_type === 'village'
            ? Village::query()->whereKey($this->user()->scope_id)->value('name')
            : null;

        $this->form = [
            'document_type' => 'PERATURAN_DESA',
            'title' => '',
            'regulation_number' => '',
            'year' => (string) now()->year,
            'main_entry_heading' => $villageName ? 'Pemerintah Desa '.$villageName : '',
            'subject' => '',
            'stipulated_place' => $villageName ?? '',
            'stipulated_at' => '',
            'promulgated_at' => '',
            'effective_at' => '',
            'source' => 'Lembaran Desa',
            'language' => 'Indonesia',
            'legal_field' => '',
            'location' => $villageName ? 'Desa '.$villageName : '',
            'status' => 'BERLAKU',
            'abstract' => '',
        ];
        $this->documentFile = null;
        $this->existingDocumentName = null;
    }

    private function authorizeManage(): void
    {
        abort_unless($this->user()->hasPermission('jdih.manage'), 403);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
