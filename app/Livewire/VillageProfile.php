<?php

namespace App\Livewire;

use App\Actions\ManageVillageProfile;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\AdministrativeAreaGeometry;
use App\Models\CommunityUnit;
use App\Models\NeighborhoodUnit;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageProfileVersion;
use App\Support\AdministrationScope;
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

    public ?string $draftUid = null;

    public $logo;

    public string $reviewNotes = '';

    public bool $reviewOpen = false;

    public ?string $notice = null;

    #[Locked]
    public bool $settingsContext = false;

    public function mount(bool $settingsContext = false): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.view'), 403);
        $this->settingsContext = $settingsContext;
        if ($settingsContext) {
            abort_unless($this->user()->hasPermission('profil_desa.manage') || $this->user()->hasPermission('profil_desa.approve'), 403);
        }
        $this->form = ['village_id' => $this->user()->scope_type === 'village' ? $this->user()->scope_id : ''];
    }

    public function selectVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->form['village_id'] = $village->id;
        $this->villageSearch = $village->name;
        $this->selectedVillageLabel = $village->name;
    }

    public function openForm(): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.manage'), 403);
        $villageId = (int) ($this->form['village_id'] ?? 0);
        abort_unless($villageId, 422);
        $draft = VillageProfileVersion::where('village_id', $villageId)->whereIn('status', ['DRAFT', 'REJECTED'])->latest('version')->first();
        $source = $draft ?: VillageProfileVersion::where('village_id', $villageId)->where('is_current', true)->first();
        $this->draftUid = $draft?->uid;
        $this->form = ['village_id' => $villageId, 'local_code' => $source?->local_code ?? '', 'office_address' => $source?->office_address ?? '', 'phone' => $source?->phone ?? '', 'email' => $source?->email ?? '', 'website' => $source?->website ?? '', 'vision' => $source?->vision ?? '', 'missions_text' => implode("\n", $source?->missions ?? []), 'motto' => $source?->motto ?? '', 'anniversary_date' => $source?->anniversary_date?->format('Y-m-d') ?? '', 'area_size' => $source?->area_size ?? '', 'area_unit' => $source?->area_unit ?? 'KM2', 'office_latitude' => $source?->office_latitude ?? '', 'office_longitude' => $source?->office_longitude ?? '', 'logo_path' => $source?->logo_path];
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageVillageProfile $manager): void
    {
        $validated = $this->validate(['form.village_id' => ['required', 'exists:villages,id'], 'form.local_code' => ['nullable', 'string', 'max:64'], 'form.office_address' => ['nullable', 'string', 'max:2000'], 'form.phone' => ['nullable', 'string', 'max:32'], 'form.email' => ['nullable', 'email', 'max:255'], 'form.website' => ['nullable', 'url:http,https', 'max:255'], 'form.vision' => ['nullable', 'string', 'max:5000'], 'form.missions_text' => ['nullable', 'string', 'max:10000'], 'form.motto' => ['nullable', 'string', 'max:255'], 'form.anniversary_date' => ['nullable', 'date'], 'form.area_size' => ['nullable', 'numeric', 'min:0'], 'form.area_unit' => ['required', 'in:KM2,HA,M2'], 'form.office_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:form.office_longitude'], 'form.office_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:form.office_latitude'], 'logo' => ['nullable', 'image', 'max:2048']], [], [
            'form.village_id' => 'Desa', 'form.local_code' => 'Kode Desa Lokal', 'form.office_address' => 'Alamat Kantor', 'form.phone' => 'Telepon', 'form.email' => 'Email', 'form.website' => 'Website', 'form.vision' => 'Visi', 'form.missions_text' => 'Misi', 'form.motto' => 'Moto', 'form.anniversary_date' => 'Hari Jadi', 'form.area_size' => 'Luas Wilayah', 'form.area_unit' => 'Satuan', 'form.office_latitude' => 'Latitude Kantor', 'form.office_longitude' => 'Longitude Kantor', 'logo' => 'Logo Desa',
        ]);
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
        $draft = $this->draftUid ? VillageProfileVersion::where('uid', $this->draftUid)->firstOrFail() : null;
        $saved = $manager->saveDraft($this->user(), (int) $this->form['village_id'], $payload, $draft);
        $this->draftUid = $saved->uid;
        $this->formOpen = false;
        $this->logo = null;
        $this->notice = 'Draf profil desa berhasil disimpan.';
    }

    public function submit(ManageVillageProfile $manager, string $uid): void
    {
        $manager->submit($this->user(), $this->profile($uid));
        $this->notice = 'Profil desa berhasil diajukan.';
    }

    public function openReview(): void
    {
        abort_unless($this->user()->hasPermission('profil_desa.approve'), 403);
        $this->reviewNotes = '';
        $this->reviewOpen = true;
    }

    public function review(ManageVillageProfile $manager, string $uid, bool $approve): void
    {
        $manager->review($this->user(), $this->profile($uid), $approve, $this->reviewNotes ?: null);
        $this->reviewOpen = false;
        $this->notice = $approve ? 'Profil desa telah disetujui.' : 'Profil desa dikembalikan untuk diperbaiki.';
    }

    public function render(AdministrationScope $scope): View
    {
        $id = (int) ($this->form['village_id'] ?? 0);
        $village = $id ? $scope->apply($this->user(), Village::with('district.regency.province'), 'villages.id')->find($id) : null;
        $current = $village ? VillageProfileVersion::where('village_id', $id)->where('is_current', true)->first() : null;
        $pending = $village ? VillageProfileVersion::where('village_id', $id)->where('status', 'SUBMITTED')->latest('version')->first() : null;
        $draft = $village ? VillageProfileVersion::where('village_id', $id)->whereIn('status', ['DRAFT', 'REJECTED'])->latest('version')->first() : null;

        return view('livewire.village-profile', ['village' => $village, 'current' => $current, 'pending' => $pending, 'draft' => $draft, 'display' => $current, 'villageOptions' => $this->villageOptions($scope), 'requiresVillageSelection' => $this->user()->scope_type !== 'village', 'canManage' => $this->user()->hasPermission('profil_desa.manage'), 'canSubmit' => $this->user()->hasPermission('profil_desa.submit'), 'canApprove' => $this->user()->hasPermission('profil_desa.approve'), 'canExport' => $this->user()->hasPermission('profil_desa.export'), 'counts' => $village ? ['hamlets' => $village->hamlets()->where('is_active', true)->count(), 'rw' => CommunityUnit::whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $id))->where('is_active', true)->count(), 'rt' => NeighborhoodUnit::whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $id))->where('is_active', true)->count()] : [], 'polygon' => $village ? AdministrativeAreaGeometry::where('village_id', $id)->where('area_level', 'VILLAGE')->where('is_current', true)->first() : null, 'head' => $this->activeOfficial($id, 'kepala_desa'), 'secretary' => $this->activeOfficial($id, 'sekretaris_desa')]);
    }

    private function profile(string $uid): VillageProfileVersion
    {
        return VillageProfileVersion::where('uid', $uid)->firstOrFail();
    }

    private function activeOfficial(int $villageId, string $code): ?VillageOfficialAssignment
    {
        return $villageId ? VillageOfficialAssignment::where('village_id', $villageId)->where('status', 'ACTIVE')->whereHas('position', fn (Builder $q) => $q->where('code', $code))->first() : null;
    }

    private function villageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->villageSearch);
        if ($this->user()->scope_type === 'village' || mb_strlen($term) < 2) {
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
