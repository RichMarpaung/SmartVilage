<?php

namespace App\Livewire;

use App\Actions\ImportRegionalAreaGeometry;
use App\Models\District;
use App\Models\Province;
use App\Models\Regency;
use App\Models\RegionalAreaGeometry;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class MasterGis extends Component
{
    use WithFileUploads;

    public const TABS = ['province' => 'Provinsi', 'regency' => 'Kabupaten/Kota', 'district' => 'Kecamatan', 'village' => 'Desa'];

    public string $tab = 'province';

    public string $search = '';

    public int $page = 1;

    #[Locked]
    public ?int $detailId = null;

    public bool $importOpen = false;

    public $geojsonFile = null;

    public string $sourceName = '';

    public string $sourceUrl = '';

    public string $sourceVersion = '';

    public string $boundaryStatus = 'UNKNOWN';

    #[Locked]
    public ?array $previewGeometry = null;

    #[Locked]
    public ?string $previewHash = null;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorizeView();
        if (! auth()->user()->hasPermission('master_data.view')) {
            $this->tab = 'village';
        }
    }

    public function setTab(string $tab): void
    {
        $this->authorizeView();
        abort_unless(isset(self::TABS[$tab]), 404);
        abort_if($tab !== 'village' && ! auth()->user()->hasPermission('master_data.view'), 403);
        $this->tab = $tab;
        $this->search = '';
        $this->page = 1;
        $this->detailId = null;
        $this->importOpen = false;
        $this->notice = null;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedGeojsonFile(): void
    {
        $this->previewGeometry = null;
        $this->previewHash = null;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $last = $this->table()['lastPage'];
        $this->page = min($last, $this->page + 1);
    }

    public function showDetail(int $id): void
    {
        $this->authorizeView();
        $this->scopedQuery()->findOrFail($id);
        $this->detailId = $id;
        $this->importOpen = false;
    }

    public function closeDetail(): void
    {
        $this->authorizeView();
        $this->detailId = null;
        $this->importOpen = false;
    }

    public function openImport(int $id): void
    {
        $this->authorizeImport();
        $this->scopedQuery()->findOrFail($id);
        $this->detailId = $id;
        $this->importOpen = true;
        $this->geojsonFile = null;
        $this->sourceName = '';
        $this->sourceUrl = '';
        $this->sourceVersion = '';
        $this->boundaryStatus = 'UNKNOWN';
        $this->previewGeometry = null;
        $this->previewHash = null;
        $this->notice = null;
        $this->resetValidation();
    }

    public function previewImport(ImportRegionalAreaGeometry $importer): void
    {
        $this->authorizeImport();
        $this->validate(['geojsonFile' => ['required', 'file', 'max:10240']]);
        $contents = $this->geojsonFile->get();
        $this->previewGeometry = $importer->preview($this->selectedRegion(), $contents)['geometry'];
        $this->previewHash = hash('sha256', $contents);
    }

    public function saveImport(ImportRegionalAreaGeometry $importer): void
    {
        $this->authorizeImport();
        $data = $this->validate([
            'geojsonFile' => ['required', 'file', 'max:10240'],
            'sourceName' => ['required', 'string', 'max:120'],
            'sourceUrl' => ['required', 'url', 'starts_with:https://', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                if (! str_ends_with($host, '.go.id')) {
                    $fail('Gunakan tautan dataset dari situs resmi pemerintah (.go.id).');
                }
            }],
            'sourceVersion' => ['required', 'string', 'max:120'],
            'boundaryStatus' => ['required', 'in:DEFINITIVE,INDICATIVE,UNKNOWN'],
        ]);
        // Pratinjau adalah langkah tinjau wajib sebelum aktivasi versi baru.
        $contents = $this->geojsonFile->get();
        Validator::make(['preview' => $this->previewGeometry && $this->previewHash === hash('sha256', $contents) ? $this->previewGeometry : null], ['preview' => ['required', 'array']])->validate();
        $region = $this->selectedRegion();
        $record = $importer->handle(auth()->user(), $region, $contents, [
            'name' => $data['sourceName'], 'url' => $data['sourceUrl'],
            'version' => $data['sourceVersion'], 'status' => $data['boundaryStatus'],
        ]);
        $this->importOpen = false;
        $this->geojsonFile = null;
        $this->previewGeometry = null;
        $this->previewHash = null;
        $this->notice = 'Batas '.$region->name.' disimpan sebagai versi '.$record->version.'.';
    }

    public function render(): View
    {
        $this->authorizeView();
        abort_unless(isset(self::TABS[$this->tab]), 404);
        abort_if($this->tab !== 'village' && ! auth()->user()->hasPermission('master_data.view'), 403);
        $table = $this->tab === 'village' ? null : $this->table();
        $region = $this->detailId && $this->tab !== 'village' ? $this->selectedRegion() : null;
        $history = $region ? $this->geometryQuery($region)->with('creator')->orderByDesc('version')->get() : collect();

        return view('livewire.master-gis', [
            'tabs' => self::TABS,
            'table' => $table,
            'region' => $region,
            'currentGeometry' => $history->firstWhere('is_current', true),
            'history' => $history,
            'canImport' => auth()->user()->activeRoleCode() === 'super_admin',
            'canViewVillage' => auth()->user()->hasPermission('gis_wilayah.view'),
        ]);
    }

    private function table(): array
    {
        $query = $this->scopedQuery();
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(fn (Builder $query) => $query->where('name', 'like', '%'.mb_substr($term, 0, 100).'%')->orWhere('code', 'like', '%'.mb_substr($term, 0, 100).'%'));
        }
        $query->orderBy('code');
        $pagination = $query->paginate(12, ['*'], 'page', $this->page);
        $this->page = min($this->page, max(1, $pagination->lastPage()));
        if ($pagination->currentPage() !== $this->page) {
            $pagination = $query->paginate(12, ['*'], 'page', $this->page);
        }
        $key = match ($this->tab) {
            'province' => 'province_id', 'regency' => 'regency_id', 'district' => 'district_id',
        };
        $current = RegionalAreaGeometry::query()->where('area_level', strtoupper($this->tab))->where('is_current', true)
            ->whereIn($key, $pagination->getCollection()->modelKeys())->get()->keyBy($key);
        $rows = $pagination->getCollection()->map(fn (Model $item) => ['region' => $item, 'geometry' => $current->get($item->getKey())]);

        return ['rows' => $rows, 'total' => $pagination->total(), 'from' => $pagination->firstItem() ?? 0,
            'to' => $pagination->lastItem() ?? 0, 'page' => $this->page, 'lastPage' => max(1, $pagination->lastPage())];
    }

    private function scopedQuery(): Builder
    {
        abort_if($this->tab === 'village', 404);
        $user = auth()->user();
        $query = match ($this->tab) {
            'province' => Province::query(), 'regency' => Regency::query()->with('province'),
            'district' => District::query()->with('regency'),
        };
        if ($user->activeRoleCode() === 'super_admin') {
            return $query;
        }
        $path = $this->scopePath($user);
        if (! $path) {
            return $query->whereRaw('1 = 0');
        }

        return match ($this->tab) {
            'province' => $query->whereKey($path['province']),
            'regency' => $user->scope_type === 'province' ? $query->where('province_id', $path['province']) : $query->whereKey($path['regency']),
            'district' => match ($user->scope_type) {
                'province' => $query->whereHas('regency', fn (Builder $related) => $related->where('province_id', $path['province'])),
                'regency' => $query->where('regency_id', $path['regency']),
                default => $query->whereKey($path['district']),
            },
        };
    }

    private function scopePath(User $user): ?array
    {
        $id = $user->scope_id;
        if (! $id) {
            return null;
        }
        if ($user->scope_type === 'province') {
            return ['province' => $id, 'regency' => null, 'district' => null];
        }
        if ($user->scope_type === 'regency') {
            $regency = Regency::find($id);

            return $regency ? ['province' => $regency->province_id, 'regency' => $regency->id, 'district' => null] : null;
        }
        if ($user->scope_type === 'district') {
            $district = District::with('regency')->find($id);

            return $district ? ['province' => $district->regency?->province_id, 'regency' => $district->regency_id, 'district' => $district->id] : null;
        }
        if ($user->scope_type === 'village') {
            $village = Village::with('district.regency')->find($id);

            return $village ? ['province' => $village->district?->regency?->province_id, 'regency' => $village->district?->regency_id, 'district' => $village->district_id] : null;
        }

        return null;
    }

    private function selectedRegion(): Model
    {
        abort_unless($this->detailId, 404);

        return $this->scopedQuery()->findOrFail($this->detailId);
    }

    private function geometryQuery(Model $region): Builder
    {
        $key = match ($this->tab) {
            'province' => 'province_id', 'regency' => 'regency_id', 'district' => 'district_id',
        };

        return RegionalAreaGeometry::query()->where('area_level', strtoupper($this->tab))->where($key, $region->getKey());
    }

    private function authorizeView(): void
    {
        abort_unless(auth()->user()?->hasPermission('master_data.view') || auth()->user()?->hasPermission('gis_wilayah.view'), 403);
    }

    private function authorizeImport(): void
    {
        abort_unless(auth()->user()?->activeRoleCode() === 'super_admin' && $this->tab !== 'village', 403);
    }
}
