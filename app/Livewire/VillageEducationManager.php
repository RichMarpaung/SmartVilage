<?php

namespace App\Livewire;

use App\Models\Hamlet;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageEducationInstitution;
use App\Support\AdministrationScope;
use App\Support\VillageEducationCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class VillageEducationManager extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public string $categoryFilter = '';

    public string $levelFilter = '';

    public string $villageFilter = '';

    public string $notice = '';

    public string $errorNotice = '';

    public int $flash = 0;

    public function mount(): void
    {
        $user = $this->actor();
        abort_unless($user && $user->hasPermission('profil_desa.view'), 403);

        if ($user->scope_type === 'village' && $user->scope_id) {
            $this->villageFilter = (string) $user->scope_id;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedLevelFilter(): void
    {
        $this->resetPage();
    }

    public function updatedVillageFilter(): void
    {
        $this->resetPage();
    }

    public function saveForm(array $payload, ?int $editingId = null): void
    {
        $this->authorizeManage();
        $user = $this->actor();

        $validated = Validator::make($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'category' => ['required', 'string', Rule::in(array_keys(VillageEducationCatalog::CATEGORIES))],
            'level' => ['required', 'string', Rule::in(array_keys(VillageEducationCatalog::LEVELS))],
            'name' => ['required', 'string', 'max:160'],
            'npsn_or_code' => ['nullable', 'string', 'max:40'],
            'accreditation_status' => ['required', 'string', Rule::in(array_keys(VillageEducationCatalog::ACCREDITATIONS))],
            'ownership' => ['required', 'string', Rule::in(array_keys(VillageEducationCatalog::OWNERSHIPS))],
            'teacher_count' => ['required', 'integer', 'min:0', 'max:99999'],
            'student_count' => ['required', 'integer', 'min:0', 'max:999999'],
            'classroom_count' => ['required', 'integer', 'min:0', 'max:9999'],
            'condition_status' => ['required', 'string', Rule::in(array_keys(VillageEducationCatalog::CONDITIONS))],
            'hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'address' => ['nullable', 'string', 'max:220'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'village_id' => 'Desa',
            'category' => 'Kategori Pendidikan',
            'level' => 'Jenjang Pendidikan',
            'name' => 'Nama Sekolah / Lembaga',
            'teacher_count' => 'Jumlah Guru / Pendidik',
            'student_count' => 'Jumlah Siswa / Peserta Didik',
            'classroom_count' => 'Jumlah Ruang Kelas',
        ])->validate();

        $villageId = (int) $validated['village_id'];
        abort_unless($this->scope()->allowsVillage($user, $villageId), 403);

        $hamletId = ($validated['hamlet_id'] ?? '') !== '' ? (int) $validated['hamlet_id'] : null;
        if ($hamletId !== null) {
            abort_unless(Hamlet::where('id', $hamletId)->where('village_id', $villageId)->exists(), 422);
        }

        $data = [
            'village_id' => $villageId,
            'category' => $validated['category'],
            'level' => $validated['level'],
            'name' => trim($validated['name']),
            'npsn_or_code' => trim((string) ($validated['npsn_or_code'] ?? '')) ?: null,
            'accreditation_status' => $validated['accreditation_status'],
            'ownership' => $validated['ownership'],
            'teacher_count' => (int) $validated['teacher_count'],
            'student_count' => (int) $validated['student_count'],
            'classroom_count' => (int) $validated['classroom_count'],
            'condition_status' => $validated['condition_status'],
            'hamlet_id' => $hamletId,
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'latitude' => ($validated['latitude'] ?? '') !== '' ? (float) $validated['latitude'] : null,
            'longitude' => ($validated['longitude'] ?? '') !== '' ? (float) $validated['longitude'] : null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'updated_by' => $user->id,
        ];

        if ($editingId) {
            $record = $this->findScopedRecord($editingId);
            $record->update($data);
            $this->notice = 'Data lembaga pendidikan berhasil diperbarui.';
        } else {
            $data['created_by'] = $user->id;
            VillageEducationInstitution::create($data);
            $this->notice = 'Data lembaga pendidikan berhasil ditambahkan.';
        }

        $this->errorNotice = '';
        $this->flash++;
        $this->dispatch('education-saved');
    }

    public function deleteRecord(int $id): void
    {
        $this->authorizeManage();
        $record = $this->findScopedRecord($id);
        $record->delete();

        $this->notice = 'Data lembaga pendidikan berhasil dihapus.';
        $this->errorNotice = '';
        $this->flash++;
    }

    public function render(): View
    {
        $user = $this->actor();
        $canManage = $user->hasPermission('profil_desa.manage');

        $scopedVillagesQuery = $this->scope()->apply($user, Village::query(), 'id');
        $requiresVillageFilter = (clone $scopedVillagesQuery)->count() > 1;

        $villages = $requiresVillageFilter
            ? Village::query()
                ->whereIn('id', VillageEducationInstitution::query()->select('village_id')->distinct())
                ->when($this->villageFilter !== '', fn ($q) => $q->orWhere('id', (int) $this->villageFilter))
                ->tap(fn ($q) => $this->scope()->apply($user, $q, 'id'))
                ->orderBy('name')
                ->limit(100)
                ->get(['id', 'name'])
            : (clone $scopedVillagesQuery)->orderBy('name')->get(['id', 'name']);

        if ($villages->isEmpty() && $requiresVillageFilter) {
            $villages = (clone $scopedVillagesQuery)->orderBy('name')->limit(50)->get(['id', 'name']);
        }

        $activeVillageId = $this->villageFilter !== '' ? (int) $this->villageFilter : ($villages->count() === 1 ? $villages->first()->id : null);

        $query = $this->scope()->apply(
            $user,
            VillageEducationInstitution::query()->with(['village:id,name', 'hamlet:id,name'])
        );

        if ($activeVillageId) {
            $query->where('village_id', $activeVillageId);
        }
        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }
        if ($this->levelFilter !== '') {
            $query->where('level', $this->levelFilter);
        }
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('npsn_or_code', 'like', $term)
                ->orWhere('address', 'like', $term));
        }

        $statsBase = (clone $query);
        $teachers = (int) (clone $statsBase)->sum('teacher_count');
        $students = (int) (clone $statsBase)->sum('student_count');

        $summary = [
            'total_units' => (clone $statsBase)->count(),
            'total_teachers' => $teachers,
            'total_students' => $students,
            'ratio' => $teachers > 0 ? '1 : '.round($students / $teachers, 1) : '—',
        ];

        $records = $query->orderBy('category')->orderBy('level')->orderBy('name')->paginate(12);

        $dropdownVillageIds = $villages->pluck('id')->merge($records->pluck('village_id'))->filter()->unique()->take(100)->values();
        $hamlets = $dropdownVillageIds->isNotEmpty()
            ? Hamlet::whereIn('village_id', $dropdownVillageIds)->where('is_active', true)->orderBy('name')->get(['id', 'village_id', 'name'])
            : collect();

        $mapVillageId = $activeVillageId ?: ($villages->first()?->id ? (int) $villages->first()->id : null);

        return view('livewire.village-education-manager', [
            'records' => $records,
            'summary' => $summary,
            'villages' => $villages,
            'hamlets' => $hamlets,
            'defaultVillageId' => (string) ($activeVillageId ?? $villages->first()?->id ?? ''),
            'canManage' => $canManage,
            'requiresVillageFilter' => $requiresVillageFilter,
            'mapPickerOptions' => \App\Support\MapConfiguration::options($this->actor(), $mapVillageId, null, ['editable' => true, 'selectionZoom' => 16]),
        ]);
    }

    private function findScopedRecord(int $id): VillageEducationInstitution
    {
        $record = VillageEducationInstitution::findOrFail($id);
        abort_unless($this->scope()->allowsVillage($this->actor(), $record->village_id), 403);

        return $record;
    }

    private function authorizeManage(): void
    {
        abort_unless($this->actor()?->hasPermission('profil_desa.manage'), 403);
    }

    private function actor(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }

    private function scope(): AdministrationScope
    {
        return app(AdministrationScope::class);
    }
}
