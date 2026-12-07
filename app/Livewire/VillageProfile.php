<?php

namespace App\Livewire;

use App\Actions\ImportVillageProfile;
use App\Actions\ManageVillageProfile;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\AdministrativeAreaGeometry;
use App\Models\CommunityUnit;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageProfileVersion;
use App\Support\AdministrationScope;
use App\Support\MapConfiguration;
use App\Support\VillageOfficerIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class VillageProfile extends Component
{
    use InteractsWithAdministrationVillage, WithFileUploads;

    public array $form = [];

    public bool $formOpen = false;

    public bool $importModalOpen = false;

    public $importFile = null;

    #[Locked]
    public ?string $draftUid = null;

    public $logo;

    public ?string $notice = null;

    #[Locked]
    public bool $settingsContext = false;

    public function mount(bool $settingsContext = false): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.view'), 403);
        $this->settingsContext = $settingsContext;
        if ($settingsContext) {
            abort_unless($this->user()->hasPermission('profil_desa.manage'), 403);
        }
        $village = in_array($this->user()->scope_type, ['village', 'hamlet', 'community_unit', 'neighborhood_unit'], true)
            ? app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id')->first()
            : null;
        $this->form = ['village_id' => $village?->id ?? ''];
        $this->villageSearch = $village?->name ?? '';
        $this->selectedVillageLabel = $village?->name ?? '';
    }

    public function selectVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->form = ['village_id' => $village->id];
        $this->formOpen = false;
        $this->draftUid = null;
        $this->logo = null;
        $this->resetValidation();
        $this->villageSearch = $village->name;
        $this->selectedVillageLabel = $village->name;
    }

    public function openForm(): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.manage'), 403);
        $villageId = (int) ($this->form['village_id'] ?? 0);
        abort_unless($villageId, 422);
        abort_unless(app(AdministrationScope::class)->allowsVillage($this->user(), $villageId), 403);
        $pending = VillageProfileVersion::where('village_id', $villageId)->whereIn('status', ['DRAFT', 'REJECTED', 'SUBMITTED'])->latest('version')->first();
        $source = $pending ?: VillageProfileVersion::where('village_id', $villageId)->where('is_current', true)->first();
        $this->draftUid = $pending?->uid;
        $this->form = ['village_id' => $villageId, 'local_code' => $source?->local_code ?? '', 'office_address' => $source?->office_address ?? '', 'phone' => $source?->phone ?? '', 'email' => $source?->email ?? '', 'website' => $source?->website ?? '', 'vision' => $source?->vision ?? '', 'missions_text' => implode("\n", $source?->missions ?? []), 'motto' => $source?->motto ?? '', 'anniversary_date' => $source?->anniversary_date?->format('Y-m-d') ?? '', 'area_size' => $source?->area_size ?? '', 'area_unit' => $source?->area_unit ?? 'KM2', 'office_latitude' => $source?->office_latitude ?? '', 'office_longitude' => $source?->office_longitude ?? '', 'logo_path' => $source?->logo_path];
        $this->formOpen = true;
        $this->logo = null;
        $this->resetValidation();
    }

    public function save(ManageVillageProfile $manager): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.manage'), 403);
        $validated = $this->validate(['form.village_id' => ['required', 'integer', 'exists:villages,id'], 'form.local_code' => ['nullable', 'string', 'max:64'], 'form.office_address' => ['nullable', 'string', 'max:2000'], 'form.phone' => ['nullable', 'string', 'max:32'], 'form.email' => ['nullable', 'email', 'max:255'], 'form.website' => ['nullable', 'url:http,https', 'max:255'], 'form.vision' => ['nullable', 'string', 'max:5000'], 'form.missions_text' => ['nullable', 'string', 'max:10000'], 'form.motto' => ['nullable', 'string', 'max:255'], 'form.anniversary_date' => ['nullable', 'date'], 'form.area_size' => ['nullable', 'numeric', 'min:0'], 'form.area_unit' => ['required', 'in:KM2,HA,M2'], 'form.office_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:form.office_longitude'], 'form.office_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:form.office_latitude'], 'logo' => ['nullable', 'image', 'max:2048']], [], [
            'form.village_id' => 'Desa', 'form.local_code' => 'Kode Desa Lokal', 'form.office_address' => 'Alamat Kantor', 'form.phone' => 'Telepon', 'form.email' => 'Email', 'form.website' => 'Website', 'form.vision' => 'Visi', 'form.missions_text' => 'Misi', 'form.motto' => 'Moto', 'form.anniversary_date' => 'Hari Jadi', 'form.area_size' => 'Luas Wilayah', 'form.area_unit' => 'Satuan', 'form.office_latitude' => 'Latitude Kantor', 'form.office_longitude' => 'Longitude Kantor', 'logo' => 'Logo Desa',
        ]);
        $villageId = (int) $validated['form']['village_id'];
        abort_unless(app(AdministrationScope::class)->allowsVillage($this->user(), $villageId), 403);
        $draft = $this->draftUid ? VillageProfileVersion::where('village_id', $villageId)->where('uid', $this->draftUid)->firstOrFail() : null;
        $payload = $validated['form'];
        $payload['missions'] = collect(preg_split('/\r\n|\r|\n/', $payload['missions_text'] ?? ''))->map(fn ($v) => trim($v))->filter()->values()->all();
        unset($payload['missions_text'], $payload['village_id']);
        foreach (['area_size', 'office_latitude', 'office_longitude', 'anniversary_date'] as $field) {
            if (blank($payload[$field] ?? null)) {
                $payload[$field] = null;
            }
        }
        if ($this->logo) {
            $payload['logo_path'] = $this->logo->store('village-profiles', 'public');
        }
        $saved = $manager->save($this->user(), $villageId, $payload, $draft);
        $this->draftUid = $saved->uid;
        $this->formOpen = false;
        $this->logo = null;
        $this->notice = 'Profil desa berhasil disimpan dan langsung aktif.';
    }

    public function openImportModal(): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.manage'), 403);
        $this->importFile = null;
        $this->importModalOpen = true;
        $this->resetValidation();
    }

    public function closeImportModal(): void
    {
        $this->importModalOpen = false;
        $this->importFile = null;
        $this->resetValidation();
    }

    public function executeImport(ImportVillageProfile $importer): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.manage'), 403);
        $villageId = (int) ($this->form['village_id'] ?? 0);
        abort_unless($villageId, 422);
        abort_unless(app(AdministrationScope::class)->allowsVillage($this->user(), $villageId), 403);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [], [
            'importFile' => 'Berkas Excel Profil Desa',
        ]);

        $summary = $importer->handle($this->user(), $this->importFile, $villageId);
        $this->importModalOpen = false;
        $this->importFile = null;
        $this->notice = "Profil Desa {$summary['village_name']} berhasil diimpor (Versi {$summary['version']}, {$summary['fields_updated']} parameter diperbarui).";
    }

    public function render(AdministrationScope $scope): View
    {
        $id = (int) ($this->form['village_id'] ?? 0);
        $village = $id ? $scope->apply($this->user(), Village::with('district.regency.province'), 'villages.id')->find($id) : null;
        $current = $village ? VillageProfileVersion::where('village_id', $id)->where('is_current', true)->first() : null;
        $head = $village ? VillageOfficerIdentity::forRole($id, 'kepala_desa') : null;
        $secretary = $village ? VillageOfficerIdentity::forRole($id, 'sekretaris_desa') : null;
        $polygon = $village ? AdministrativeAreaGeometry::where('village_id', $id)->where('area_level', 'VILLAGE')->where('is_current', true)->first() : null;

        $mapOptions = $village ? MapConfiguration::options(
            $this->user(),
            $village,
            $this->form['office_address'] ?? $current?->office_address ?? null,
            ['editable' => true, 'selectionZoom' => 16]
        ) : null;

        $boundaryMapOptions = $village ? MapConfiguration::options(
            $this->user(),
            $village,
            null,
            [
                'geojson' => $polygon?->geojson,
                'officeLatitude' => $current?->office_latitude !== null ? (float) $current->office_latitude : null,
                'officeLongitude' => $current?->office_longitude !== null ? (float) $current->office_longitude : null,
                'officeLabel' => 'Kantor Desa '.$village->name,
                'officeAddress' => $current?->office_address ?: null,
                'editable' => false,
                'searchable' => false,
                'selectionZoom' => 15,
            ]
        ) : null;

        return view('livewire.village-profile', [
            'village' => $village,
            'display' => $current,
            'mapOptions' => $mapOptions,
            'boundaryMapOptions' => $boundaryMapOptions,
            'villageOptions' => $this->villageOptions($scope),
            'requiresVillageSelection' => ! in_array($this->user()->scope_type, ['village', 'hamlet', 'community_unit', 'neighborhood_unit'], true),
            'canManage' => $this->user()->hasPermission('profil_desa.manage'),
            'canExport' => $this->user()->hasPermission('profil_desa.export'),
            'counts' => $village ? [
                'hamlets' => $village->hamlets()->where('is_active', true)->count(),
                'rw' => CommunityUnit::whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $id))->where('is_active', true)->count(),
                'rt' => NeighborhoodUnit::whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $id))->where('is_active', true)->count(),
            ] : [],
            'polygon' => $polygon,
            'officials' => $village ? $this->villageOfficials($id) : [],
            'headName' => $head?->official_name,
            'secretaryName' => $secretary?->official_name,
        ]);
    }

    private function villageOfficials(int $villageId): array
    {
        $positions = Position::query()->where('is_active', true)
            ->where('organization_group', 'VILLAGE_GOVERNMENT')
            ->get(['code', 'name', 'sort_order'])
            ->keyBy('code');

        $users = User::query()->with('roles')
            ->where('scope_type', 'village')
            ->where('scope_id', $villageId)
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('code', $positions->keys()))
            ->get();

        $assignments = VillageOfficialAssignment::query()
            ->with('position')
            ->where('village_id', $villageId)
            ->where('status', 'ACTIVE')
            ->get();

        $list = collect();

        // 1. Ambil akun pengguna aktif berdasarkan role pemerintahan desa
        foreach ($users as $user) {
            foreach ($user->roles as $role) {
                if ($positions->has($role->code)) {
                    $pos = $positions->get($role->code);
                    $list->push([
                        'role_code' => $role->code,
                        'position' => $pos->name,
                        'name' => $user->name,
                        'source' => 'Akun Pengguna',
                        'sort_order' => $pos->sort_order,
                    ]);
                }
            }
        }

        // 2. Tambahkan aparat dari register SK jika jabatan belum terisi oleh akun
        foreach ($assignments as $assignment) {
            $code = $assignment->position?->code;
            $alreadyHas = $code ? $list->contains('role_code', $code) : false;
            if (! $alreadyHas) {
                $posName = $assignment->position?->name ?? $assignment->position_name;
                $sort = $assignment->position?->sort_order ?? 99;
                $list->push([
                    'role_code' => $code ?? 'assignment_'.$assignment->id,
                    'position' => $posName,
                    'name' => $assignment->official_name,
                    'source' => 'Register SK',
                    'sort_order' => $sort,
                ]);
            }
        }

        return $list->sortBy(fn (array $item) => sprintf('%04d-%s', $item['sort_order'], $item['name']))
            ->values()
            ->all();
    }

    private function villageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->villageSearch);
        if (in_array($this->user()->scope_type, ['village', 'hamlet', 'community_unit', 'neighborhood_unit'], true) || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => $village->code,
            ])
            ->all();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
