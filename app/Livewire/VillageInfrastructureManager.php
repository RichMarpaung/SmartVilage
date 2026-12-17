<?php

namespace App\Livewire;

use App\Models\Hamlet;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageInfrastructure;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use App\Support\VillageInfrastructureCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class VillageInfrastructureManager extends Component
{
    use WithPagination;

    public string $section = 'prodeskel_infra_transport';

    #[Url(as: 'q')]
    public string $search = '';

    public string $subCategoryFilter = '';

    public string $conditionFilter = '';

    public string $villageFilter = '';

    public string $selectedSubCategory = '';

    public string $selectedFacilityType = '';

    public string $notice = '';

    public string $errorNotice = '';

    public int $flash = 0;

    public function mount(string $section = 'prodeskel_infra_transport'): void
    {
        $this->section = $section;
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

    public function updatedSubCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedConditionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedVillageFilter(): void
    {
        $this->resetPage();
    }

    public function openGroup(string $subCategory, string $facilityType = ''): void
    {
        $this->selectedSubCategory = $subCategory;
        $this->selectedFacilityType = $facilityType;
        $this->resetPage();
    }

    public function closeGroup(): void
    {
        $this->selectedSubCategory = '';
        $this->selectedFacilityType = '';
        $this->resetPage();
    }

    public function saveForm(array $payload, ?int $editingId = null): void
    {
        $this->authorizeManage();
        $meta = VillageInfrastructureCatalog::forSection($this->section);
        $user = $this->actor();

        $validated = Validator::make($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'sub_category' => ['required', 'string', Rule::in(array_keys($meta['sub_categories']))],
            'name' => ['required', 'string', 'max:160'],
            'facility_type' => ['nullable', 'string', 'max:80'],
            'religion_type' => ['nullable', 'string', 'max:40'],
            'good_qty' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'damaged_qty' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'unit' => ['required', 'string', Rule::in(array_keys(VillageInfrastructureCatalog::UNITS))],
            'availability_status' => ['required', 'string', Rule::in(array_keys(VillageInfrastructureCatalog::AVAILABILITY))],
            'condition_status' => ['required', 'string', Rule::in(array_keys(VillageInfrastructureCatalog::CONDITIONS))],
            'ownership' => ['nullable', 'string', 'max:60'],
            'manager_name' => ['nullable', 'string', 'max:140'],
            'leader_name' => ['nullable', 'string', 'max:140'],
            'leader_role' => ['nullable', 'string', 'max:80'],
            'leader_phone' => ['nullable', 'string', 'max:40'],
            'capacity' => ['nullable', 'string', 'max:80'],
            'hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'village_land_parcel_id' => ['nullable', 'integer', 'exists:village_land_parcels,id'],
            'location_text' => ['nullable', 'string', 'max:180'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'village_id' => 'Desa',
            'sub_category' => 'Sub Kategori',
            'name' => 'Nama Sarana / Prasarana',
            'good_qty' => 'Jumlah / Panjang Baik',
            'damaged_qty' => 'Jumlah / Panjang Rusak',
            'unit' => 'Satuan',
            'availability_status' => 'Status Ketersediaan',
            'condition_status' => 'Kondisi Umum',
        ])->validate();

        $villageId = (int) $validated['village_id'];
        abort_unless($this->scope()->allowsVillage($user, $villageId), 403);

        $hamletId = ($validated['hamlet_id'] ?? '') !== '' ? (int) $validated['hamlet_id'] : null;
        if ($hamletId !== null) {
            abort_unless(Hamlet::where('id', $hamletId)->where('village_id', $villageId)->exists(), 422);
        }

        $landParcelId = ($validated['village_land_parcel_id'] ?? '') !== '' ? (int) $validated['village_land_parcel_id'] : null;
        if ($landParcelId !== null) {
            abort_unless(VillageLandParcel::where('id', $landParcelId)->where('village_id', $villageId)->exists(), 422);
        }

        $data = [
            'village_id' => $villageId,
            'category_group' => $meta['group_key'],
            'sub_category' => $validated['sub_category'],
            'name' => trim($validated['name']),
            'facility_type' => trim((string) ($validated['facility_type'] ?? '')) ?: null,
            'religion_type' => trim((string) ($validated['religion_type'] ?? '')) ?: null,
            'good_qty' => (float) $validated['good_qty'],
            'damaged_qty' => (float) $validated['damaged_qty'],
            'unit' => $validated['unit'],
            'availability_status' => $validated['availability_status'],
            'condition_status' => $validated['condition_status'],
            'ownership' => ($validated['ownership'] ?? '') ?: null,
            'manager_name' => trim((string) ($validated['manager_name'] ?? '')) ?: null,
            'leader_name' => trim((string) ($validated['leader_name'] ?? '')) ?: null,
            'leader_role' => trim((string) ($validated['leader_role'] ?? '')) ?: null,
            'leader_phone' => trim((string) ($validated['leader_phone'] ?? '')) ?: null,
            'capacity' => trim((string) ($validated['capacity'] ?? '')) ?: null,
            'hamlet_id' => $hamletId,
            'village_land_parcel_id' => $landParcelId,
            'location_text' => trim((string) ($validated['location_text'] ?? '')) ?: null,
            'latitude' => ($validated['latitude'] ?? '') !== '' && $validated['latitude'] !== null ? round((float) $validated['latitude'], 7) : null,
            'longitude' => ($validated['longitude'] ?? '') !== '' && $validated['longitude'] !== null ? round((float) $validated['longitude'], 7) : null,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'updated_by' => $user->id,
        ];

        if ($editingId) {
            $record = $this->findScopedRecord($editingId);
            $record->update($data);
            $this->notice = 'Data sarana & prasarana berhasil diperbarui.';
        } else {
            $data['created_by'] = $user->id;
            VillageInfrastructure::create($data);
            $this->notice = 'Data sarana & prasarana berhasil ditambahkan.';
        }

        $this->errorNotice = '';
        $this->flash++;
        $this->dispatch('infrastructure-saved');
    }

    public function deleteRecord(int $id): void
    {
        $this->authorizeManage();
        $record = $this->findScopedRecord($id);
        $record->delete();

        $this->notice = 'Data sarana & prasarana berhasil dihapus.';
        $this->errorNotice = '';
        $this->flash++;
    }

    public function render(): View
    {
        $user = $this->actor();
        $meta = VillageInfrastructureCatalog::forSection($this->section);
        $canManage = $user->hasPermission('profil_desa.manage');

        $scopedVillagesQuery = $this->scope()->apply($user, Village::query(), 'id');
        $totalScopedVillages = (clone $scopedVillagesQuery)->count();
        $requiresVillageFilter = $totalScopedVillages > 1;

        // Batasi daftar desa di dropdown agar tidak memuat puluhan ribu desa sekaligus pada Super Admin.
        $villages = $requiresVillageFilter
            ? Village::query()
                ->whereIn('id', VillageInfrastructure::query()->select('village_id')->distinct())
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
            VillageInfrastructure::query()->with([
                'village:id,name',
                'hamlet:id,name',
                'landParcel:id,parcel_number,owner_type,location_text,total_area_sqm',
            ])
        )->where('category_group', $meta['group_key']);

        if ($activeVillageId) {
            $query->where('village_id', $activeVillageId);
        }
        if ($this->subCategoryFilter !== '') {
            $query->where('sub_category', $this->subCategoryFilter);
        }
        if ($this->conditionFilter !== '') {
            $query->where('condition_status', $this->conditionFilter);
        }
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('facility_type', 'like', $term)
                ->orWhere('religion_type', 'like', $term)
                ->orWhere('manager_name', 'like', $term)
                ->orWhere('leader_name', 'like', $term)
                ->orWhere('sub_category', 'like', $term)
                ->orWhere('location_text', 'like', $term)
                ->orWhere('notes', 'like', $term));
        }

        $statsBase = (clone $query);
        $summary = [
            'total_items' => (clone $statsBase)->count(),
            'good_items' => (clone $statsBase)->where('condition_status', 'BAIK')->count(),
            'damaged_items' => (clone $statsBase)->whereIn('condition_status', ['RUSAK_RINGAN', 'RUSAK_BERAT', 'KURANG_MEMADAI'])->count(),
            'available_items' => (clone $statsBase)->where('availability_status', 'ADA')->count(),
        ];

        $isDrilldown = $this->selectedSubCategory !== '' || trim($this->search) !== '';

        $groupedSummary = collect();
        if (! $isDrilldown) {
            $allItems = (clone $statsBase)
                ->orderBy('sub_category')
                ->orderBy('facility_type')
                ->orderBy('name')
                ->get(['id', 'sub_category', 'facility_type', 'religion_type', 'name', 'good_qty', 'damaged_qty', 'unit', 'latitude', 'longitude']);

            $groupedSummary = $allItems
                ->groupBy(fn (VillageInfrastructure $item) => $item->sub_category.'||'.($item->facility_type ?: '__NONE__'))
                ->map(function ($group) {
                    $first = $group->first();
                    $hasType = filled($first->facility_type);
                    $typeLabel = $hasType ? $first->facility_type : $first->sub_category;

                    return [
                        'sub_category' => $first->sub_category,
                        'facility_type' => $hasType ? $first->facility_type : '__NONE__',
                        'type_label' => $typeLabel,
                        'religion_type' => $first->religion_type,
                        'item_count' => $group->count(),
                        'good_total' => (float) $group->sum('good_qty'),
                        'damaged_total' => (float) $group->sum('damaged_qty'),
                        'unit' => $first->unit,
                        'gis_count' => $group->filter(fn ($i) => $i->latitude !== null && $i->longitude !== null)->count(),
                        'sample_names' => $group->pluck('name')->take(3)->implode(', '),
                    ];
                })
                ->values();
        }

        if ($this->selectedSubCategory !== '') {
            $query->where('sub_category', $this->selectedSubCategory);
            if ($this->selectedFacilityType === '__NONE__') {
                $query->where(fn ($q) => $q->whereNull('facility_type')->orWhere('facility_type', ''));
            } elseif ($this->selectedFacilityType !== '') {
                $query->where('facility_type', $this->selectedFacilityType);
            }
        }

        $records = $query->orderBy('sub_category')->orderBy('name')->paginate(12);

        $dropdownVillageIds = $villages->pluck('id')->merge($records->pluck('village_id'))->filter()->unique()->take(100)->values();
        $hamlets = $dropdownVillageIds->isNotEmpty()
            ? Hamlet::whereIn('village_id', $dropdownVillageIds)->where('is_active', true)->orderBy('name')->get(['id', 'village_id', 'name'])
            : collect();
        $landParcels = $dropdownVillageIds->isNotEmpty()
            ? VillageLandParcel::whereIn('village_id', $dropdownVillageIds)
                ->orderBy('parcel_number')
                ->get(['id', 'village_id', 'parcel_number', 'owner_type', 'owner_name', 'total_area_sqm'])
            : collect();

        $centerVillage = $activeVillageId
            ? Village::find($activeVillageId, ['id', 'latitude', 'longitude'])
            : ($villages->first()?->id ? Village::find($villages->first()->id, ['id', 'latitude', 'longitude']) : null);

        return view('livewire.village-infrastructure-manager', [
            'meta' => $meta,
            'records' => $records,
            'groupedSummary' => $groupedSummary,
            'isDrilldown' => $isDrilldown,
            'summary' => $summary,
            'villages' => $villages,
            'hamlets' => $hamlets,
            'landParcels' => $landParcels,
            'defaultVillageId' => (string) ($activeVillageId ?? $villages->first()?->id ?? ''),
            'firstSubCategory' => $this->selectedSubCategory !== '' ? $this->selectedSubCategory : (string) (array_key_first($meta['sub_categories']) ?? ''),
            'defaultFacilityType' => $this->selectedFacilityType !== '__NONE__' ? $this->selectedFacilityType : '',
            'centerLat' => (float) ($centerVillage?->latitude ?? -2.0864),
            'centerLng' => (float) ($centerVillage?->longitude ?? 119.3400),
            'canManage' => $canManage,
            'requiresVillageFilter' => $requiresVillageFilter,
        ]);
    }

    private function findScopedRecord(int $id): VillageInfrastructure
    {
        $record = VillageInfrastructure::findOrFail($id);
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
