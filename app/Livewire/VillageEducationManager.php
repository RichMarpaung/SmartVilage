<?php

namespace App\Livewire;

use App\Models\Hamlet;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageEducationInstitution;
use App\Models\VillageEducationMember;
use App\Support\AdministrationScope;
use App\Support\VillageEducationCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class VillageEducationManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public string $categoryFilter = '';

    public string $levelFilter = '';

    public string $villageFilter = '';

    public string $selectedCategory = '';

    public string $selectedLevel = '';

    public ?int $membersInstitutionId = null;

    public string $memberTab = 'TEACHER';

    public string $memberSourceType = 'RESIDENT';

    public string $residentSearch = '';

    public ?int $selectedResidentId = null;

    public string $memberManualName = '';

    public string $memberManualNik = '';

    public string $memberManualGender = 'MALE';

    public string $memberManualReason = '';

    public string $memberRoleOrClass = '';

    public string $memberNipOrNisn = '';

    public string $memberEmploymentOrStatus = '';

    public string $memberPhone = '';

    public $supportingDocument = null;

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

    public function openGroup(string $category, string $level): void
    {
        $this->selectedCategory = $category;
        $this->selectedLevel = $level;
        $this->resetPage();
    }

    public function closeGroup(): void
    {
        $this->selectedCategory = '';
        $this->selectedLevel = '';
        $this->resetPage();
    }

    public function openMembers(int $institutionId, string $tab = 'TEACHER'): void
    {
        $institution = $this->findScopedRecord($institutionId);
        $this->membersInstitutionId = $institution->id;
        $this->memberTab = in_array($tab, ['TEACHER', 'STUDENT'], true) ? $tab : 'TEACHER';
        $this->resetMemberForm();
    }

    public function closeMembers(): void
    {
        $this->membersInstitutionId = null;
        $this->resetMemberForm();
    }

    public function switchMemberTab(string $tab): void
    {
        $this->memberTab = in_array($tab, ['TEACHER', 'STUDENT'], true) ? $tab : 'TEACHER';
        $this->resetMemberForm();
    }

    public function selectResident(int $residentId): void
    {
        $this->selectedResidentId = $residentId;
        $resident = Resident::find($residentId, ['id', 'full_name', 'nik']);
        if ($resident) {
            $this->residentSearch = $resident->full_name.' ('.$resident->nik.')';
        }
    }

    public function addMember(): void
    {
        $this->authorizeManage();
        abort_unless($this->membersInstitutionId !== null, 404);
        $institution = $this->findScopedRecord($this->membersInstitutionId);
        $user = $this->actor();

        $rules = [
            'memberTab' => ['required', Rule::in(['TEACHER', 'STUDENT'])],
            'memberSourceType' => ['required', Rule::in(['RESIDENT', 'MANUAL'])],
            'memberRoleOrClass' => ['nullable', 'string', 'max:100'],
            'memberNipOrNisn' => ['nullable', 'string', 'max:40'],
            'memberEmploymentOrStatus' => ['nullable', 'string', 'max:60'],
            'memberPhone' => ['nullable', 'string', 'max:40'],
        ];

        if ($this->memberSourceType === 'RESIDENT') {
            $rules['selectedResidentId'] = ['required', 'integer', 'exists:residents,id'];
        } else {
            $rules['memberManualName'] = ['required', 'string', 'max:160'];
            $rules['memberManualNik'] = ['nullable', 'string', 'max:32'];
            $rules['memberManualGender'] = ['required', Rule::in(['MALE', 'FEMALE'])];
            $rules['memberManualReason'] = ['required', 'string', 'min:3', 'max:255'];
        }

        $this->validate($rules, [], [
            'selectedResidentId' => 'Penduduk Mamuju Tengah',
            'memberManualName' => 'Nama Lengkap',
            'memberManualReason' => 'Alasan Input Manual',
        ]);

        $residentId = null;
        if ($this->memberSourceType === 'RESIDENT') {
            $regencyId = $institution->village?->district?->regency_id;
            $resident = Resident::query()
                ->where('life_status', 'ALIVE')
                ->when($regencyId, fn ($q) => $q->whereHas('village.district', fn ($dq) => $dq->where('regency_id', $regencyId)))
                ->when(! $regencyId, fn ($q) => $q->where('village_id', $institution->village_id))
                ->findOrFail($this->selectedResidentId);
            $residentId = $resident->id;
        }

        VillageEducationMember::create([
            'institution_id' => $institution->id,
            'member_type' => $this->memberTab,
            'source_type' => $this->memberSourceType,
            'resident_id' => $residentId,
            'manual_name' => $this->memberSourceType === 'MANUAL' ? trim($this->memberManualName) : null,
            'manual_nik' => $this->memberSourceType === 'MANUAL' ? (trim($this->memberManualNik) ?: null) : null,
            'manual_gender' => $this->memberSourceType === 'MANUAL' ? $this->memberManualGender : null,
            'manual_reason' => $this->memberSourceType === 'MANUAL' ? trim($this->memberManualReason) : null,
            'role_or_class' => trim($this->memberRoleOrClass) ?: null,
            'nip_or_nisn' => trim($this->memberNipOrNisn) ?: null,
            'employment_or_status' => trim($this->memberEmploymentOrStatus) ?: ($this->memberTab === 'TEACHER' ? 'Aktif Mengajar' : 'Aktif'),
            'phone' => trim($this->memberPhone) ?: null,
            'is_active' => true,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $this->syncCountsFromMembers($institution);
        $this->resetMemberForm();
        $this->notice = ($this->memberTab === 'TEACHER' ? 'Data guru' : 'Data murid').' berhasil ditambahkan ke '.$institution->name.'.';
        $this->flash++;
    }

    public function deleteMember(int $memberId): void
    {
        $this->authorizeManage();
        $member = VillageEducationMember::findOrFail($memberId);
        $institution = $this->findScopedRecord($member->institution_id);
        $member->delete();

        $this->syncCountsFromMembers($institution);
        $this->notice = 'Data anggota sekolah berhasil dihapus.';
        $this->flash++;
    }

    private function syncCountsFromMembers(VillageEducationInstitution $institution): void
    {
        $teacherMembers = $institution->teachers()->count();
        $studentMembers = $institution->students()->count();

        $updates = [];
        if ($teacherMembers !== (int) $institution->teacher_count) {
            $updates['teacher_count'] = $teacherMembers;
        }
        if ($studentMembers !== (int) $institution->student_count) {
            $updates['student_count'] = $studentMembers;
        }
        if ($updates !== []) {
            $institution->update($updates);
        }
    }

    private function resetMemberForm(): void
    {
        $this->memberSourceType = 'RESIDENT';
        $this->residentSearch = '';
        $this->selectedResidentId = null;
        $this->memberManualName = '';
        $this->memberManualNik = '';
        $this->memberManualGender = 'MALE';
        $this->memberManualReason = '';
        $this->memberRoleOrClass = '';
        $this->memberNipOrNisn = '';
        $this->memberEmploymentOrStatus = '';
        $this->memberPhone = '';
        $this->resetValidation();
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
            'teacher_count' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'student_count' => ['nullable', 'integer', 'min:0', 'max:999999'],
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

        $record = $editingId ? $this->findScopedRecord($editingId) : null;

        $data = [
            'village_id' => $villageId,
            'category' => $validated['category'],
            'level' => $validated['level'],
            'name' => trim($validated['name']),
            'npsn_or_code' => trim((string) ($validated['npsn_or_code'] ?? '')) ?: null,
            'accreditation_status' => $validated['accreditation_status'],
            'ownership' => $validated['ownership'],
            'teacher_count' => $record ? $record->teachers()->count() : 0,
            'student_count' => $record ? $record->students()->count() : 0,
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

        if ($this->supportingDocument) {
            $this->validate([
                'supportingDocument' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            ], [
                'supportingDocument.mimes' => 'Dokumen pendukung/SK harus berformat PDF, JPG, PNG, atau WEBP.',
                'supportingDocument.max' => 'Ukuran dokumen pendukung maksimal 5 MB.',
            ]);
        }

        if ($this->supportingDocument) {
            if ($record?->supporting_document_path && Storage::disk('local')->exists($record->supporting_document_path)) {
                Storage::disk('local')->delete($record->supporting_document_path);
            }
            $data['supporting_document_path'] = $this->supportingDocument->store('village-education/'.$villageId, 'local');
            $data['supporting_document_name'] = $this->supportingDocument->getClientOriginalName();
            $data['supporting_document_mime'] = $this->supportingDocument->getMimeType() ?: 'application/pdf';
        }

        if ($record) {
            $record->update($data);
            $this->notice = 'Data lembaga pendidikan berhasil diperbarui.';
        } else {
            $data['created_by'] = $user->id;
            VillageEducationInstitution::create($data);
            $this->notice = 'Data lembaga pendidikan berhasil ditambahkan.';
        }

        $this->supportingDocument = null;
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
            VillageEducationInstitution::query()
                ->with(['village:id,name', 'hamlet:id,name'])
                ->withCount(['teachers', 'students'])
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

        $isDrilldown = $this->selectedCategory !== '' || trim($this->search) !== '';

        $groupedSummary = collect();
        if (! $isDrilldown) {
            $allItems = (clone $statsBase)
                ->orderBy('category')
                ->orderBy('level')
                ->orderBy('name')
                ->get(['id', 'category', 'level', 'name', 'teacher_count', 'student_count', 'latitude', 'longitude']);

            $groupedSummary = $allItems
                ->groupBy(fn (VillageEducationInstitution $item) => $item->category.'||'.$item->level)
                ->map(function ($group) {
                    $first = $group->first();

                    return [
                        'category' => $first->category,
                        'category_label' => VillageEducationCatalog::CATEGORIES[$first->category] ?? $first->category,
                        'level' => $first->level,
                        'item_count' => $group->count(),
                        'teacher_total' => (int) $group->sum('teacher_count'),
                        'student_total' => (int) $group->sum('student_count'),
                        'gis_count' => $group->filter(fn ($i) => $i->latitude !== null && $i->longitude !== null)->count(),
                        'sample_names' => $group->pluck('name')->take(3)->implode(', '),
                    ];
                })
                ->values();
        }

        if ($this->selectedCategory !== '') {
            $query->where('category', $this->selectedCategory);
            if ($this->selectedLevel !== '') {
                $query->where('level', $this->selectedLevel);
            }
        }

        $records = $query->orderBy('category')->orderBy('level')->orderBy('name')->paginate(12);

        $dropdownVillageIds = $villages->pluck('id')->merge($records->pluck('village_id'))->filter()->unique()->take(100)->values();
        $hamlets = $dropdownVillageIds->isNotEmpty()
            ? Hamlet::whereIn('village_id', $dropdownVillageIds)->where('is_active', true)->orderBy('name')->get(['id', 'village_id', 'name'])
            : collect();

        $centerVillage = $activeVillageId
            ? Village::find($activeVillageId, ['id', 'latitude', 'longitude'])
            : ($villages->first()?->id ? Village::find($villages->first()->id, ['id', 'latitude', 'longitude']) : null);

        $membersInstitution = null;
        $memberRows = collect();
        $residentOptions = [];
        $selectedResidentPreview = null;

        if ($this->membersInstitutionId !== null) {
            $membersInstitution = VillageEducationInstitution::with('village.district')
                ->withCount(['teachers', 'students'])
                ->find($this->membersInstitutionId);

            if ($membersInstitution && $this->scope()->allowsVillage($user, $membersInstitution->village_id)) {
                $memberRows = $membersInstitution->members()
                    ->with('resident:id,full_name,nik,gender,village_id')
                    ->with('resident.village:id,name')
                    ->where('member_type', $this->memberTab)
                    ->orderByDesc('id')
                    ->get();

                $regencyId = $membersInstitution->village?->district?->regency_id;
                $resQuery = Resident::query()
                    ->with('village:id,name')
                    ->where('life_status', 'ALIVE')
                    ->when($regencyId, fn ($q) => $q->whereHas('village.district', fn ($dq) => $dq->where('regency_id', $regencyId)))
                    ->when(! $regencyId, fn ($q) => $q->where('village_id', $membersInstitution->village_id));

                if (trim($this->residentSearch) !== '') {
                    $term = '%'.trim($this->residentSearch).'%';
                    $resQuery->where(fn ($q) => $q->where('full_name', 'like', $term)->orWhere('nik', 'like', $term));
                }

                $residentOptions = $resQuery->orderBy('full_name')->limit(15)->get(['id', 'full_name', 'nik', 'village_id'])
                    ->map(fn (Resident $r) => [
                        'value' => $r->id,
                        'label' => $r->full_name,
                        'meta' => 'NIK '.$r->nik.' · Desa '.($r->village?->name ?? '—'),
                    ])
                    ->all();

                if ($this->selectedResidentId) {
                    $selectedResidentPreview = Resident::with('village:id,name')->find($this->selectedResidentId, ['id', 'full_name', 'nik', 'gender', 'village_id']);
                }
            }
        }

        $mapVillageId = $activeVillageId ?: ($villages->first()?->id ? (int) $villages->first()->id : null);

        return view('livewire.village-education-manager', [
            'records' => $records,
            'groupedSummary' => $groupedSummary,
            'isDrilldown' => $isDrilldown,
            'summary' => $summary,
            'villages' => $villages,
            'hamlets' => $hamlets,
            'defaultVillageId' => (string) ($activeVillageId ?? $villages->first()?->id ?? ''),
            'defaultCategory' => $this->selectedCategory !== '' ? $this->selectedCategory : 'FORMAL',
            'defaultLevel' => $this->selectedLevel !== '' ? $this->selectedLevel : 'SD / MI',
            'centerLat' => (float) ($centerVillage?->latitude ?? -2.0864),
            'centerLng' => (float) ($centerVillage?->longitude ?? 119.3400),
            'membersInstitution' => $membersInstitution,
            'memberRows' => $memberRows,
            'residentOptions' => $residentOptions,
            'selectedResidentPreview' => $selectedResidentPreview,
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
