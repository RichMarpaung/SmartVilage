<?php

namespace App\Livewire;

use App\Actions\ImportVillageOfficials;
use App\Actions\ManageOfficialAccess;
use App\Actions\ManageVillageOfficialAssignment;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class VillageOfficials extends Component
{
    use InteractsWithAdministrationVillage;
    use WithFileUploads;

    public string $mode = 'organization';

    public string $scopeTab = 'officials';

    public string $search = '';

    public string $status = '';

    public int $page = 1;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    public ?int $registerVillageId = null;

    public string $residentSearch = '';

    public string $selectedResidentLabel = '';

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public bool $cvFormOpen = false;

    public array $cvForm = [];

    public array $form = [];

    public $photo = null;

    public $appointmentDocument = null;

    public $dismissalDocument = null;

    public ?string $notice = null;

    public bool $importModalOpen = false;

    public $importFile = null;

    public bool $accountModalOpen = false;

    public array $accountForm = [];

    public function mount(string $mode = 'organization', string $scopeTab = 'officials'): void
    {
        abort_unless(in_array($mode, ['organization', 'bpd_structure', 'register'], true), 404);
        abort_unless($this->canViewOfficials(), 403);
        $this->mode = $mode;
        $this->scopeTab = in_array($scopeTab, ['officials', 'bpd', 'history'], true) ? $scopeTab : 'officials';

        if ($this->user()->scope_type === 'village') {
            $village = Village::query()->find($this->user()->scope_id);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedRegisterVillageSearch(): void
    {
        if ($this->registerVillageSearch === $this->selectedRegisterVillageLabel) {
            return;
        }

        $this->registerVillageId = null;
        $this->selectedRegisterVillageLabel = '';
        $this->detailUid = null;
        $this->resetPage();
    }

    public function selectRegisterVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->registerVillageId = $village->id;
        $this->registerVillageSearch = $village->name;
        $this->selectedRegisterVillageLabel = $village->name;
        $this->detailUid = null;
        $this->resetPage();
    }

    public function updatedResidentSearch(): void
    {
        if ($this->residentSearch === $this->selectedResidentLabel) {
            return;
        }

        $this->form['resident_id'] = '';
        $this->selectedResidentLabel = '';
    }

    public function updatedFormSourceType(string $sourceType): void
    {
        if ($sourceType === 'RESIDENT') {
            foreach (['official_name', 'gender', 'birth_place', 'birth_date', 'religion', 'last_education', 'external_reason'] as $field) {
                $this->form[$field] = '';
            }
        } else {
            $this->form['resident_id'] = '';
            $this->residentSearch = '';
            $this->selectedResidentLabel = '';
        }

        $this->resetValidation();
    }

    public function selectResident(int $id, AdministrationScope $scope): void
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        abort_unless($scope->allowsVillage($this->user(), $villageId), 403);
        $resident = Resident::query()
            ->whereKey($id)
            ->where('village_id', $villageId)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        $this->form['resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
        $this->selectedResidentLabel = $resident->full_name;
        $this->resetValidation('form.resident_id');
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->assignmentQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function openCreate(): void
    {
        abort_unless($this->canManageOfficials(), 403);
        $this->form = $this->emptyForm();
        $this->initializeAdministrationVillage();
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->editingUid = null;
        $this->detailUid = null;
        $this->photo = null;
        $this->appointmentDocument = null;
        $this->dismissalDocument = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->canManageOfficials(), 403);
        $assignment = $this->scopedAssignments()->with('resident')->where('uid', $uid)->firstOrFail();
        $this->editingUid = $assignment->uid;
        $this->photo = null;
        $this->appointmentDocument = null;
        $this->dismissalDocument = null;
        $this->form = [
            'village_id' => $assignment->village_id,
            'position_id' => $assignment->position_id,
            'hamlet_id' => $assignment->hamlet_id ?? '',
            'community_unit_id' => $assignment->community_unit_id ?? '',
            'neighborhood_unit_id' => $assignment->neighborhood_unit_id ?? '',
            'source_type' => $assignment->source_type,
            'resident_id' => $assignment->resident_id ?? '',
            'official_name' => $assignment->source_type === 'EXTERNAL' ? $assignment->official_name : '',
            'niap' => $assignment->niap ?? '',
            'nip' => $assignment->nip ?? '',
            'gender' => $assignment->gender ?? '',
            'birth_place' => $assignment->birth_place ?? '',
            'birth_date' => $assignment->birth_date?->format('Y-m-d') ?? '',
            'religion' => $assignment->religion ?? '',
            'rank_grade' => $assignment->rank_grade ?? '',
            'last_education' => $assignment->last_education ?? '',
            'appointment_type' => $assignment->appointment_type,
            'appointment_decision_number' => $assignment->appointment_decision_number,
            'appointment_decision_date' => $assignment->appointment_decision_date->format('Y-m-d'),
            'started_at' => $assignment->started_at->format('Y-m-d'),
            'dismissal_decision_number' => $assignment->dismissal_decision_number ?? '',
            'dismissal_decision_date' => $assignment->dismissal_decision_date?->format('Y-m-d') ?? '',
            'ended_at' => $assignment->ended_at?->format('Y-m-d') ?? '',
            'external_reason' => $assignment->external_reason ?? '',
            'notes' => $assignment->notes ?? '',
        ];
        $this->initializeAdministrationVillage((int) $assignment->village_id);
        $this->residentSearch = $assignment->resident?->full_name ?? '';
        $this->selectedResidentLabel = $this->residentSearch;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageOfficialAssignment $manager): void
    {
        abort_unless($this->canManageOfficials(), 403);
        $this->enforceAdministrationVillageScope();
        $this->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'appointmentDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'dismissalDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $payload = $this->validatedForm();
        $existing = $this->editingUid
            ? $this->scopedAssignments()->where('uid', $this->editingUid)->firstOrFail()
            : null;
        $oldPhoto = $existing?->photo_path;
        $oldAppointmentDoc = $existing?->appointment_document_path;
        $oldDismissalDoc = $existing?->dismissal_document_path;
        if ($this->photo) {
            $payload['photo_path'] = $this->photo->store('village-officials', 'local');
        }
        if ($this->appointmentDocument) {
            $payload['appointment_document_path'] = $this->appointmentDocument->store('village-official-sk', 'local');
        }
        if ($this->dismissalDocument) {
            $payload['dismissal_document_path'] = $this->dismissalDocument->store('village-official-sk', 'local');
        }
        $assignment = $existing
            ? $manager->update($this->user(), $existing, $payload)
            : $manager->create($this->user(), $payload);
        if ($this->photo && $oldPhoto && $oldPhoto !== $assignment->photo_path) {
            Storage::disk('local')->delete($oldPhoto);
        }
        if ($this->appointmentDocument && $oldAppointmentDoc && $oldAppointmentDoc !== $assignment->appointment_document_path) {
            Storage::disk('local')->delete($oldAppointmentDoc);
        }
        if ($this->dismissalDocument && $oldDismissalDoc && $oldDismissalDoc !== $assignment->dismissal_document_path) {
            Storage::disk('local')->delete($oldDismissalDoc);
        }

        $wasEditing = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->photo = null;
        $this->appointmentDocument = null;
        $this->dismissalDocument = null;
        $this->detailUid = $assignment->uid;
        $this->registerVillageId = (int) $assignment->village_id;
        $this->registerVillageSearch = $assignment->village?->name ?? $this->registerVillageSearch;
        $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        $this->notice = $wasEditing
            ? 'Data aparat Pemerintah Desa berhasil diperbarui.'
            : 'Data aparat Pemerintah Desa berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $assignment = $this->scopedAssignments()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->formOpen = false;
        $this->accountModalOpen = false;
        $this->cvFormOpen = false;
        $this->loadCvForm($assignment);
        $this->notice = null;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->cvFormOpen = false;
    }

    public function openCvForm(): void
    {
        abort_unless($this->canManageOfficials(), 403);
        if (! $this->detailUid) {
            return;
        }
        $assignment = $this->scopedAssignments()->where('uid', $this->detailUid)->firstOrFail();
        $this->loadCvForm($assignment);
        $this->cvFormOpen = true;
    }

    public function closeCvForm(): void
    {
        $this->cvFormOpen = false;
    }

    public function addCvRow(string $section): void
    {
        if (! in_array($section, ['education_history', 'career_history', 'organization_history'], true)) {
            return;
        }
        $rows = $this->cvForm[$section] ?? [];
        $rows[] = match ($section) {
            'education_history' => ['period' => '', 'institution' => ''],
            'career_history' => ['period' => '', 'role_institution' => ''],
            'organization_history' => ['period' => '', 'role_organization' => ''],
        };
        $this->cvForm[$section] = $rows;
    }

    public function removeCvRow(string $section, int $index): void
    {
        if (! isset($this->cvForm[$section][$index])) {
            return;
        }
        unset($this->cvForm[$section][$index]);
        $this->cvForm[$section] = array_values($this->cvForm[$section]);
    }

    public function saveCvProfile(): void
    {
        abort_unless($this->canManageOfficials(), 403);
        if (! $this->detailUid) {
            return;
        }
        $assignment = $this->scopedAssignments()->where('uid', $this->detailUid)->firstOrFail();

        $validated = $this->validate([
            'cvForm.period_number' => ['nullable', 'integer', 'min:1', 'max:20'],
            'cvForm.phone' => ['nullable', 'string', 'max:40'],
            'cvForm.email' => ['nullable', 'email', 'max:120'],
            'cvForm.domicile_address' => ['nullable', 'string', 'max:255'],
            'cvForm.trainings' => ['nullable', 'string', 'max:1000'],
            'cvForm.skills' => ['nullable', 'string', 'max:500'],
            'cvForm.education_history' => ['array'],
            'cvForm.education_history.*.period' => ['nullable', 'string', 'max:60'],
            'cvForm.education_history.*.institution' => ['nullable', 'string', 'max:180'],
            'cvForm.career_history' => ['array'],
            'cvForm.career_history.*.period' => ['nullable', 'string', 'max:60'],
            'cvForm.career_history.*.role_institution' => ['nullable', 'string', 'max:200'],
            'cvForm.organization_history' => ['array'],
            'cvForm.organization_history.*.period' => ['nullable', 'string', 'max:60'],
            'cvForm.organization_history.*.role_organization' => ['nullable', 'string', 'max:200'],
        ])['cvForm'];

        $cleanRows = static fn (array $rows, string $firstKey, string $secondKey): array => collect($rows)
            ->map(fn ($r) => [
                $firstKey => trim((string) ($r[$firstKey] ?? '')),
                $secondKey => trim((string) ($r[$secondKey] ?? '')),
            ])
            ->filter(fn ($r) => $r[$firstKey] !== '' || $r[$secondKey] !== '')
            ->values()
            ->all();

        $cvProfile = [
            'period_number' => ! empty($validated['period_number']) ? (int) $validated['period_number'] : null,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'domicile_address' => trim((string) ($validated['domicile_address'] ?? '')) ?: null,
            'trainings' => trim((string) ($validated['trainings'] ?? '')) ?: null,
            'skills' => trim((string) ($validated['skills'] ?? '')) ?: null,
            'education_history' => $cleanRows($validated['education_history'] ?? [], 'period', 'institution'),
            'career_history' => $cleanRows($validated['career_history'] ?? [], 'period', 'role_institution'),
            'organization_history' => $cleanRows($validated['organization_history'] ?? [], 'period', 'role_organization'),
        ];

        $assignment->update([
            'cv_profile' => $cvProfile,
            'updated_by' => $this->user()->id,
        ]);

        app(\App\Actions\RecordUserActivity::class)->handle($this->user(), 'VILLAGE_OFFICIAL_CV_UPDATED', 'Riwayat jabatan & CV aparatur diperbarui.', $assignment, null, $cvProfile, $assignment->village_id);
        $this->cvFormOpen = false;
        $this->notice = 'Riwayat jabatan & data CV aparatur berhasil disimpan.';
    }

    private function loadCvForm(VillageOfficialAssignment $assignment): void
    {
        $cv = $assignment->cv_profile ?? [];
        $this->cvForm = [
            'period_number' => $cv['period_number'] ?? '',
            'phone' => $cv['phone'] ?? ($assignment->resident?->phone ?? ''),
            'email' => $cv['email'] ?? ($assignment->resident?->user?->email ?? ''),
            'domicile_address' => $cv['domicile_address'] ?? ($assignment->resident?->current_address ?? ''),
            'trainings' => $cv['trainings'] ?? '',
            'skills' => $cv['skills'] ?? '',
            'education_history' => ! empty($cv['education_history']) ? $cv['education_history'] : [['period' => '', 'institution' => '']],
            'career_history' => ! empty($cv['career_history']) ? $cv['career_history'] : [['period' => '', 'role_institution' => '']],
            'organization_history' => ! empty($cv['organization_history']) ? $cv['organization_history'] : [['period' => '', 'role_organization' => '']],
        ];
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->photo = null;
        $this->appointmentDocument = null;
        $this->dismissalDocument = null;
        $this->resetValidation();
    }

    public function activateAccess(string $uid, ManageOfficialAccess $access): void
    {
        $access->grant($this->user(), $this->scopedAssignments()->with('position')->where('uid', $uid)->firstOrFail());
        $this->notice = 'Akses akun sesuai jabatan berhasil diaktifkan.';
    }

    public function revokeAccess(string $uid, ManageOfficialAccess $access): void
    {
        $access->revoke($this->user(), $this->scopedAssignments()->where('uid', $uid)->firstOrFail());
        $this->notice = 'Akses yang berasal dari jabatan ini berhasil dicabut.';
    }

    public function openImportModal(): void
    {
        abort_unless($this->canManageOfficials(), 403);
        $this->importFile = null;
        $this->importModalOpen = true;
        $this->resetValidation('importFile');
    }

    public function closeImportModal(): void
    {
        $this->importModalOpen = false;
        $this->importFile = null;
        $this->resetValidation('importFile');
    }

    public function executeImport(ImportVillageOfficials $importer): void
    {
        abort_unless($this->canManageOfficials(), 403);
        $villageId = $this->registerVillageId ?: ($this->user()->scope_type === 'village' ? (int) $this->user()->scope_id : null);
        if (! $villageId && $this->requiresAdministrationVillageSelection()) {
            throw ValidationException::withMessages(['importFile' => 'Silakan pilih desa terlebih dahulu pada filter sebelum melakukan impor.']);
        }

        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'importFile.required' => 'Silakan pilih berkas Excel terlebih dahulu.',
            'importFile.mimes' => 'Berkas harus berupa file spreadsheet Excel (.xlsx atau .xls).',
            'importFile.max' => 'Ukuran berkas tidak boleh melebihi 10 MB.',
        ]);

        $result = $importer->handle($this->user(), $this->importFile, $villageId);
        $this->notice = "Berhasil mengimpor aparatur: {$result['imported']} data baru, {$result['updated']} diperbarui dari {$result['rows_processed']} baris.";
        if (! empty($result['errors'])) {
            $this->notice .= ' Catatan: '.implode(' ', array_slice($result['errors'], 0, 3));
        }
        $this->closeImportModal();
        $this->page = 1;
    }

    public function openAccountModal(string $uid): void
    {
        abort_unless($this->canManageOfficialAccounts(), 403);
        $official = $this->scopedAssignments()->with(['position', 'resident.user'])->where('uid', $uid)->firstOrFail();

        $positionCode = $official->position?->code;
        $matchingRole = $positionCode ? Role::query()->where('code', $positionCode)->first() : null;
        $defaultRoleCode = $matchingRole?->code ?? 'operator_desa';

        $slug = Str::of($official->official_name)->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(20, '')->toString();
        $villageSlug = Str::of(Village::query()->whereKey($official->village_id)->value('name') ?? 'desa')->lower()->replaceMatches('/[^a-z0-9]+/', '')->limit(10, '')->toString();
        $suggestedUsername = ($slug ?: 'aparat').'_'.($villageSlug ?: 'desa');
        $suffix = 1;
        while (User::query()->where('username', $suggestedUsername)->exists()) {
            $suggestedUsername = ($slug ?: 'aparat').'_'.$suffix++;
        }

        $this->accountForm = [
            'assignment_uid' => $official->uid,
            'name' => $official->official_name,
            'username' => $suggestedUsername,
            'email' => str_replace('_', '.', $suggestedUsername).'@smartvillage.local',
            'password' => '',
            'role_code' => $defaultRoleCode,
        ];
        $this->accountModalOpen = true;
        $this->resetValidation();
    }

    public function createOfficialAccount(): void
    {
        abort_unless($this->canManageOfficialAccounts(), 403);
        $official = $this->scopedAssignments()->with(['resident.user'])->where('uid', (string) ($this->accountForm['assignment_uid'] ?? ''))->firstOrFail();

        $validated = $this->validate([
            'accountForm.name' => ['required', 'string', 'max:255'],
            'accountForm.username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'accountForm.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'accountForm.password' => ['required', 'string', 'min:8', 'max:100'],
            'accountForm.role_code' => ['required', Rule::exists('roles', 'code')],
        ], [
            'accountForm.username.unique' => 'Username sudah digunakan.',
            'accountForm.email.unique' => 'Email sudah digunakan.',
            'accountForm.password.min' => 'Password minimal 8 karakter.',
        ])['accountForm'];

        $role = Role::query()->where('code', $validated['role_code'])->firstOrFail();
        $account = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'resident_id' => $official->resident_id,
            'scope_type' => 'village',
            'scope_id' => $official->village_id,
            'is_active' => true,
        ]);
        $account->roles()->sync([$role->id]);

        $this->accountModalOpen = false;
        $this->accountForm = [];
        $this->notice = "Akun login @{$account->username} ({$role->name}) berhasil dibuat untuk {$official->official_name}.";
    }

    public function render(AdministrationScope $scope): View
    {
        $roleAccounts = $this->roleAccounts($scope);

        $detail = $this->detailUid
            ? $this->scopedAssignments()->with(['position.parent', 'resident.user', 'creator', 'updater', 'accessGrants'])->where('uid', $this->detailUid)->firstOrFail()
            : null;

        $detailSystemHistory = collect();
        $detailPeriodNumber = 1;
        if ($detail) {
            $detailSystemHistory = VillageOfficialAssignment::query()
                ->with('village:id,name')
                ->where('village_id', $detail->village_id)
                ->whereNull('village_organization_id')
                ->where(function (Builder $q) use ($detail): void {
                    if ($detail->resident_id) {
                        $q->where('resident_id', $detail->resident_id);
                    } else {
                        $q->where('official_name', $detail->official_name);
                    }
                })
                ->orderByDesc('started_at')
                ->orderByDesc('id')
                ->get();

            $computedPeriod = VillageOfficialAssignment::query()
                ->where('village_id', $detail->village_id)
                ->where('position_id', $detail->position_id)
                ->whereNull('village_organization_id')
                ->where('id', '<=', $detail->id)
                ->count();
            $detailPeriodNumber = (int) ($detail->cv_profile['period_number'] ?? max(1, $computedPeriod));
        }

        $kadesPeriodInfo = null;
        if ($this->registerVillageId) {
            $activeKades = VillageOfficialAssignment::query()
                ->where('village_id', $this->registerVillageId)
                ->whereNull('village_organization_id')
                ->whereHas('position', fn (Builder $q) => $q->where('code', 'kepala_desa'))
                ->orderByDesc('status')
                ->orderByDesc('started_at')
                ->first();
            if ($activeKades) {
                $kadesCount = VillageOfficialAssignment::query()
                    ->where('village_id', $this->registerVillageId)
                    ->whereNull('village_organization_id')
                    ->where('position_id', $activeKades->position_id)
                    ->count();
                $kadesPeriodInfo = [
                    'number' => (int) ($activeKades->cv_profile['period_number'] ?? max(1, $kadesCount)),
                    'name' => $activeKades->official_name,
                    'started' => $activeKades->started_at?->format('Y') ?? '—',
                    'ended' => $activeKades->ended_at?->format('Y') ?? 'Sekarang',
                ];
            }
        }

        return view('livewire.village-officials', [
            'table' => $this->tableData($this->assignmentQuery()),
            'detail' => $detail,
            'detailSystemHistory' => $detailSystemHistory,
            'detailPeriodNumber' => $detailPeriodNumber,
            'kadesPeriodInfo' => $kadesPeriodInfo,
            'roleAccounts' => $roleAccounts,
            'bpdHierarchy' => $this->bpdHierarchy($scope),
            'positions' => Position::query()->where('is_active', true)
                ->when($this->scopeTab === 'bpd', fn (Builder $q) => $q->where('organization_group', 'BPD'))
                ->when($this->scopeTab === 'officials', fn (Builder $q) => $q->whereIn('organization_group', ['VILLAGE_GOVERNMENT', 'OPERATIONAL']))
                ->when(! in_array($this->scopeTab, ['bpd', 'officials'], true), fn (Builder $q) => $q->whereIn('organization_group', ['VILLAGE_GOVERNMENT', 'BPD', 'OPERATIONAL']))
                ->orderBy('sort_order')->orderBy('name')->get(),
            'roleOptions' => Role::query()->whereIn('code', ['kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'kaur_perencanaan', 'kasi_pemerintahan', 'kasi_kesejahteraan', 'kasi_pelayanan', 'kepala_dusun', 'ketua_rw', 'ketua_rt', 'operator_desa'])->orderBy('name')->get(['code', 'name']),
            'canManageAccounts' => $this->canManageOfficialAccounts(),
            'hamletOptions' => Hamlet::query()->where('village_id', (int) ($this->form['village_id'] ?? 0))->where('is_active', true)->orderBy('name')->get(),
            'communityUnitOptions' => CommunityUnit::query()->whereHas('hamlet', fn (Builder $query) => $query->where('village_id', (int) ($this->form['village_id'] ?? 0)))->with('hamlet')->where('is_active', true)->orderBy('number')->get(),
            'neighborhoodUnitOptions' => NeighborhoodUnit::query()->whereHas('hamlet', fn (Builder $query) => $query->where('village_id', (int) ($this->form['village_id'] ?? 0)))->with(['hamlet', 'communityUnit'])->where('is_active', true)->orderBy('rt')->get(),
            'appointmentTypes' => VillageOfficialAssignment::APPOINTMENT_TYPES,
            'statusOptions' => VillageOfficialAssignment::STATUSES,
            'rankGrades' => $this->rankGrades(),
            'religions' => VillageOfficialAssignment::RELIGIONS,
            'educations' => VillageOfficialAssignment::EDUCATIONS,
            'residentOptions' => $this->residentOptions(),
            'selectedResident' => ($residentId = (int) ($this->form['resident_id'] ?? 0))
                && $scope->allowsVillage($this->user(), (int) ($this->form['village_id'] ?? 0))
                ? Resident::query()->whereKey($residentId)->where('village_id', (int) ($this->form['village_id'] ?? 0))->first()
                : null,
            'canManage' => $this->canManageOfficials(),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'registerVillageOptions' => $this->registerVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'printVillageId' => $this->registerVillageId,
        ]);
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->form['resident_id'] = '';
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
    }

    private function validatedForm(): array
    {
        $sourceType = (string) ($this->form['source_type'] ?? '');
        $payload = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.position_id' => ['required', 'integer', 'exists:positions,id'],
            'form.hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'form.community_unit_id' => ['nullable', 'integer', 'exists:community_units,id'],
            'form.neighborhood_unit_id' => ['nullable', 'integer', 'exists:neighborhood_units,id'],
            'form.source_type' => ['required', Rule::in(['RESIDENT', 'EXTERNAL'])],
            'form.resident_id' => ['nullable', 'required_if:form.source_type,RESIDENT', 'integer', 'exists:residents,id'],
            'form.official_name' => ['nullable', 'required_if:form.source_type,EXTERNAL', 'string', 'max:255'],
            'form.niap' => ['nullable', 'string', 'max:80'],
            'form.nip' => ['nullable', 'string', 'max:32'],
            'form.gender' => ['nullable', Rule::in(['MALE', 'FEMALE'])],
            'form.birth_place' => ['nullable', 'string', 'max:255'],
            'form.birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'form.religion' => ['nullable', Rule::in(array_keys(VillageOfficialAssignment::RELIGIONS))],
            'form.rank_grade' => ['nullable', Rule::in(array_keys($this->rankGrades()))],
            'form.last_education' => ['nullable', Rule::in(array_keys(VillageOfficialAssignment::EDUCATIONS))],
            'form.appointment_type' => ['required', Rule::in(array_keys(VillageOfficialAssignment::APPOINTMENT_TYPES))],
            'form.appointment_decision_number' => ['required', 'string', 'max:120'],
            'form.appointment_decision_date' => ['required', 'date'],
            'form.started_at' => ['required', 'date', 'after_or_equal:form.appointment_decision_date'],
            'form.dismissal_decision_number' => ['nullable', 'string', 'max:120', 'required_with:form.dismissal_decision_date'],
            'form.dismissal_decision_date' => ['nullable', 'date', 'required_with:form.dismissal_decision_number'],
            'form.ended_at' => ['nullable', 'date', 'after_or_equal:form.started_at', 'required_with:form.dismissal_decision_number,form.dismissal_decision_date'],
            'form.external_reason' => ['nullable', 'required_if:form.source_type,EXTERNAL', 'string', 'max:1000'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'form.resident_id.required_if' => 'Pilih penduduk yang akan ditempatkan.',
            'form.official_name.required_if' => 'Nama pejabat eksternal wajib diisi.',
            'form.external_reason.required_if' => 'Alasan input manual wajib dijelaskan.',
            'form.dismissal_decision_number.required_with' => 'Nomor SK Pemberhentian wajib diisi jika Tanggal SK Pemberhentian diisi.',
            'form.dismissal_decision_date.required_with' => 'Tanggal SK Pemberhentian wajib diisi jika Nomor SK Pemberhentian diisi.',
            'form.ended_at.required_with' => 'Tanggal Berakhir wajib diisi jika data SK Pemberhentian diisi.',
        ])['form'];

        $positionCode = Position::query()->whereKey($payload['position_id'])->value('code');
        $requiredTarget = ['kepala_dusun' => 'hamlet_id', 'ketua_rw' => 'community_unit_id', 'ketua_rt' => 'neighborhood_unit_id'][$positionCode] ?? null;
        if ($requiredTarget && blank($payload[$requiredTarget] ?? null)) {
            throw ValidationException::withMessages(['form.'.$requiredTarget => 'Wilayah jabatan wajib dipilih.']);
        }

        if ($sourceType === 'RESIDENT') {
            foreach (['official_name', 'gender', 'birth_place', 'birth_date', 'religion', 'last_education', 'external_reason'] as $field) {
                unset($payload[$field]);
            }
        }

        return $payload;
    }

    private function assignmentQuery(): Builder
    {
        return $this->scopedAssignments()
            ->with(['village', 'position.parent', 'resident.user', 'creator', 'updater'])
            ->when($this->registerVillageId, fn (Builder $query) => $query->where('village_id', $this->registerVillageId))
            ->when($this->mode === 'organization', fn (Builder $query) => $query->where('status', 'ACTIVE'))
            ->when($this->mode === 'register' && $this->scopeTab === 'bpd', fn (Builder $query) => $query->whereHas('position', fn (Builder $p) => $p->where('organization_group', 'BPD')))
            ->when($this->mode === 'register' && $this->scopeTab === 'officials', fn (Builder $query) => $query->whereDoesntHave('position', fn (Builder $p) => $p->where('organization_group', 'BPD')))
            ->when($this->mode === 'register' && $this->scopeTab === 'history', fn (Builder $query) => $query->where('status', 'ENDED'))
            ->when($this->mode === 'register' && $this->status, fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->search, function (Builder $query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(fn (Builder $nested) => $nested
                    ->where('official_name', 'like', $term)
                    ->orWhere('position_name', 'like', $term)
                    ->orWhere('niap', 'like', $term)
                    ->orWhere('nip', 'like', $term)
                    ->orWhere('appointment_decision_number', 'like', $term));
            })
            ->orderByDesc('status')
            ->orderByDesc('started_at')
            ->orderByDesc('id');
    }

    private function scopedAssignments(): Builder
    {
        return app(AdministrationScope::class)->apply(
            $this->user(), VillageOfficialAssignment::query(), 'village_official_assignments.village_id',
        );
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);
        $rows = $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return [
            'total' => $total, 'page' => $this->page, 'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total), 'rows' => $rows,
        ];
    }

    private function roleAccounts(AdministrationScope $scope): array
    {
        $villageId = (int) $this->registerVillageId;
        if ($this->mode !== 'organization' || ! $villageId || ! $scope->allowsVillage($this->user(), $villageId)) {
            return [];
        }

        $positions = Position::query()->where('is_active', true)
            ->whereIn('organization_group', ['VILLAGE_GOVERNMENT', 'OPERATIONAL'])
            ->get(['id', 'code', 'name', 'sort_order'])->keyBy('code');

        $activeAssignments = VillageOfficialAssignment::query()
            ->with(['position:id,code,name,sort_order', 'resident:id,uid,photo_path'])
            ->where('village_id', $villageId)
            ->where('status', 'ACTIVE')
            ->whereIn('position_id', $positions->pluck('id'))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();

        $assignmentsByCode = $activeAssignments->groupBy(fn (VillageOfficialAssignment $a) => $a->position?->code ?? '');

        return User::query()->with(['roles', 'resident:id,uid,photo_path'])
            ->where('scope_type', 'village')->where('scope_id', $villageId)->where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('code', $positions->keys()))
            ->get()
            ->flatMap(function (User $account) use ($positions, $assignmentsByCode) {
                return $account->roles->filter(fn ($role) => $positions->has($role->code))
                    ->map(function ($role) use ($account, $positions, $assignmentsByCode) {
                        $posAssignments = $assignmentsByCode->get($role->code, collect());
                        $matched = $posAssignments->firstWhere('resident_id', $account->resident_id) ?? $posAssignments->first();
                        $photoUrl = $matched?->photoUrl()
                            ?? ($account->resident?->photo_path ? route('residents.photo', $account->resident->uid) : null);

                        return [
                            'code' => $role->code,
                            'assignment_uid' => $matched?->uid,
                            'official_name' => $matched?->official_name,
                            'photo_url' => $photoUrl,
                            'username' => $account->username,
                            'name' => $account->name,
                            'position' => $positions->get($role->code)->name,
                            'sort_order' => $positions->get($role->code)->sort_order,
                        ];
                    });
            })
            ->sortBy(fn (array $card) => sprintf('%04d-%s', $card['sort_order'], $card['name']))
            ->values()->all();
    }

    private function bpdHierarchy(AdministrationScope $scope): array
    {
        $villageId = (int) $this->registerVillageId;
        if ($this->mode !== 'bpd_structure' || ! $villageId || ! $scope->allowsVillage($this->user(), $villageId)) {
            return ['total' => 0, 'ketua' => [], 'pimpinan' => [], 'divisions' => [], 'anggota' => []];
        }

        $items = VillageOfficialAssignment::query()
            ->with(['position:id,code,name,sort_order,organization_group', 'resident:id,uid,photo_path'])
            ->where('village_id', $villageId)
            ->where('status', 'ACTIVE')
            ->whereHas('position', fn (Builder $q) => $q->where('organization_group', 'BPD'))
            ->get()
            ->sortBy(fn (VillageOfficialAssignment $a) => sprintf('%04d-%s', $a->position?->sort_order ?? 999, $a->official_name))
            ->map(fn (VillageOfficialAssignment $a) => [
                'uid' => $a->uid,
                'code' => $a->position?->code ?? '',
                'name' => $a->official_name,
                'position' => $a->position_name,
                'photo_url' => $a->photoUrl(),
            ])
            ->values();

        $divisionCodes = [
            'ketua_bidang_pemerintahan_bpd',
            'anggota_bidang_pemerintahan_bpd',
            'ketua_bidang_pembangunan_bpd',
            'anggota_bidang_pembangunan_bpd',
        ];

        return [
            'total' => $items->count(),
            'ketua' => $items->where('code', 'ketua_bpd')->values()->all(),
            'pimpinan' => $items->whereIn('code', ['wakil_ketua_bpd', 'sekretaris_bpd'])->values()->all(),
            'divisions' => [
                [
                    'title' => 'Bidang Penyelenggaraan Pemerintahan & Pembinaan Kemasyarakatan',
                    'head' => $items->where('code', 'ketua_bidang_pemerintahan_bpd')->values()->all(),
                    'members' => $items->where('code', 'anggota_bidang_pemerintahan_bpd')->values()->all(),
                ],
                [
                    'title' => 'Bidang Pembangunan & Pemberdayaan Masyarakat',
                    'head' => $items->where('code', 'ketua_bidang_pembangunan_bpd')->values()->all(),
                    'members' => $items->where('code', 'anggota_bidang_pembangunan_bpd')->values()->all(),
                ],
            ],
            'anggota' => $items->reject(fn (array $item) => in_array($item['code'], ['ketua_bpd', 'wakil_ketua_bpd', 'sekretaris_bpd', ...$divisionCodes], true))->values()->all(),
        ];
    }

    private function residentOptions(): array
    {
        $term = trim($this->residentSearch);
        $villageId = (int) ($this->form['village_id'] ?? 0);
        if (! $this->formOpen || ($this->form['source_type'] ?? null) !== 'RESIDENT' || ! $villageId || mb_strlen($term) < 2
            || ! app(AdministrationScope::class)->allowsVillage($this->user(), $villageId)) {
            return [];
        }

        return Resident::query()
            ->where('village_id', $villageId)
            ->where('life_status', 'ALIVE')
            ->where(fn (Builder $query) => $query
                ->where('full_name', 'like', '%'.$term.'%')
                ->orWhere('nik', 'like', '%'.$term.'%'))
            ->orderBy('full_name')->limit(20)->get(['id', 'full_name', 'nik', 'birth_date'])
            ->map(fn (Resident $resident) => [
                'value' => $resident->id,
                'label' => $resident->full_name,
                'description' => 'NIK '.$resident->nik.($resident->birth_date ? ' · '.$resident->birth_date->format('d/m/Y') : ''),
            ])->all();
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $query) => $query->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => [
                'value' => $village->id, 'label' => $village->name,
                'description' => 'Kode wilayah '.$village->code,
            ])->all();
    }

    private function rankGrades(): array
    {
        return collect(['I/a', 'I/b', 'I/c', 'I/d', 'II/a', 'II/b', 'II/c', 'II/d', 'III/a', 'III/b', 'III/c', 'III/d', 'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'])
            ->mapWithKeys(fn (string $grade) => [$grade => $grade])->all();
    }

    private function emptyForm(): array
    {
        return [
            'village_id' => '', 'position_id' => '', 'hamlet_id' => '', 'community_unit_id' => '', 'neighborhood_unit_id' => '', 'source_type' => 'RESIDENT', 'resident_id' => '',
            'official_name' => '', 'niap' => '', 'nip' => '', 'gender' => '', 'birth_place' => '',
            'birth_date' => '', 'religion' => '', 'rank_grade' => '', 'last_education' => '',
            'appointment_type' => 'DEFINITIVE', 'appointment_decision_number' => '',
            'appointment_decision_date' => '', 'started_at' => '', 'dismissal_decision_number' => '',
            'dismissal_decision_date' => '', 'ended_at' => '', 'external_reason' => '', 'notes' => '',
        ];
    }

    private function resetPage(): void
    {
        $this->page = 1;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function canViewOfficials(): bool
    {
        return $this->user()->hasPermission('pemerintah_desa.view') || $this->user()->hasPermission('aparatur_pemerintah_desa.view');
    }

    private function canManageOfficials(): bool
    {
        return $this->user()->hasPermission('pemerintah_desa.manage') || $this->user()->hasPermission('aparatur_pemerintah_desa.manage');
    }

    private function canManageOfficialAccounts(): bool
    {
        return $this->canManageOfficials() || $this->user()->hasPermission('pengaturan_pengguna.manage');
    }
}
