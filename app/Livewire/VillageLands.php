<?php

namespace App\Livewire;

use App\Actions\ManageVillageLandParcel;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\Institution;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class VillageLands extends Component
{
    use InteractsWithAdministrationVillage;

    public string $search = '';

    public int $page = 1;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    public ?int $registerVillageId = null;

    public string $residentSearch = '';

    public string $selectedResidentLabel = '';

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public array $rightAllocations = [];

    public array $useAllocations = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.view'), 403);
        if ($this->user()->scope_type === 'village') {
            $village = Village::find($this->user()->scope_id);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        }
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedRegisterVillageSearch(): void
    {
        if ($this->registerVillageSearch !== $this->selectedRegisterVillageLabel) {
            $this->registerVillageId = null;
            $this->selectedRegisterVillageLabel = '';
            $this->detailUid = null;
            $this->page = 1;
        }
    }

    public function updatedResidentSearch(): void
    {
        if ($this->residentSearch !== $this->selectedResidentLabel) {
            $this->form['selected_resident_id'] = '';
            $this->selectedResidentLabel = '';
        }
    }

    public function updatedFormOwnerType(): void
    {
        $this->form['selected_resident_id'] = '';
        $this->form['selected_institution_id'] = '';
        $this->form['owner_name'] = '';
        $this->form['external_owner_reason'] = '';
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->resetValidation();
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

    public function selectResident(int $id, AdministrationScope $scope): void
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        abort_unless($scope->allowsVillage($this->user(), $villageId), 403);
        $resident = Resident::query()->whereKey($id)->where('village_id', $villageId)->where('life_status', 'ALIVE')->firstOrFail();
        $this->form['selected_resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
        $this->selectedResidentLabel = $resident->full_name;
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->landQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function addRightAllocation(): void
    {
        $this->rightAllocations[] = ['right_type' => '', 'area_sqm' => ''];
    }

    public function removeRightAllocation(int $index): void
    {
        if (count($this->rightAllocations) > 1) {
            array_splice($this->rightAllocations, $index, 1);
        }
    }

    public function addUseAllocation(): void
    {
        $this->useAllocations[] = ['use_type' => '', 'area_sqm' => ''];
    }

    public function removeUseAllocation(int $index): void
    {
        if (count($this->useAllocations) > 1) {
            array_splice($this->useAllocations, $index, 1);
        }
    }

    public function fillRightRemainder(int $index): void
    {
        $this->rightAllocations[$index]['area_sqm'] = max(0, $this->remaining($this->rightAllocations, $index));
    }

    public function fillUseRemainder(int $index): void
    {
        $this->useAllocations[$index]['area_sqm'] = max(0, $this->remaining($this->useAllocations, $index));
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.manage'), 403);
        $this->form = $this->emptyForm();
        $this->initializeAdministrationVillage();
        $this->rightAllocations = [['right_type' => 'HM', 'area_sqm' => '']];
        $this->useAllocations = [['use_type' => 'HOUSING', 'area_sqm' => '']];
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
        $this->editingUid = null;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.manage'), 403);
        $land = $this->scopedLands()->with(['resident', 'rights', 'uses', 'cashLand'])->where('uid', $uid)->firstOrFail();
        abort_if($land->cashLand, 422, 'Tanah Kas Desa dikelola melalui menu Tanah Kas Desa.');
        $this->editingUid = $uid;
        $this->form = ['village_id' => $land->village_id, 'owner_type' => $land->owner_type, 'selected_resident_id' => $land->resident_id ?: '', 'selected_institution_id' => $land->institution_id ?: '', 'owner_name' => $land->owner_type === 'EXTERNAL' ? $land->owner_name : '', 'external_owner_reason' => $land->external_owner_reason ?: '', 'total_area_sqm' => $land->total_area_sqm, 'mutation_notes' => $land->mutation_notes ?: '', 'notes' => $land->notes ?: ''];
        $this->rightAllocations = $land->rights->map->only(['right_type', 'area_sqm'])->all();
        $this->useAllocations = $land->uses->map->only(['use_type', 'area_sqm'])->all();
        $this->initializeAdministrationVillage((int) $land->village_id);
        $this->residentSearch = $land->resident?->full_name ?? '';
        $this->selectedResidentLabel = $this->residentSearch;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageLandParcel $manager): void
    {
        abort_unless($this->user()->hasPermission('tanah_di_desa.manage'), 403);
        $this->enforceAdministrationVillageScope();
        [$payload, $rights, $uses] = $this->validatedData();
        $land = $this->editingUid ? $manager->update($this->user(), $this->scopedLands()->where('uid', $this->editingUid)->firstOrFail(), $payload, $rights, $uses) : $manager->create($this->user(), $payload, $rights, $uses);
        $edited = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->detailUid = $land->uid;
        $this->registerVillageId = (int) $land->village_id;
        $this->notice = $edited ? 'Data bidang tanah berhasil diperbarui.' : 'Data bidang tanah berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedLands()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function render(AdministrationScope $scope): View
    {
        return view('livewire.village-lands', [
            'table' => $this->tableData($this->landQuery()),
            'detail' => $this->detailUid ? $this->scopedLands()->with(['rights', 'uses', 'cashLand', 'creator', 'updater'])->where('uid', $this->detailUid)->firstOrFail() : null,
            'ownerTypes' => VillageLandParcel::OWNER_TYPES, 'rightTypes' => VillageLandParcel::RIGHT_TYPES, 'useTypes' => VillageLandParcel::USE_TYPES,
            'institutions' => Institution::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'residentOptions' => $this->residentOptions(), 'canManage' => $this->user()->hasPermission('tanah_di_desa.manage'),
            'villageOptions' => $this->administrationVillageOptions($scope), 'registerVillageOptions' => $this->registerVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(), 'printVillageId' => $this->registerVillageId,
            'rightRemaining' => $this->remaining($this->rightAllocations), 'useRemaining' => $this->remaining($this->useAllocations),
        ]);
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->form['selected_resident_id'] = '';
        $this->residentSearch = '';
        $this->selectedResidentLabel = '';
    }

    private function validatedData(): array
    {
        $rules = [
            'form.village_id' => ['required', 'integer', 'exists:villages,id'], 'form.owner_type' => ['required', Rule::in(array_keys(VillageLandParcel::OWNER_TYPES))],
            'form.selected_resident_id' => ['nullable', 'required_if:form.owner_type,INDIVIDUAL', 'integer'], 'form.selected_institution_id' => ['nullable', 'required_if:form.owner_type,LEGAL_ENTITY', 'integer'],
            'form.owner_name' => ['nullable', 'required_if:form.owner_type,EXTERNAL', 'string', 'max:255'], 'form.external_owner_reason' => ['nullable', 'required_if:form.owner_type,EXTERNAL', 'string', 'max:255'],
            'form.total_area_sqm' => ['required', 'numeric', 'gt:0'], 'form.mutation_notes' => ['nullable', 'string', 'max:5000'], 'form.notes' => ['nullable', 'string', 'max:5000'],
            'rightAllocations' => ['required', 'array', 'min:1'], 'rightAllocations.*.right_type' => ['required', Rule::in(array_keys(VillageLandParcel::RIGHT_TYPES)), 'distinct'], 'rightAllocations.*.area_sqm' => ['required', 'numeric', 'gt:0'],
            'useAllocations' => ['required', 'array', 'min:1'], 'useAllocations.*.use_type' => ['required', Rule::in(array_keys(VillageLandParcel::USE_TYPES)), 'distinct'], 'useAllocations.*.area_sqm' => ['required', 'numeric', 'gt:0'],
        ];
        $validated = $this->validate($rules, ['*.required' => 'Kolom ini wajib diisi.', '*.distinct' => 'Jenis yang sama tidak boleh dipilih dua kali.']);
        $total = (float) $validated['form']['total_area_sqm'];
        $errors = [];
        if (abs(collect($validated['rightAllocations'])->sum(fn ($row) => (float) $row['area_sqm']) - $total) > .009) {
            $errors['rightAllocations'] = 'Total status hak harus sama dengan luas tanah.';
        }
        if (abs(collect($validated['useAllocations'])->sum(fn ($row) => (float) $row['area_sqm']) - $total) > .009) {
            $errors['useAllocations'] = 'Total penggunaan tanah harus sama dengan luas tanah.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        foreach (['selected_resident_id', 'selected_institution_id', 'owner_name', 'external_owner_reason', 'mutation_notes', 'notes'] as $field) {
            $validated['form'][$field] = blank($validated['form'][$field] ?? null) ? null : $validated['form'][$field];
        }

        return [$validated['form'], $validated['rightAllocations'], $validated['useAllocations']];
    }

    private function remaining(array $rows, ?int $except = null): float
    {
        return round((float) ($this->form['total_area_sqm'] ?? 0) - collect($rows)->except($except === null ? [] : [$except])->sum(fn ($row) => (float) ($row['area_sqm'] ?? 0)), 2);
    }

    private function residentOptions(): array
    {
        $term = trim($this->residentSearch);
        $villageId = (int) ($this->form['village_id'] ?? 0);
        if (! $this->formOpen || ! $villageId || mb_strlen($term) < 2) {
            return [];
        }

        return Resident::query()->where('village_id', $villageId)->where('life_status', 'ALIVE')->where(fn (Builder $q) => $q->where('full_name', 'like', "%{$term}%")->orWhere('nik', 'like', "%{$term}%"))->orderBy('full_name')->limit(20)->get()->map(fn ($r) => ['value' => $r->id, 'label' => $r->full_name, 'description' => 'NIK '.$r->nik])->all();
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')->where('name', 'like', "%{$term}%")->orderBy('name')->limit(20)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => 'Kode wilayah '.$v->code])->all();
    }

    private function landQuery(): Builder
    {
        return $this->scopedLands()->with(['rights', 'uses', 'cashLand', 'village'])->when($this->registerVillageId, fn ($q) => $q->where('village_id', $this->registerVillageId))->when($this->search, fn ($q) => $q->where(fn ($n) => $n->where('owner_name', 'like', '%'.trim($this->search).'%')->orWhere('mutation_notes', 'like', '%'.trim($this->search).'%')))->orderBy('owner_name')->orderBy('id');
    }

    private function scopedLands(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), VillageLandParcel::query(), 'village_land_parcels.village_id');
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $last);
        $rows = $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return ['total' => $total, 'page' => $this->page, 'lastPage' => $last, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total), 'rows' => $rows];
    }

    private function emptyForm(): array
    {
        return ['village_id' => '', 'owner_type' => 'INDIVIDUAL', 'selected_resident_id' => '', 'selected_institution_id' => '', 'owner_name' => '', 'external_owner_reason' => '', 'total_area_sqm' => '', 'mutation_notes' => '', 'notes' => ''];
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
