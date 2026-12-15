<?php

namespace App\Livewire;

use App\Actions\ManageVillageCashLand;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\Hamlet;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class VillageCashLands extends Component
{
    use InteractsWithAdministrationVillage;

    public string $search = '';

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

    #[Locked]
    public ?int $editingVersion = null;

    public array $form = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('tanah_kas_desa.view'), 403);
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

    public function updatedFormOriginType(string $value): void
    {
        if ($value !== 'OTHER') {
            $this->form['origin_detail'] = '';
        }
    }

    public function updatedFormLandUse(string $value): void
    {
        if ($value !== 'OTHER') {
            $this->form['land_use_other'] = '';
        }
    }

    public function updatedFormVillageLandParcelId(mixed $value): void
    {
        if (blank($value)) {
            return;
        }

        $parcel = VillageLandParcel::query()
            ->with(['rights', 'uses', 'legalities'])
            ->whereDoesntHave('cashLand')
            ->find((int) $value);

        if (! $parcel || ! app(AdministrationScope::class)->allowsVillage($this->user(), (int) $parcel->village_id)) {
            return;
        }

        $area = (float) $parcel->total_area_sqm;
        $firstRight = $parcel->rights->first()?->right_type;
        $latestLegality = $parcel->legalities->sortByDesc('id')->first();

        $rice = 0.0;
        $dryField = 0.0;
        $garden = 0.0;
        $pond = 0.0;
        $dryLand = 0.0;
        foreach ($parcel->uses as $use) {
            $uArea = (float) $use->area_sqm;
            match ($use->use_type) {
                'RICE_FIELD' => $rice += $uArea,
                'DRY_FIELD' => $dryField += $uArea,
                'PLANTATION' => $garden += $uArea,
                'LIVESTOCK_FISHERY' => $pond += $uArea,
                default => $dryLand += $uArea,
            };
        }
        if ($parcel->uses->isEmpty()) {
            $dryLand = $area;
        }

        $this->form['village_id'] = (int) $parcel->village_id;
        $this->form['hamlet_id'] = $parcel->hamlet_id ? (int) $parcel->hamlet_id : '';
        $this->form['location_detail'] = $parcel->location_text ?: '';
        $this->form['area_sqm'] = $parcel->total_area_sqm;
        if ($firstRight && array_key_exists($firstRight, VillageLandParcel::RIGHT_TYPES)) {
            $this->form['land_right_type'] = $firstRight;
        }
        if (blank($this->form['document_number'] ?? null)) {
            $this->form['document_number'] = $latestLegality?->document_number ?: ($parcel->parcel_number ?: '');
        }
        $this->form['village_purchase_sqm'] = $area;
        $this->form['government_aid_sqm'] = 0;
        $this->form['province_aid_sqm'] = 0;
        $this->form['regency_aid_sqm'] = 0;
        $this->form['other_acquisition_sqm'] = 0;
        $this->form['rice_field_sqm'] = $rice;
        $this->form['dry_field_sqm'] = $dryField;
        $this->form['garden_sqm'] = $garden;
        $this->form['pond_sqm'] = $pond;
        $this->form['dry_land_sqm'] = $dryLand;
        $this->form['boundary_marked_sqm'] = 0;
        $this->form['boundary_unmarked_sqm'] = $area;
        $this->form['name_board_present_sqm'] = 0;
        $this->form['name_board_absent_sqm'] = $area;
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

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('tanah_kas_desa.manage'), 403);
        $this->form = $this->emptyForm();
        $this->initializeAdministrationVillage();
        $this->editingUid = null;
        $this->editingVersion = null;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('tanah_kas_desa.manage'), 403);
        $land = $this->scopedLands()->where('uid', $uid)->firstOrFail();
        $this->editingUid = $land->uid;
        $this->editingVersion = (int) ($land->landParcel?->version ?? 1);
        $this->form = $land->only([
            'village_id', 'origin_type', 'origin_detail', 'document_type', 'document_number', 'area_sqm', 'land_class', 'land_right_type',
            ...VillageCashLand::AREA_FIELDS, 'hamlet_id', 'location_detail', 'land_use', 'land_use_other', 'mutation_notes', 'notes',
        ]);
        $this->form['acquired_at'] = $land->acquired_at->format('Y-m-d');
        $this->initializeAdministrationVillage((int) $land->village_id);
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageCashLand $manager): void
    {
        abort_unless($this->user()->hasPermission('tanah_kas_desa.manage'), 403);
        $this->enforceAdministrationVillageScope();
        $payload = $this->validatedForm();
        if ($this->editingUid) {
            $payload['expected_parcel_version'] = $this->editingVersion;
        }
        $land = $this->editingUid
            ? $manager->update($this->user(), $this->scopedLands()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $manager->create($this->user(), $payload);
        $wasEditing = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->editingVersion = null;
        $this->detailUid = $land->uid;
        $this->registerVillageId = (int) $land->village_id;
        $this->registerVillageSearch = $land->village?->name ?? $this->registerVillageSearch;
        $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        $this->notice = $wasEditing ? 'Data Tanah Kas Desa berhasil diperbarui.' : 'Data Tanah Kas Desa berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedLands()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function render(AdministrationScope $scope): View
    {
        return view('livewire.village-cash-lands', [
            'table' => $this->tableData($this->landQuery()),
            'detail' => $this->detailUid ? $this->scopedLands()->with(['hamlet', 'creator', 'updater'])->where('uid', $this->detailUid)->firstOrFail() : null,
            'originTypes' => VillageCashLand::ORIGIN_TYPES,
            'documentTypes' => VillageCashLand::DOCUMENT_TYPES,
            'landUses' => VillageCashLand::LAND_USES,
            'hamlets' => $this->hamletOptions($scope),
            'canManage' => $this->user()->hasPermission('tanah_kas_desa.manage'),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'availableParcels' => $this->availableParcelOptions($scope),
            'registerVillageOptions' => $this->registerVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'printVillageId' => $this->registerVillageId,
        ]);
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->form['hamlet_id'] = '';
    }

    private function validatedForm(): array
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        $uniqueDocument = Rule::unique('village_cash_lands', 'document_number')->where(fn ($query) => $query->where('village_id', $villageId)->where('document_type', $this->form['document_type'] ?? ''));
        if ($this->editingUid) {
            $uniqueDocument->ignore($this->scopedLands()->where('uid', $this->editingUid)->value('id'));
        }

        $rules = [
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.village_land_parcel_id' => ['nullable', 'integer', 'exists:village_land_parcels,id'],
            'form.origin_type' => ['required', Rule::in(array_keys(VillageCashLand::ORIGIN_TYPES))],
            'form.origin_detail' => ['nullable', 'required_if:form.origin_type,OTHER', 'string', 'max:255'],
            'form.document_type' => ['required', Rule::in(array_keys(VillageCashLand::DOCUMENT_TYPES))],
            'form.document_number' => ['required', 'string', 'max:120', $uniqueDocument],
            'form.area_sqm' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'form.land_class' => ['nullable', 'string', 'max:40'],
            'form.land_right_type' => ['required', Rule::in(array_keys(VillageLandParcel::RIGHT_TYPES))],
            'form.acquired_at' => ['required', 'date'],
            'form.hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'form.location_detail' => ['nullable', 'required_without:form.hamlet_id', 'string', 'max:255'],
            'form.land_use' => ['required', Rule::in(array_keys(VillageCashLand::LAND_USES))],
            'form.land_use_other' => ['nullable', 'required_if:form.land_use,OTHER', 'string', 'max:255'],
            'form.mutation_notes' => ['nullable', 'string', 'max:5000'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ];
        foreach (VillageCashLand::AREA_FIELDS as $field) {
            $rules['form.'.$field] = ['required', 'numeric', 'min:0', 'max:9999999999999.99'];
        }
        $payload = $this->validate($rules, [
            'form.document_number.unique' => 'Nomor dokumen tersebut sudah tercatat untuk jenis dokumen yang sama.',
            'form.*.required' => ':attribute wajib diisi.',
            'form.*.numeric' => ':attribute harus berupa angka.',
        ])['form'];

        $total = (float) $payload['area_sqm'];
        $groups = [
            'form.village_purchase_sqm' => ['Perolehan tanah', ['village_purchase_sqm', 'government_aid_sqm', 'province_aid_sqm', 'regency_aid_sqm', 'other_acquisition_sqm']],
            'form.rice_field_sqm' => ['Jenis tanah', ['rice_field_sqm', 'dry_field_sqm', 'garden_sqm', 'pond_sqm', 'dry_land_sqm']],
            'form.boundary_marked_sqm' => ['Patok tanda batas', ['boundary_marked_sqm', 'boundary_unmarked_sqm']],
            'form.name_board_present_sqm' => ['Papan nama', ['name_board_present_sqm', 'name_board_absent_sqm']],
        ];
        $areaErrors = [];
        foreach ($groups as $errorField => [$label, $fields]) {
            $sum = collect($fields)->sum(fn (string $field) => (float) $payload[$field]);
            if (abs($sum - $total) > 0.009) {
                $areaErrors[$errorField] = "Total pembagian {$label} harus sama dengan luas tanah keseluruhan.";
            }
        }
        if ($areaErrors !== []) {
            throw ValidationException::withMessages($areaErrors);
        }

        foreach (['village_land_parcel_id', 'origin_detail', 'land_class', 'hamlet_id', 'location_detail', 'land_use_other', 'mutation_notes', 'notes'] as $field) {
            $payload[$field] = blank($payload[$field] ?? null) ? null : $payload[$field];
        }

        return $payload;
    }

    private function landQuery(): Builder
    {
        return $this->scopedLands()->with(['village', 'hamlet'])
            ->when($this->registerVillageId, fn (Builder $query) => $query->where('village_id', $this->registerVillageId))
            ->when($this->search, function (Builder $query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(fn (Builder $nested) => $nested->where('document_number', 'like', $term)->orWhere('location_detail', 'like', $term)->orWhere('origin_detail', 'like', $term)->orWhere('mutation_notes', 'like', $term));
            })->orderBy('location_detail')->orderBy('id');
    }

    private function scopedLands(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), VillageCashLand::query(), 'village_cash_lands.village_id');
    }

    private function hamletOptions(AdministrationScope $scope): array
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        if (! $villageId || ! $scope->allowsVillage($this->user(), $villageId)) {
            return [];
        }

        return Hamlet::query()->where('village_id', $villageId)->orderBy('name')->get(['id', 'name'])->map(fn (Hamlet $hamlet) => ['value' => $hamlet->id, 'label' => $hamlet->name])->all();
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')->where(fn (Builder $query) => $query->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))->orderBy('name')->limit(20)->get(['id', 'name', 'code'])->map(fn (Village $village) => ['value' => $village->id, 'label' => $village->name, 'description' => 'Kode wilayah '.$village->code])->all();
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);
        $rows = $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return ['total' => $total, 'page' => $this->page, 'lastPage' => $lastPage, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total), 'rows' => $rows];
    }

    private function availableParcelOptions(AdministrationScope $scope): array
    {
        $villageId = (int) ($this->form['village_id'] ?? $this->registerVillageId ?? 0);
        if (! $villageId || ! $scope->allowsVillage($this->user(), $villageId)) {
            return [];
        }

        return VillageLandParcel::query()
            ->where('village_id', $villageId)
            ->whereDoesntHave('cashLand')
            ->orderByRaw("CASE WHEN owner_type IN ('VILLAGE_GOVERNMENT', 'STATE') THEN 0 ELSE 1 END")
            ->orderBy('parcel_number')
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'parcel_number', 'owner_type', 'owner_name', 'total_area_sqm'])
            ->map(fn (VillageLandParcel $parcel) => [
                'id' => $parcel->id,
                'label' => ($parcel->parcel_number ?: 'Persil #'.$parcel->id).' · '.$parcel->owner_name.' ('.number_format((float) $parcel->total_area_sqm, 0, ',', '.').' m²)',
            ])
            ->all();
    }

    private function emptyForm(): array
    {
        return ['village_id' => '', 'village_land_parcel_id' => '', 'origin_type' => 'ORIGINAL', 'origin_detail' => '', 'document_type' => 'CERTIFICATE', 'document_number' => '', 'area_sqm' => '', 'land_class' => '', 'land_right_type' => 'HM', ...collect(VillageCashLand::AREA_FIELDS)->mapWithKeys(fn (string $field) => [$field => 0])->all(), 'acquired_at' => '', 'hamlet_id' => '', 'location_detail' => '', 'land_use' => 'OFFICE', 'land_use_other' => '', 'mutation_notes' => '', 'notes' => ''];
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
}
