<?php

namespace App\Livewire;

use App\Actions\RecordUserActivity;
use App\Actions\RevokeUserSessions;
use App\Models\CommunityUnit;
use App\Models\District;
use App\Models\Institution;
use App\Models\InstitutionDivision;
use App\Models\LoginAudit;
use App\Models\NeighborhoodUnit;
use App\Models\Permission;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class UserManagement extends Component
{
    public string $section = 'user_accounts';

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public int $page = 1;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public array $userForm = [];

    public string $residentSearch = '';

    public string $institutionSearch = '';

    public string $selectedInstitutionLabel = '';

    public string $scopeRegencyId = '';

    public string $scopeDistrictId = '';

    public string $scopeVillageId = '';

    public ?string $roleAccessUid = null;

    public array $selectedPermissions = [];

    public ?string $notice = null;

    public ?string $error = null;

    public ?string $generatedPassword = null;

    public int $flash = 0;

    public function mount(string $section = 'user_accounts'): void
    {
        $this->authorizeSuperAdmin();
        abort_unless(in_array($section, $this->sections(), true), 404);
        $this->section = $section;
        $this->userForm = $this->defaultForm();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedRoleFilter(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function clearAccountFilters(): void
    {
        $this->search = '';
        $this->roleFilter = '';
        $this->statusFilter = '';
        $this->page = 1;
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData()['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function updatedUserFormRoleCode(): void
    {
        $this->userForm['scope_id'] = '';
        $this->scopeRegencyId = '';
        $this->scopeDistrictId = '';
        $this->scopeVillageId = '';
        if (($this->userForm['role_code'] ?? '') === 'masyarakat') {
            $this->userForm['institution_id'] = '';
            $this->institutionSearch = '';
            $this->selectedInstitutionLabel = '';
        }

        $this->syncScopeHierarchyFromResident();
    }

    public function updatedScopeRegencyId(): void
    {
        $this->scopeDistrictId = '';
        $this->scopeVillageId = '';
        $this->userForm['scope_id'] = '';
    }

    public function updatedScopeDistrictId(): void
    {
        $this->scopeVillageId = '';
        $this->userForm['scope_id'] = '';
    }

    public function updatedScopeVillageId(): void
    {
        $this->userForm['scope_id'] = '';
    }

    public function selectResident(int $id): void
    {
        $resident = Resident::query()->with('village.district')->where('verification_status', 'VERIFIED')->findOrFail($id);
        $this->userForm['resident_id'] = $resident->id;
        $this->userForm['name'] = $resident->full_name;
        $this->residentSearch = $resident->full_name.' · '.$resident->nik;

        $this->syncScopeHierarchyFromResident($resident);
    }

    public function clearResident(): void
    {
        $this->userForm['resident_id'] = '';
        $this->residentSearch = '';
    }

    public function selectInstitution(int $id): void
    {
        $this->authorizeSuperAdmin();
        $institution = Institution::query()->where('is_active', true)->findOrFail($id);
        if ((int) ($this->userForm['institution_id'] ?? 0) !== $institution->id) {
            $this->userForm['institution_division_id'] = '';
        }
        $this->userForm['institution_id'] = $institution->id;
        $this->institutionSearch = $institution->name;
        $this->selectedInstitutionLabel = $institution->name;
    }

    public function updatedInstitutionSearch(): void
    {
        if ($this->institutionSearch !== $this->selectedInstitutionLabel) {
            $this->userForm['institution_id'] = '';
            $this->userForm['institution_division_id'] = '';
            $this->selectedInstitutionLabel = '';
        }
    }

    public function openCreate(): void
    {
        $this->authorizeSuperAdmin();
        $this->editingUid = null;
        $this->userForm = $this->defaultForm();
        $this->residentSearch = '';
        $this->institutionSearch = '';
        $this->selectedInstitutionLabel = '';
        $this->scopeRegencyId = '';
        $this->scopeDistrictId = '';
        $this->formOpen = true;
        $this->clearFeedback();
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeSuperAdmin();
        $user = User::query()->with(['roles', 'resident', 'institution', 'division'])->where('uid', $uid)->firstOrFail();
        $this->editingUid = $uid;
        $this->userForm = [
            'resident_id' => $user->resident_id ?: '',
            'institution_id' => $user->institution_id ?: '',
            'institution_division_id' => $user->institution_division_id ?: '',
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?: '',
            'username' => $user->username ?: '',
            'role_code' => $user->roles->first()?->code ?: '',
            'scope_id' => $user->scope_id ?: '',
            'password' => '',
            'is_active' => $user->is_active,
        ];
        $this->residentSearch = $user->resident ? $user->resident->full_name.' · '.$user->resident->nik : '';
        $this->institutionSearch = $user->institution?->name ?? '';
        $this->selectedInstitutionLabel = $this->institutionSearch;
        $this->setScopeHierarchy($user->scope_type, $user->scope_id);
        $this->formOpen = true;
        $this->clearFeedback();
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->userForm = $this->defaultForm();
        $this->residentSearch = '';
        $this->institutionSearch = '';
        $this->selectedInstitutionLabel = '';
        $this->scopeRegencyId = '';
        $this->scopeDistrictId = '';
        $this->resetValidation();
    }

    public function save(RecordUserActivity $activity, RevokeUserSessions $sessions): void
    {
        $this->authorizeSuperAdmin();
        $editing = $this->editingUid ? User::query()->with('roles')->where('uid', $this->editingUid)->firstOrFail() : null;
        $validated = $this->validate($this->userRules($editing?->id))['userForm'];
        $role = Role::query()->where('code', $validated['role_code'])->firstOrFail();
        $scopeType = $this->scopeTypeForRole($role->code);
        $this->validateScope($scopeType, $validated['scope_id'] ?? null);
        if (in_array($role->code, ['operator_dinas', 'petugas_dinas'], true) && empty($validated['institution_id'])) {
            throw ValidationException::withMessages(['userForm.institution_id' => 'Instansi dinas wajib dipilih.']);
        }

        if ($role->code === 'masyarakat' && empty($validated['resident_id'])) {
            $this->addError('userForm.resident_id', 'Akun masyarakat wajib terhubung ke data penduduk.');

            return;
        }

        if ($editing?->is(auth()->user()) && ($role->code !== 'super_admin' || ! $validated['is_active'])) {
            $this->addError('userForm.role_code', 'Super Admin tidak dapat mencabut akses akun yang sedang digunakan.');

            return;
        }

        $before = $editing ? $this->userSnapshot($editing) : null;
        $user = DB::transaction(function () use ($editing, $validated, $role, $scopeType): User {
            $payload = [
                'resident_id' => $validated['resident_id'] ?: null,
                'institution_id' => $role->code !== 'masyarakat' && ! empty($validated['institution_id']) ? (int) $validated['institution_id'] : null,
                'institution_division_id' => $role->code !== 'masyarakat' && ! empty($validated['institution_id']) && ! empty($validated['institution_division_id']) ? (int) $validated['institution_division_id'] : null,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?: null,
                'username' => $validated['username'],
                'scope_type' => $scopeType,
                'scope_id' => $scopeType ? (int) $validated['scope_id'] : null,
                'is_active' => (bool) $validated['is_active'],
            ];
            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
                $payload['must_change_password'] = true;
                $payload['password_changed_at'] = null;
            }
            $user = $editing ?: new User;
            $user->fill($payload)->save();
            $user->roles()->sync([$role->id]);

            return $user->fresh(['roles', 'resident', 'institution']);
        });

        $activity->handle($this->currentUser(), $editing ? 'USER_UPDATED' : 'USER_CREATED', $editing ? 'Data akun pengguna diperbarui.' : 'Akun pengguna dibuat.', $user, $before, $this->userSnapshot($user));
        $after = $this->userSnapshot($user);

        if ($editing && (! $user->is_active || ! empty($validated['password']) || $before['roles'] !== $after['roles']
            || $before['institution_id'] !== $after['institution_id'] || $before['scope_type'] !== $after['scope_type'] || $before['scope_id'] !== $after['scope_id'])) {
            $sessions->handle($user);
        }
        $this->closeForm();
        $this->notice = $editing ? 'Akun berhasil diperbarui.' : 'Akun berhasil dibuat.';
        $this->flash++;
    }

    public function toggleStatus(string $uid, RecordUserActivity $activity, RevokeUserSessions $sessions): void
    {
        $this->authorizeSuperAdmin();
        $user = User::query()->where('uid', $uid)->firstOrFail();
        abort_if($user->is($this->currentUser()), 422, 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        $before = $this->userSnapshot($user);
        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $sessions->handle($user);
        }
        $activity->handle($this->currentUser(), $user->is_active ? 'USER_ACTIVATED' : 'USER_DEACTIVATED', $user->is_active ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.', $user, $before, $this->userSnapshot($user->fresh('roles')));
        $this->notice = $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.';
        $this->flash++;
    }

    public function resetPassword(string $uid, RecordUserActivity $activity, RevokeUserSessions $sessions): void
    {
        $this->authorizeSuperAdmin();
        $user = User::query()->where('uid', $uid)->firstOrFail();
        $password = Str::password(14, symbols: false);
        $user->update([
            'password' => $password,
            'must_change_password' => true,
            'password_changed_at' => null,
        ]);
        $sessions->handle($user);
        $activity->handle($this->currentUser(), 'PASSWORD_RESET', 'Password pengguna direset oleh Super Admin.', $user);
        $this->generatedPassword = $password;
        $this->notice = 'Password baru dibuat. Salin sekarang karena hanya ditampilkan sekali.';
        $this->flash++;
    }

    public function openRoleAccess(string $uid): void
    {
        $this->authorizeSuperAdmin();
        $role = Role::query()->with('permissions')->where('uid', $uid)->firstOrFail();
        abort_if($role->code === 'super_admin', 422, 'Permission Super Admin selalu penuh.');
        $this->roleAccessUid = $uid;
        $this->selectedPermissions = $role->permissions->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    public function closeRoleAccess(): void
    {
        $this->roleAccessUid = null;
        $this->selectedPermissions = [];
    }

    public function saveRoleAccess(RecordUserActivity $activity): void
    {
        $this->authorizeSuperAdmin();
        $role = Role::query()->with('permissions')->where('uid', $this->roleAccessUid)->firstOrFail();
        abort_if($role->code === 'super_admin', 422);
        $validated = $this->validate(['selectedPermissions' => ['array'], 'selectedPermissions.*' => ['integer', Rule::exists('permissions', 'id')]]);
        $before = $role->permissions->pluck('code')->sort()->values()->all();
        $selectedCodes = Permission::query()
            ->whereIn('id', $validated['selectedPermissions'])
            ->pluck('code');
        if (in_array($role->code, ['ketua_rt', 'ketua_rw'], true) && $selectedCodes->contains(fn (string $code) => str_starts_with($code, 'administrasi_penduduk.'))) {
            throw ValidationException::withMessages([
                'selectedPermissions' => 'Buku Administrasi Penduduk memuat register satu desa penuh dan tidak dapat diberikan kepada role RT/RW.',
            ]);
        }
        $permissionIds = Permission::query()
            ->whereIn('code', PermissionCatalog::withDependencies($selectedCodes))
            ->pluck('id');
        $role->permissions()->sync($permissionIds);
        $after = $role->fresh('permissions')->permissions->pluck('code')->sort()->values()->all();
        $activity->handle($this->currentUser(), 'ROLE_PERMISSIONS_UPDATED', 'Hak akses role '.$role->name.' diperbarui.', null, ['permissions' => $before], ['permissions' => $after]);
        $this->closeRoleAccess();
        $this->notice = 'Hak akses role berhasil diperbarui.';
        $this->flash++;
    }

    public function render(): View
    {
        $this->authorizeSuperAdmin();

        $table = $this->tableData();

        return view('livewire.user-management', [
            'table' => $table,
            'accountStats' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
                'linked' => User::query()->whereNotNull('resident_id')->count(),
            ],
            'scopeLabels' => $this->scopeLabels($table['rows']),
            'roles' => Role::query()->withCount(['users', 'permissions'])->orderBy('name')->get(),
            'permissionsByModule' => Permission::query()->orderBy('module')->orderBy('action')->get()->groupBy('module'),
            'roleAccess' => $this->roleAccessUid ? Role::query()->where('uid', $this->roleAccessUid)->firstOrFail() : null,
            'roleOptions' => Role::query()->orderBy('name')->pluck('name', 'code')->all(),
            'residentOptions' => $this->residentOptions(),
            'institutionOptions' => mb_strlen(trim($this->institutionSearch)) >= 2 ? Institution::query()->where('is_active', true)->where('name', 'like', '%'.trim($this->institutionSearch).'%')->orderBy('name')->limit(20)->get()->map(fn (Institution $institution) => ['value' => $institution->id, 'label' => $institution->name, 'description' => $institution->type])->all() : [],
            'divisionOptions' => ! empty($this->userForm['institution_id']) ? InstitutionDivision::query()->where('institution_id', (int) $this->userForm['institution_id'])->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all() : [],
            'regencyOptions' => Regency::query()->orderBy('name')->pluck('name', 'id')->all(),
            'districtOptions' => $this->scopeRegencyId ? District::query()->where('regency_id', $this->scopeRegencyId)->orderBy('name')->pluck('name', 'id')->all() : [],
            'villageOptions' => $this->scopeDistrictId ? Village::query()->where('district_id', $this->scopeDistrictId)->orderBy('name')->pluck('name', 'id')->all() : [],
            'communityUnitOptions' => $this->scopeVillageId ? CommunityUnit::query()->whereHas('hamlet', fn (Builder $query) => $query->where('village_id', $this->scopeVillageId))->with('hamlet')->orderBy('number')->get()->mapWithKeys(fn (CommunityUnit $unit) => [$unit->id => 'RW '.$unit->number.' · '.$unit->hamlet?->name])->all() : [],
            'neighborhoodUnitOptions' => $this->scopeVillageId ? NeighborhoodUnit::query()->whereHas('hamlet', fn (Builder $query) => $query->where('village_id', $this->scopeVillageId))->with(['hamlet', 'communityUnit'])->orderBy('rt')->get()->mapWithKeys(fn (NeighborhoodUnit $unit) => [$unit->id => 'RT '.$unit->rt.' / RW '.($unit->communityUnit?->number ?? $unit->rw).' · '.$unit->hamlet?->name])->all() : [],
            'scopeType' => $this->scopeTypeForRole($this->userForm['role_code'] ?? ''),
            'permissionModules' => PermissionCatalog::modules(),
        ]);
    }

    private function tableData(): array
    {
        $query = match ($this->section) {
            'user_login_audits' => LoginAudit::query()->with('user')->when($this->search, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('identifier', 'like', '%'.$this->search.'%')->orWhere('portal', 'like', '%'.$this->search.'%')))->latest('occurred_at'),
            'user_activities' => UserActivityLog::query()->with(['actor', 'subjectUser'])->when($this->search, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('description', 'like', '%'.$this->search.'%')->orWhere('action', 'like', '%'.$this->search.'%')))->latest('occurred_at'),
            'user_permissions' => Permission::query()->when($this->search, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%')->orWhere('module', 'like', '%'.$this->search.'%')->orWhere('action', 'like', '%'.$this->search.'%')))->orderBy('module')->orderBy('action'),
            default => User::query()->with(['roles', 'resident', 'institution', 'division'])
                ->when($this->search, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%')->orWhere('username', 'like', '%'.$this->search.'%')->orWhereHas('resident', fn (Builder $q) => $q->where('nik', 'like', '%'.$this->search.'%'))))
                ->when($this->roleFilter, fn (Builder $q) => $q->whereHas('roles', fn (Builder $q) => $q->where('code', $this->roleFilter)))
                ->when($this->statusFilter !== '', fn (Builder $q) => $q->where('is_active', $this->statusFilter === 'active'))
                ->orderBy('name'),
        };
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return ['rows' => $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get(), 'total' => $total, 'page' => $this->page, 'lastPage' => $lastPage, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total)];
    }

    private function userRules(?int $ignoreId): array
    {
        return [
            'userForm.resident_id' => ['nullable', 'integer', Rule::exists('residents', 'id'), Rule::unique('users', 'resident_id')->ignore($ignoreId)],
            'userForm.institution_id' => ['nullable', 'integer', Rule::exists('institutions', 'id')->where('is_active', true)],
            'userForm.institution_division_id' => ['nullable', 'integer', Rule::exists('institution_divisions', 'id')->where('is_active', true)],
            'userForm.name' => ['required', 'string', 'max:255'],
            'userForm.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'userForm.phone' => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')->ignore($ignoreId)],
            'userForm.username' => ['required', 'alpha_dash', 'min:3', 'max:64', Rule::unique('users', 'username')->ignore($ignoreId)],
            'userForm.role_code' => ['required', Rule::exists('roles', 'code')],
            'userForm.scope_id' => ['nullable', 'integer'],
            'userForm.password' => [$ignoreId ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'userForm.is_active' => ['boolean'],
        ];
    }

    private function validateScope(?string $type, mixed $id): void
    {
        if (! $type) {
            return;
        }
        [$model] = $this->scopeDefinition($type);
        if (! $id || ! $model::query()->whereKey($id)->exists()) {
            $this->addError('userForm.scope_id', 'Wilayah kewenangan wajib dipilih.');
            throw ValidationException::withMessages($this->getErrorBag()->toArray());
        }
    }

    private function residentOptions(): array
    {
        if (mb_strlen(trim($this->residentSearch)) < 2) {
            return [];
        }
        $selected = $this->userForm['resident_id'] ?: null;

        return Resident::query()->where('verification_status', 'VERIFIED')->where(fn (Builder $q) => $q->whereDoesntHave('user')->when($selected, fn (Builder $q) => $q->orWhere('residents.id', $selected)))->where(fn (Builder $q) => $q->where('full_name', 'like', '%'.$this->residentSearch.'%')->orWhere('nik', 'like', '%'.$this->residentSearch.'%'))->limit(20)->get()->mapWithKeys(fn (Resident $r) => [$r->id => $r->full_name.' · '.$r->nik])->all();
    }

    private function scopeDefinition(?string $type): array
    {
        return match ($type) {
            'neighborhood_unit' => [NeighborhoodUnit::class, 'RT'], 'community_unit' => [CommunityUnit::class, 'RW'], 'village' => [Village::class, 'Desa'], 'district' => [District::class, 'Kecamatan'], 'regency' => [Regency::class, 'Kabupaten'], default => [null, null]
        };
    }

    private function scopeTypeForRole(string $role): ?string
    {
        return match ($role) {
            'admin_kabupaten', 'operator_dinas', 'petugas_dinas', 'inspektorat' => 'regency',
            'admin_kecamatan' => 'district',
            'ketua_rw' => 'community_unit',
            'ketua_rt' => 'neighborhood_unit',
            'kepala_dusun' => 'hamlet',
            'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'kaur_perencanaan', 'kasi_pemerintahan', 'kasi_kesejahteraan', 'kasi_pelayanan', 'operator_desa', 'petugas_loket', 'operator_pelayanan', 'petugas_pengaduan_demo' => 'village',
            default => null
        };
    }

    private function setScopeHierarchy(?string $type, ?int $id): void
    {
        $this->scopeRegencyId = '';
        $this->scopeDistrictId = '';
        $this->scopeVillageId = '';

        if (! $type || ! $id) {
            return;
        }

        if ($type === 'regency') {
            $this->scopeRegencyId = (string) $id;

            return;
        }

        if ($type === 'district') {
            $district = District::query()->find($id);
            $this->scopeRegencyId = (string) ($district?->regency_id ?? '');

            return;
        }

        if (in_array($type, ['community_unit', 'neighborhood_unit'], true)) {
            $unit = $type === 'community_unit' ? CommunityUnit::query()->with('hamlet.village.district')->find($id) : NeighborhoodUnit::query()->with('hamlet.village.district')->find($id);
            $village = $unit?->hamlet?->village;
            $this->scopeVillageId = (string) ($village?->id ?? '');
            $this->scopeDistrictId = (string) ($village?->district_id ?? '');
            $this->scopeRegencyId = (string) ($village?->district?->regency_id ?? '');

            return;
        }

        $village = Village::query()->with('district')->find($id);
        $this->scopeVillageId = (string) ($village?->id ?? '');
        $this->scopeDistrictId = (string) ($village?->district_id ?? '');
        $this->scopeRegencyId = (string) ($village?->district?->regency_id ?? '');
    }

    private function syncScopeHierarchyFromResident(?Resident $resident = null): void
    {
        $resident ??= ! empty($this->userForm['resident_id'])
            ? Resident::query()->with('village.district')->find($this->userForm['resident_id'])
            : null;

        if (! $resident?->village) {
            return;
        }

        $type = $this->scopeTypeForRole($this->userForm['role_code'] ?? '');
        $this->scopeRegencyId = (string) ($resident->village->district?->regency_id ?? '');
        $this->scopeDistrictId = (string) ($resident->village->district_id ?? '');
        $this->scopeVillageId = (string) $resident->village_id;

        $this->userForm['scope_id'] = match ($type) {
            'regency' => $this->scopeRegencyId,
            'district' => $this->scopeDistrictId,
            'village' => (string) $resident->village_id,
            'community_unit', 'neighborhood_unit' => '',
            default => '',
        };
    }

    private function scopeLabels(iterable $users): array
    {
        $labels = [];

        foreach (['regency', 'district', 'village', 'community_unit', 'neighborhood_unit'] as $type) {
            [$model] = $this->scopeDefinition($type);
            $ids = collect($users)->where('scope_type', $type)->pluck('scope_id')->filter()->unique();

            if ($ids->isEmpty()) {
                continue;
            }

            if ($type === 'community_unit') {
                foreach (CommunityUnit::query()->with('hamlet')->whereKey($ids->all())->get() as $unit) {
                    $labels[$type.':'.$unit->id] = 'RW '.$unit->number.' · '.$unit->hamlet?->name;
                }

                continue;
            }

            if ($type === 'neighborhood_unit') {
                foreach (NeighborhoodUnit::query()->with(['hamlet', 'communityUnit'])->whereKey($ids->all())->get() as $unit) {
                    $labels[$type.':'.$unit->id] = 'RT '.$unit->rt.' / RW '.($unit->communityUnit?->number ?? $unit->rw).' · '.$unit->hamlet?->name;
                }

                continue;
            }

            foreach ($model::query()->whereKey($ids->all())->pluck('name', 'id') as $id => $name) {
                $labels[$type.':'.$id] = $name;
            }
        }

        return $labels;
    }

    private function userSnapshot(User $user): array
    {
        return ['resident_id' => $user->resident_id, 'institution_id' => $user->institution_id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'username' => $user->username, 'roles' => $user->roles->pluck('code')->all(), 'scope_type' => $user->scope_type, 'scope_id' => $user->scope_id, 'is_active' => $user->is_active];
    }

    private function defaultForm(): array
    {
        return ['resident_id' => '', 'institution_id' => '', 'institution_division_id' => '', 'name' => '', 'email' => '', 'phone' => '', 'username' => '', 'role_code' => '', 'scope_id' => '', 'password' => '', 'is_active' => true];
    }

    private function sections(): array
    {
        return ['user_accounts', 'user_roles', 'user_permissions', 'user_login_audits', 'user_activities'];
    }

    private function clearFeedback(): void
    {
        $this->notice = $this->error = $this->generatedPassword = null;
    }

    private function authorizeSuperAdmin(): void
    {
        abort_unless($this->currentUser()->activeRoleCode() === 'super_admin', 403);
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active, 403);

        return $user;
    }
}
