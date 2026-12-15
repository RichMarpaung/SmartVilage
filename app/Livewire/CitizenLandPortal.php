<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Support\MapConfiguration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CitizenLandPortal extends Component
{
    public string $search = '';

    public string $ownerFilter = 'ALL';

    public int $page = 1;

    #[Locked]
    public ?string $detailUid = null;

    public int $mapRefreshKey = 0;

    public function mount(): void
    {
        abort_unless($this->user()->isCitizen(), 403);
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedOwnerFilter(): void
    {
        $this->page = 1;
        $this->mapRefreshKey++;
    }

    public function showDetail(string $uid): void
    {
        $this->baseQuery()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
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

    public function render(): View
    {
        $user = $this->user();
        $village = $this->resolveCitizenVillage($user);
        $base = $this->baseQuery();

        $govFilter = fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
            ->whereIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])
            ->orWhereHas('cashLand'));

        $stats = [
            'total' => (clone $base)->count(),
            'government' => (clone $base)->where($govFilter)->count(),
            'citizen' => (clone $base)->whereNotIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])->whereDoesntHave('cashLand')->count(),
        ];

        $filtered = (clone $base)
            ->with(['rights', 'uses', 'cashLand', 'geometries' => fn ($g) => $g->where('is_current', true), 'disputes'])
            ->when($this->ownerFilter === 'GOVERNMENT', $govFilter)
            ->when($this->ownerFilter === 'CITIZEN', fn (Builder $q) => $q->whereNotIn('owner_type', ['VILLAGE_GOVERNMENT', 'STATE'])->whereDoesntHave('cashLand'))
            ->when(trim($this->search) !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(fn (Builder $inner) => $inner
                    ->where('parcel_number', 'like', $term)
                    ->orWhere('owner_name', 'like', $term)
                    ->orWhere('location_text', 'like', $term));
            })
            ->orderBy('parcel_number')
            ->orderBy('id');

        $perPage = 10;
        $total = (clone $filtered)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);
        $rows = (clone $filtered)->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        $citizenFeatures = [];
        $governmentFeatures = [];
        $governmentSiblings = [];
        $mapParcels = (clone $filtered)->limit(200)->get();

        foreach ($mapParcels as $parcel) {
            $geom = $parcel->geometries->first();
            if (! $geom || ! $geom->geojson) {
                continue;
            }
            $isGov = in_array($parcel->owner_type, ['VILLAGE_GOVERNMENT', 'STATE'], true) || $parcel->cashLand !== null;
            $label = ($parcel->parcel_number ?: 'Persil #'.$parcel->id).' · '.$parcel->owner_name.' ('.number_format((float) $parcel->total_area_sqm, 0, ',', '.').' m²)';

            if ($isGov) {
                $governmentFeatures[] = ['type' => 'Feature', 'geometry' => $geom->geojson['geometry'] ?? $geom->geojson, 'properties' => ['label' => $label]];
                $governmentSiblings[] = ['geojson' => $geom->geojson, 'label' => 'Milik Pemerintah · '.$label];
            } else {
                $citizenFeatures[] = ['type' => 'Feature', 'geometry' => $geom->geojson['geometry'] ?? $geom->geojson, 'properties' => ['label' => $label]];
            }
        }

        $primaryFeatures = $citizenFeatures !== [] ? $citizenFeatures : $governmentFeatures;
        $mapOptions = $village ? MapConfiguration::options($user, $village->id, null, [
            'editable' => false,
            'geojson' => $primaryFeatures !== [] ? ['type' => 'FeatureCollection', 'features' => $primaryFeatures] : null,
            'siblingGeojsons' => $governmentSiblings,
        ]) : null;

        $detail = $this->detailUid
            ? $this->baseQuery()->with(['rights', 'uses', 'cashLand', 'geometries' => fn ($g) => $g->where('is_current', true), 'disputes'])->where('uid', $this->detailUid)->firstOrFail()
            : null;

        return view('livewire.citizen-land-portal', [
            'village' => $village,
            'stats' => $stats,
            'rows' => $rows,
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
            'mapOptions' => $mapOptions,
            'detail' => $detail,
            'rightTypes' => VillageLandParcel::RIGHT_TYPES,
            'useTypes' => VillageLandParcel::USE_TYPES,
        ]);
    }

    private function baseQuery(): Builder
    {
        $village = $this->resolveCitizenVillage($this->user());
        if (! $village) {
            return VillageLandParcel::query()->whereRaw('1 = 0');
        }

        return VillageLandParcel::query()->where('village_id', $village->id);
    }

    private function resolveCitizenVillage(User $user): ?Village
    {
        $villageId = $user->resident?->village_id
            ?? ($user->scope_type === 'village' ? $user->scope_id : null);

        return $villageId ? Village::query()->find($villageId) : null;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
