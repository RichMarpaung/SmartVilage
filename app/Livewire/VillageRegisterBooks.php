<?php

namespace App\Livewire;

use App\Actions\RecordUserActivity;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRegisterEntry;
use App\Support\AdministrationScope;
use App\Support\VillageRegisterCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class VillageRegisterBooks extends Component
{
    use InteractsWithAdministrationVillage;
    use WithFileUploads;

    public string $groupKey = 'development_books';

    public string $activeBook = '';

    public string $search = '';

    public int $year = 2026;

    public string $statusFilter = '';

    public int $page = 1;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    #[Locked]
    public ?int $registerVillageId = null;

    public bool $formOpen = false;

    #[Locked]
    public ?string $editingUid = null;

    #[Locked]
    public ?string $detailUid = null;

    public array $form = [];

    public mixed $documentFile = null;

    public ?string $notice = null;

    public function mount(string $groupKey = 'development_books'): void
    {
        $group = VillageRegisterCatalog::findGroup($groupKey);
        abort_unless($group !== null && $this->user()->hasPermission($group['permission']), 403);

        $this->groupKey = $groupKey;
        $this->activeBook = (string) array_key_first($group['books']);
        $this->year = (int) now()->year;

        if ($this->user()->scope_type === 'village') {
            $village = Village::query()->find($this->user()->scope_id);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        }
    }

    public function switchBook(string $bookCode): void
    {
        $group = VillageRegisterCatalog::findGroup($this->groupKey);
        abort_unless($group !== null && isset($group['books'][$bookCode]), 404);
        $this->activeBook = $bookCode;
        $this->page = 1;
        $this->statusFilter = '';
        $this->detailUid = null;
        $this->formOpen = false;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedYear(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function selectRegisterVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->registerVillageId = $village->id;
        $this->registerVillageSearch = $village->name;
        $this->selectedRegisterVillageLabel = $village->name;
        $this->detailUid = null;
        $this->page = 1;
    }

    public function openCreate(): void
    {
        $group = $this->group();
        abort_unless($this->canManage($group), 403);

        $bookMeta = $group['books'][$this->activeBook];
        $defaultStatus = (string) array_key_first($bookMeta['statuses']);

        $this->editingUid = null;
        $this->form = [
            'village_id' => $this->registerVillageId ?: '',
            'fiscal_year' => $this->year ?: (int) now()->year,
            'entry_number' => '',
            'entry_date' => today()->toDateString(),
            'title' => '',
            'subject_name' => '',
            'location_text' => '',
            'amount' => '',
            'status' => $defaultStatus,
            'notes' => '',
        ];
        $this->initializeAdministrationVillage();
        $this->documentFile = null;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        $group = $this->group();
        abort_unless($this->canManage($group), 403);

        $entry = $this->scopedEntries()->where('uid', $uid)->firstOrFail();
        $this->editingUid = $entry->uid;
        $this->form = [
            'village_id' => $entry->village_id,
            'fiscal_year' => $entry->fiscal_year,
            'entry_number' => $entry->entry_number ?? '',
            'entry_date' => $entry->entry_date?->format('Y-m-d') ?? '',
            'title' => $entry->title,
            'subject_name' => $entry->subject_name ?? '',
            'location_text' => $entry->location_text ?? '',
            'amount' => $entry->amount !== null ? (string) $entry->amount : '',
            'status' => $entry->status,
            'notes' => $entry->notes ?? '',
        ];
        $this->initializeAdministrationVillage((int) $entry->village_id);
        $this->documentFile = null;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(RecordUserActivity $activity): void
    {
        $group = $this->group();
        abort_unless($this->canManage($group), 403);
        $this->enforceAdministrationVillageScope();

        $bookMeta = $group['books'][$this->activeBook];
        $allowedStatuses = array_keys($bookMeta['statuses']);

        $validated = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.fiscal_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'form.entry_number' => ['nullable', 'string', 'max:120'],
            'form.entry_date' => ['required', 'date'],
            'form.title' => ['required', 'string', 'max:255'],
            'form.subject_name' => ['nullable', 'string', 'max:255'],
            'form.location_text' => ['nullable', 'string', 'max:255'],
            'form.amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'form.status' => ['required', Rule::in($allowedStatuses)],
            'form.notes' => ['nullable', 'string', 'max:3000'],
            'documentFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:5120'],
        ], [
            'form.title.required' => ($bookMeta['title_label'] ?? 'Uraian').' wajib diisi.',
            'form.entry_date.required' => 'Tanggal wajib diisi.',
            'documentFile.mimes' => 'Format dokumen harus PDF, JPG, PNG, WebP, Word, atau Excel.',
            'documentFile.max' => 'Ukuran dokumen maksimal 5 MB.',
        ]);
        $data = $validated['form'];

        $payload = [
            'village_id' => (int) $data['village_id'],
            'book_code' => $this->activeBook,
            'fiscal_year' => (int) $data['fiscal_year'],
            'entry_number' => blank($data['entry_number']) ? null : trim($data['entry_number']),
            'entry_date' => $data['entry_date'],
            'title' => trim($data['title']),
            'subject_name' => blank($data['subject_name']) ? null : trim($data['subject_name']),
            'location_text' => blank($data['location_text']) ? null : trim($data['location_text']),
            'amount' => blank($data['amount']) ? null : (float) $data['amount'],
            'status' => $data['status'],
            'notes' => blank($data['notes']) ? null : trim($data['notes']),
        ];

        $existing = $this->editingUid
            ? $this->scopedEntries()->where('uid', $this->editingUid)->firstOrFail()
            : null;
        $oldDocPath = $existing?->documentPath();
        $extra = is_array($existing?->extra) ? $existing->extra : [];

        if ($this->documentFile) {
            $extra['document_path'] = $this->documentFile->store('village-register-documents', 'local');
            $extra['document_name'] = $this->documentFile->getClientOriginalName();
            $extra['document_mime'] = $this->documentFile->getMimeType();
        }
        $payload['extra'] = $extra === [] ? null : $extra;

        if ($existing) {
            $before = $existing->toArray();
            $existing->update([...$payload, 'updated_by' => $this->user()->id]);
            $entry = $existing->fresh();
            if ($this->documentFile && $oldDocPath && $oldDocPath !== $entry->documentPath()) {
                Storage::disk('local')->delete($oldDocPath);
            }
            $activity->handle($this->user(), 'VILLAGE_REGISTER_UPDATED', "Data {$bookMeta['label']} diperbarui.", $entry, $before, $entry->toArray(), (int) $entry->village_id);
            $this->notice = "Data {$bookMeta['label']} berhasil diperbarui.";
        } else {
            $entry = VillageRegisterEntry::query()->create([
                ...$payload,
                'created_by' => $this->user()->id,
                'updated_by' => $this->user()->id,
            ]);
            $activity->handle($this->user(), 'VILLAGE_REGISTER_CREATED', "Data {$bookMeta['label']} ditambahkan.", $entry, null, $entry->toArray(), (int) $entry->village_id);
            $this->notice = "Data {$bookMeta['label']} berhasil ditambahkan.";
        }

        $this->registerVillageId = (int) $entry->village_id;
        $this->documentFile = null;
        $this->formOpen = false;
        $this->editingUid = null;
    }

    public function deleteEntry(string $uid, RecordUserActivity $activity): void
    {
        $group = $this->group();
        abort_unless($this->canManage($group), 403);

        $entry = $this->scopedEntries()->where('uid', $uid)->firstOrFail();
        $bookMeta = $group['books'][$this->activeBook];
        $snapshot = $entry->toArray();
        $docPath = $entry->documentPath();
        $villageId = (int) $entry->village_id;
        $entry->delete();
        if ($docPath) {
            Storage::disk('local')->delete($docPath);
        }

        $activity->handle($this->user(), 'VILLAGE_REGISTER_DELETED', "Data {$bookMeta['label']} dihapus.", null, $snapshot, null, $villageId);
        $this->detailUid = null;
        $this->notice = "Data {$bookMeta['label']} berhasil dihapus.";
    }

    public function showDetail(string $uid): void
    {
        $this->scopedEntries()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->documentFile = null;
        $this->resetValidation();
    }

    public function nextPage(int $lastPage): void
    {
        if ($this->page < $lastPage) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render(AdministrationScope $scope): View
    {
        $group = $this->group();
        $bookMeta = $group['books'][$this->activeBook];

        $query = $this->scopedEntries()
            ->with(['village', 'creator', 'updater'])
            ->where('book_code', $this->activeBook)
            ->when($this->registerVillageId, fn (Builder $q) => $q->where('village_id', $this->registerVillageId))
            ->when($this->year > 0, fn (Builder $q) => $q->where('fiscal_year', $this->year))
            ->when($this->statusFilter !== '', fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(fn (Builder $inner) => $inner
                    ->where('entry_number', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('subject_name', 'like', $term)
                    ->orWhere('location_text', 'like', $term));
            })
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);
        $rows = (clone $query)->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        $detail = $this->detailUid
            ? $this->scopedEntries()->with(['village', 'creator', 'updater'])->where('uid', $this->detailUid)->firstOrFail()
            : null;

        return view('livewire.village-register-books', [
            'group' => $group,
            'bookMeta' => $bookMeta,
            'rows' => $rows,
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
            'detail' => $detail,
            'canManage' => $this->canManage($group),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'registerVillageOptions' => $this->registerVillageOptions($scope),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'printVillageId' => $this->registerVillageId,
        ]);
    }

    private function group(): array
    {
        return VillageRegisterCatalog::findGroup($this->groupKey) ?? abort(404);
    }

    private function canManage(array $group): bool
    {
        return $this->user()->hasPermission($group['manage_permission']);
    }

    private function scopedEntries(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), VillageRegisterEntry::query(), 'village_register_entries.village_id');
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'code'])
            ->map(fn (Village $v) => ['value' => $v->id, 'label' => $v->name, 'description' => 'Kode wilayah '.$v->code])
            ->all();
    }

    private function user(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User, 401);

        return $u;
    }
}
