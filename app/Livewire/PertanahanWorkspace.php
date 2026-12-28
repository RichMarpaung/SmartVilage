<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use App\Support\MapConfiguration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class PertanahanWorkspace extends Component
{
    public string $activeTab = 'register';

    public string $mapScope = 'GOVERNMENT';

    public string $mapSearch = '';

    public int $mapRefreshKey = 0;

    public function mount(?string $tab = null): void
    {
        $user = $this->user();
        abort_unless(
            $user->hasPermission('tanah_di_desa.view') || $user->hasPermission('tanah_kas_desa.view'),
            403
        );

        $requested = $tab ?: (string) request()->query('tab', '');
        if (in_array($requested, ['register', 'gis', 'cash_land', 'workflow'], true)) {
            $this->activeTab = $requested;
        } elseif (! $user->hasPermission('tanah_di_desa.view') && $user->hasPermission('tanah_kas_desa.view')) {
            $this->activeTab = 'cash_land';
        }

        if ($user->hasPermission('tanah_di_desa.view')) {
            $hasGovParcels = $this->scopedParcels()
                ->where(fn (Builder $q) => $q->whereIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])->orWhereHas('cashLand'))
                ->exists();
            if (! $hasGovParcels) {
                $this->mapScope = 'ALL';
            }
        }
    }

    public function switchTab(string $tab): void
    {
        if (in_array($tab, ['register', 'gis', 'cash_land', 'workflow'], true)) {
            $this->activeTab = $tab;
            if ($tab === 'gis') {
                $this->mapRefreshKey++;
            }
        }
    }

    public function setMapScope(string $scope): void
    {
        if (in_array($scope, ['GOVERNMENT', 'ALL', 'CITIZEN', 'DISPUTED'], true)) {
            $this->mapScope = $scope;
            $this->mapRefreshKey++;
        }
    }

    public function updatedMapSearch(): void
    {
        if (trim($this->mapSearch) !== '') {
            $this->mapScope = 'ALL';
        }
        $this->mapRefreshKey++;
    }

    public function resetMapSearch(): void
    {
        $this->mapSearch = '';
        $this->mapRefreshKey++;
    }

    public function render(): View
    {
        $user = $this->user();
        $canViewParcels = $user->hasPermission('tanah_di_desa.view');
        $canViewCashLand = $user->hasPermission('tanah_kas_desa.view');

        $baseQuery = $this->scopedParcels();
        $govFilter = fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
            ->whereIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])
            ->orWhereHas('cashLand'));

        $stats = [
            'total' => $canViewParcels ? (clone $baseQuery)->count() : 0,
            'government' => $canViewParcels ? (clone $baseQuery)->where($govFilter)->count() : 0,
            'citizen' => $canViewParcels ? (clone $baseQuery)->whereNotIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])->whereDoesntHave('cashLand')->count() : 0,
            'mapped_government' => $canViewParcels ? (clone $baseQuery)->where($govFilter)->whereHas('geometries', fn (Builder $g) => $g->where('is_current', true))->count() : 0,
        ];

        $mapParcels = collect();
        $mapOptions = null;

        if ($this->activeTab === 'gis' && $canViewParcels) {
            $query = (clone $baseQuery)
                ->with(['geometries' => fn ($g) => $g->where('is_current', true), 'cashLand', 'disputes', 'legalities', 'village', 'resident'])
                ->when($this->mapScope === 'GOVERNMENT', $govFilter)
                ->when($this->mapScope === 'CITIZEN', fn (Builder $q) => $q->whereNotIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])->whereDoesntHave('cashLand'))
                ->when($this->mapScope === 'DISPUTED', fn (Builder $q) => $q->whereIn('issue_status', ['NEEDS_REVIEW', 'DISPUTED']))
                ->when(trim($this->mapSearch) !== '', function (Builder $q): void {
                    $term = '%'.trim($this->mapSearch).'%';
                    $q->where(function (Builder $nested) use ($term): void {
                        $nested->where('owner_name', 'like', $term)
                            ->orWhere('parcel_number', 'like', $term)
                            ->orWhere('location_text', 'like', $term)
                            ->orWhereHas('resident', fn (Builder $r) => $r
                                ->where('full_name', 'like', $term)
                                ->orWhere('nik', 'like', $term));
                    });
                });

            $mapParcels = $query->orderBy('parcel_number')->orderBy('id')->limit(200)->get();

            $citizenFeatures = [];
            $governmentFeatures = [];
            $governmentSiblings = [];
            $focusVillageId = $user->scope_type === 'village'
                ? $user->scope_id
                : ($mapParcels->first()?->village_id ?? Village::query()->value('id'));

            foreach ($mapParcels as $parcel) {
                $geom = $parcel->geometries->first();
                if (! $geom || ! $geom->geojson) {
                    continue;
                }

                $isGov = in_array($parcel->owner_type, ['VILLAGE_GOVERNMENT', 'STATE'], true) || $parcel->cashLand !== null;
                $label = ($parcel->parcel_number ?: 'Persil #'.$parcel->id).' · '.$parcel->owner_name.' ('.number_format((float) $parcel->total_area_sqm, 0, ',', '.').' m²)';

                if ($isGov) {
                    $governmentFeatures[] = [
                        'type' => 'Feature',
                        'geometry' => $geom->geojson['geometry'] ?? $geom->geojson,
                        'properties' => ['label' => $label],
                    ];
                    $governmentSiblings[] = [
                        'geojson' => $geom->geojson,
                        'label' => 'Milik Pemerintah · '.$label,
                    ];
                } else {
                    $citizenFeatures[] = [
                        'type' => 'Feature',
                        'geometry' => $geom->geojson['geometry'] ?? $geom->geojson,
                        'properties' => ['label' => $label],
                    ];
                }
            }

            $primaryFeatures = $citizenFeatures !== [] ? $citizenFeatures : $governmentFeatures;
            $citizenGeoJson = $primaryFeatures !== []
                ? ['type' => 'FeatureCollection', 'features' => $primaryFeatures]
                : null;

            $mapOptions = MapConfiguration::options($user, $focusVillageId, null, [
                'editable' => false,
                'searchable' => false,
                'geojson' => $citizenGeoJson,
                'siblingGeojsons' => $governmentSiblings,
            ]);
        }

        return view('livewire.pertanahan-workspace', [
            'canViewParcels' => $canViewParcels,
            'canViewCashLand' => $canViewCashLand,
            'stats' => $stats,
            'mapParcels' => $mapParcels,
            'mapOptions' => $mapOptions,
        ]);
    }

    private function scopedParcels(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), VillageLandParcel::query(), 'village_land_parcels.village_id');
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
