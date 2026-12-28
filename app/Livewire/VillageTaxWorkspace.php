<?php

namespace App\Livewire;

use App\Actions\ManageVillageTaxRegistry;
use App\Actions\ManageVillageTaxSurvey;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageLandParcel;
use App\Models\VillageLandParcelGeometry;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxObjectClassification;
use App\Models\VillageTaxpayer;
use App\Models\VillageTaxSurvey;
use App\Support\AdministrationScope;
use App\Support\SensitiveData;
use App\Support\VillageTaxScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class VillageTaxWorkspace extends Component
{
    use WithPagination;

    public string $section = 'dashboard';

    public string $search = '';

    public string $status = '';

    public bool $taxpayerFormOpen = false;

    public bool $objectFormOpen = false;

    public bool $surveyFormOpen = false;

    public array $taxpayer = [];

    public array $object = [];

    public array $survey = [];

    public string $sourceSearch = '';

    public string $sourceLabel = '';

    public string $ownerSearch = '';

    public string $ownerLabel = '';

    public ?string $notice = null;

    #[Locked]
    public ?int $activeVillageId = null;

    #[Locked]
    public ?string $surveyObjectUid = null;

    #[Locked]
    public ?string $mapObjectUid = null;

    #[Locked]
    public ?string $taxValueObjectUid = null;

    public string $taxValueInput = '';

    public string $parcelSearch = '';

    public function linkMapParcel(string $value, ManageVillageTaxRegistry $manager): void
    {
        abort_unless($this->mapObjectUid && ctype_digit($value) && $this->user()->hasPermission('pajak_retribusi.view_map_detail'), 403);
        $object = app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $this->mapObjectUid)->firstOrFail();
        $manager->linkSource($this->user(), $object, 'LAND', (int) $value);
        $this->parcelSearch = '';
        $this->notice = 'Persil berhasil ditautkan ke objek pajak.';
    }

    public function showObjectMap(string $uid): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.view') && $this->user()->hasPermission('pajak_retribusi.view_map_detail'), 403);
        app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $uid)->firstOrFail();
        $this->parcelSearch = '';
        $this->mapObjectUid = $uid;
    }

    public function closeObjectMap(): void
    {
        $this->mapObjectUid = null;
    }

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.view'), 403);
        $user = $this->user();
        $this->activeVillageId = $user->scope_type === 'village'
            ? (int) $user->scope_id
            : ($user->activeRoleCode() === 'super_admin' ? \App\Models\Village::query()->orderBy('id')->value('id') : null);
        $this->resetTaxpayerForm();
        $this->resetObjectForm();
        $this->resetSurveyForm();
    }

    public function showSection(string $section): void
    {
        abort_unless(in_array($section, ['dashboard', 'taxpayers', 'objects', 'surveys', 'map', 'types', 'obligations'], true), 404);
        $this->section = $section;
        $this->search = '';
        $this->status = '';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function openTaxpayerForm(): void
    {
        abort_unless($this->activeVillageId && $this->user()->hasPermission('pajak_retribusi.manage_taxpayer'), 403);
        $this->resetTaxpayerForm();
        $this->taxpayerFormOpen = true;
    }

    public function updatedTaxpayerType(): void
    {
        $this->taxpayer['source_id'] = '';
        $this->sourceSearch = '';
        $this->sourceLabel = '';
    }

    public function selectSource(string $value, VillageTaxScope $scope): void
    {
        abort_unless($this->activeVillageId, 403);
        [$type, $id] = array_pad(explode(':', $value, 2), 2, null);
        abort_unless($type === ($this->taxpayer['type'] ?? null) && ctype_digit((string) $id), 422);
        if ($type === 'RESIDENT') {
            $source = $scope->apply($this->user(), Resident::query())->where('village_id', $this->activeVillageId)->findOrFail((int) $id);
            $label = $source->full_name;
        } elseif ($type === 'FAMILY') {
            $source = $scope->apply($this->user(), FamilyCard::query())->with('head')->where('village_id', $this->activeVillageId)->findOrFail((int) $id);
            $label = $source->head?->full_name ?: 'Kartu Keluarga';
        } else {
            abort(422, 'Gunakan layar modul sumber untuk menautkan usaha atau unit BUMDes.');
        }
        $this->taxpayer['source_id'] = (int) $id;
        $this->sourceLabel = $label;
        $this->sourceSearch = $label;
    }

    public function saveTaxpayer(ManageVillageTaxRegistry $manager): void
    {
        abort_unless($this->activeVillageId, 403);
        $created = $manager->createTaxpayer($this->user(), [...$this->taxpayer, 'village_id' => $this->activeVillageId]);
        $this->taxpayerFormOpen = false;
        $this->notice = 'Profil wajib pajak '.$created->displayName().' berhasil dibuat.';
        $this->resetTaxpayerForm();
        $this->dispatch('taxpayer-saved');
    }

    public function verifyTaxpayer(string $uid, ManageVillageTaxRegistry $manager): void
    {
        $taxpayer = app(VillageTaxScope::class)->apply($this->user(), VillageTaxpayer::query())->where('uid', $uid)->firstOrFail();
        $manager->verifyTaxpayer($this->user(), $taxpayer);
        $this->notice = 'Profil wajib pajak berhasil diverifikasi.';
    }

    public function setTaxpayerStatus(string $uid, string $status, ManageVillageTaxRegistry $manager): void
    {
        $taxpayer = app(VillageTaxScope::class)->apply($this->user(), VillageTaxpayer::query())->where('uid', $uid)->firstOrFail();
        $manager->setTaxpayerStatus($this->user(), $taxpayer, $status);
        $this->notice = $status === 'INACTIVE' ? 'Profil wajib pajak dinonaktifkan.' : 'Profil wajib pajak diaktifkan kembali.';
    }

    public function openObjectForm(): void
    {
        abort_unless($this->activeVillageId && $this->user()->hasPermission('pajak_retribusi.manage_object'), 403);
        $this->resetObjectForm();
        $this->objectFormOpen = true;
    }

    public function selectOwner(string $value): void
    {
        abort_unless($this->activeVillageId && ctype_digit($value), 422);
        $taxpayer = app(VillageTaxScope::class)->apply($this->user(), VillageTaxpayer::query())
            ->where('village_id', $this->activeVillageId)->where('status', 'VERIFIED')->findOrFail((int) $value);
        $taxpayer->load(['resident', 'familyCard.head', 'umkmBusiness', 'bumdesUnit']);
        $this->object['taxpayer_id'] = $taxpayer->id;
        $this->ownerLabel = $taxpayer->displayName();
        $this->ownerSearch = $this->ownerLabel;
    }

    public function saveObject(ManageVillageTaxRegistry $manager): void
    {
        abort_unless($this->activeVillageId, 403);
        $created = $manager->createObject($this->user(), [...$this->object, 'village_id' => $this->activeVillageId]);
        $this->objectFormOpen = false;
        $this->notice = 'Objek '.$created->object_number.' berhasil dibuat.';
        $this->resetObjectForm();
    }

    public function submitObject(string $uid, ManageVillageTaxRegistry $manager): void
    {
        $object = app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $uid)->firstOrFail();
        $manager->submitObject($this->user(), $object);
        $this->notice = 'Objek berhasil diajukan untuk verifikasi.';
    }

    public function verifyObject(string $uid, ManageVillageTaxRegistry $manager): void
    {
        $object = app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $uid)->firstOrFail();
        $manager->reviewObject($this->user(), $object, 'VERIFY');
        $this->notice = 'Objek berhasil diverifikasi.';
    }

    public function openTaxValueForm(string $uid): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.manage_object'), 403);
        $object = app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $uid)->firstOrFail();
        $this->taxValueObjectUid = $object->uid;
        $this->taxValueInput = $object->tax_value !== null ? (string) (float) $object->tax_value : '';
    }

    public function closeTaxValueForm(): void
    {
        $this->taxValueObjectUid = null;
        $this->taxValueInput = '';
    }

    public function saveTaxValue(ManageVillageTaxRegistry $manager): void
    {
        abort_unless($this->taxValueObjectUid, 404);
        $object = app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $this->taxValueObjectUid)->firstOrFail();
        $manager->updateTaxValue($this->user(), $object, $this->taxValueInput);
        $this->taxValueObjectUid = null;
        $this->taxValueInput = '';
        $this->notice = 'Nilai pajak objek '.$object->object_number.' berhasil diperbarui.';
    }

    public function openSurveyForm(string $uid): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.survey'), 403);
        $object = app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $uid)->firstOrFail();
        $this->mapObjectUid = null;
        $this->surveyObjectUid = $object->uid;
        $this->resetSurveyForm();
        $this->survey['latitude'] = $object->latitude ?? '';
        $this->survey['longitude'] = $object->longitude ?? '';
        $this->surveyFormOpen = true;
    }

    public function saveSurvey(ManageVillageTaxSurvey $manager): void
    {
        abort_unless($this->surveyObjectUid, 404);
        $object = app(VillageTaxScope::class)->apply($this->user(), VillageTaxObject::query())->where('uid', $this->surveyObjectUid)->firstOrFail();
        $created = $manager->create($this->user(), $object, $this->survey);
        $this->surveyFormOpen = false;
        $this->surveyObjectUid = null;
        $this->notice = 'Survei '.$created->uid.' berhasil disimpan sebagai draf.';
    }

    public function submitSurvey(string $uid, ManageVillageTaxSurvey $manager): void
    {
        $survey = $this->findSurvey($uid);
        $manager->submit($this->user(), $survey);
        $this->notice = 'Survei berhasil diajukan.';
    }

    public function verifySurvey(string $uid, ManageVillageTaxSurvey $manager): void
    {
        $survey = $this->findSurvey($uid);
        $manager->review($this->user(), $survey, true);
        $this->notice = 'Survei berhasil diverifikasi.';
    }

    public function render(VillageTaxScope $scope): View
    {
        $actor = $this->user();
        abort_unless($actor->hasPermission('pajak_retribusi.view'), 403);
        $taxpayerQuery = $scope->apply($actor, VillageTaxpayer::query())
            ->with(['resident', 'familyCard.head', 'umkmBusiness', 'bumdesUnit'])
            ->when($this->search, fn (Builder $query) => $query->where(function (Builder $nested): void {
                $nested->where('external_name', 'like', '%'.$this->search.'%')
                    ->orWhereHas('resident', fn (Builder $resident) => $resident->where('full_name', 'like', '%'.$this->search.'%'))
                    ->orWhereHas('familyCard.head', fn (Builder $head) => $head->where('full_name', 'like', '%'.$this->search.'%'))
                    ->orWhereHas('umkmBusiness', fn (Builder $business) => $business->where('name', 'like', '%'.$this->search.'%'));
            }))->when($this->status, fn (Builder $query) => $query->where('status', $this->status));
        $objectQuery = $scope->apply($actor, VillageTaxObject::query())->with(['classification', 'ownerships.taxpayer.resident', 'ownerships.taxpayer.familyCard.head'])
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('object_number', 'like', '%'.$this->search.'%')->orWhere('name', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $query) => $query->where('verification_status', $this->status));
        $surveyQuery = VillageTaxSurvey::query()->with(['taxObject.classification'])->whereHas('taxObject', fn (Builder $query) => $scope->apply($actor, $query))
            ->when($this->search, fn (Builder $query) => $query->whereHas('taxObject', fn (Builder $object) => $object->where('object_number', 'like', '%'.$this->search.'%')->orWhere('name', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $query) => $query->where('status', $this->status));

        $mapObject = null;
        $mapFeatures = [];
        $parcelOptions = [];
        if ($this->mapObjectUid) {
            abort_unless($actor->hasPermission('pajak_retribusi.view_map_detail'), 403);
            $mapObject = $scope->apply($actor, VillageTaxObject::query())->where('uid', $this->mapObjectUid)->firstOrFail();
            if ($actor->hasPermission('pajak_retribusi.manage_object') && $actor->hasPermission('tanah_di_desa.view') && mb_strlen(trim($this->parcelSearch)) >= 2) {
                $parcelOptions = app(AdministrationScope::class)->apply($actor, VillageLandParcel::query(), 'village_land_parcels.village_id')
                    ->where('village_id', $mapObject->village_id)->where('parcel_number', 'like', '%'.trim($this->parcelSearch).'%')
                    ->orderBy('parcel_number')->limit(20)->get()->map(fn ($parcel) => ['value' => (string) $parcel->id, 'label' => $parcel->parcel_number, 'description' => 'Luas '.number_format((float) $parcel->total_area_sqm, 2, ',', '.').' m²'])->all();
            }
            if ($mapObject->latitude !== null && $mapObject->longitude !== null) {
                $mapFeatures[] = ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [(float) $mapObject->longitude, (float) $mapObject->latitude]], 'properties' => ['label' => $mapObject->object_number, 'summary' => $mapObject->name]];
            }
            if ($actor->hasPermission('tanah_di_desa.view') && $actor->hasPermission('tanah_di_desa.view_map_detail')) {
                $geometries = VillageLandParcelGeometry::query()->with('parcel')->where('is_current', true)
                    ->where('village_id', $mapObject->village_id)
                    ->whereHas('parcel', fn (Builder $query) => app(AdministrationScope::class)->apply($actor, $query, 'village_land_parcels.village_id'))
                    ->whereIn('village_land_parcel_id', DB::table('village_tax_object_land_links')->where('tax_object_id', $mapObject->id)->whereNull('ended_at')->select('village_land_parcel_id'))->get();
                foreach ($geometries as $geometry) {
                    $mapFeatures[] = ['type' => 'Feature', 'geometry' => $geometry->geojson, 'properties' => ['label' => 'Persil '.$geometry->parcel->parcel_number, 'summary' => 'Batas bidang terkait']];
                }
            }
        }

        $mapCenter = $this->section === 'map' && $actor->hasPermission('pajak_retribusi.view_map_detail')
            ? $scope->apply($actor, VillageTaxObject::query())->whereNotNull('latitude')->whereNotNull('longitude')->orderBy('id')->first(['latitude', 'longitude']) : null;

        $canViewIdentity = $actor->hasPermission('pajak_retribusi.view_identity');
        $taxpayerChoices = ($this->section === 'taxpayers' && $this->activeVillageId)
            ? [
                'RESIDENT' => Resident::query()
                    ->where('village_id', $this->activeVillageId)
                    ->where('life_status', 'ALIVE')
                    ->orderBy('full_name')
                    ->get(['id', 'full_name', 'nik'])
                    ->map(fn ($r) => [
                        'id' => (string) $r->id,
                        'label' => $r->full_name,
                        'sub' => 'NIK '.($canViewIdentity ? $r->nik : SensitiveData::maskIdentifier($r->nik)),
                    ])->all(),
                'FAMILY' => FamilyCard::query()
                    ->with('head')
                    ->where('village_id', $this->activeVillageId)
                    ->orderBy('number')
                    ->get(['id', 'number', 'head_resident_id'])
                    ->map(fn ($c) => [
                        'id' => (string) $c->id,
                        'label' => $c->head?->full_name ?: 'Kartu Keluarga',
                        'sub' => 'KK '.($canViewIdentity ? $c->number : SensitiveData::maskIdentifier($c->number)),
                    ])->all(),
            ]
            : ['RESIDENT' => [], 'FAMILY' => []];

        return view('livewire.village-tax-workspace', [
            'mapCenter' => $mapCenter,
            'mapObject' => $mapObject,
            'parcelOptions' => $parcelOptions,
            'canLinkParcel' => $actor->hasPermission('pajak_retribusi.manage_object') && $actor->hasPermission('tanah_di_desa.view'),
            'mapVersion' => md5(json_encode($mapFeatures)),
            'mapGeoJson' => ['type' => 'FeatureCollection', 'features' => $mapFeatures],
            'canViewMapDetail' => $actor->hasPermission('pajak_retribusi.view_map_detail'),
            'taxpayers' => $this->section === 'taxpayers' ? $taxpayerQuery->latest()->paginate(12) : null,
            'objects' => $this->section === 'objects' ? $objectQuery->latest()->paginate(12) : null,
            'surveys' => $this->section === 'surveys' ? $surveyQuery->latest('surveyed_at')->paginate(12) : null,
            'summary' => [
                'taxpayers' => $scope->apply($actor, VillageTaxpayer::query())->count(),
                'verifiedTaxpayers' => $scope->apply($actor, VillageTaxpayer::query())->where('status', 'VERIFIED')->count(),
                'objects' => $scope->apply($actor, VillageTaxObject::query())->count(),
                'pendingObjects' => $scope->apply($actor, VillageTaxObject::query())->whereIn('verification_status', ['SUBMITTED', 'REVISION_REQUIRED'])->count(),
            ],
            'sourceOptions' => $this->sourceOptions($scope),
            'taxpayerChoices' => $taxpayerChoices,
            'ownerOptions' => $this->ownerOptions($scope),
            'classifications' => VillageTaxObjectClassification::query()->where('is_active', true)->where(fn ($query) => $query->whereNull('village_id')->when($this->activeVillageId, fn ($local) => $local->orWhere('village_id', $this->activeVillageId)))->orderBy('name')->get(),
            'canViewIdentity' => $actor->hasPermission('pajak_retribusi.view_identity'),
            'canManageTaxpayer' => $actor->hasPermission('pajak_retribusi.manage_taxpayer') && $this->activeVillageId,
            'canManageObject' => $actor->hasPermission('pajak_retribusi.manage_object') && $this->activeVillageId,
            'canSurvey' => $actor->hasPermission('pajak_retribusi.survey'),
            'canVerify' => $actor->hasPermission('pajak_retribusi.verify'),
            'maskIdentifier' => SensitiveData::maskIdentifier(...),
        ]);
    }

    private function sourceOptions(VillageTaxScope $scope): array
    {
        if (! $this->taxpayerFormOpen || ! $this->activeVillageId || mb_strlen(trim($this->sourceSearch)) < 2) {
            return [];
        }
        $term = trim($this->sourceSearch);
        $identity = $this->user()->hasPermission('pajak_retribusi.view_identity');
        if (($this->taxpayer['type'] ?? null) === 'RESIDENT') {
            return $scope->apply($this->user(), Resident::query())->where('village_id', $this->activeVillageId)
                ->where(fn ($query) => $query->where('full_name', 'like', '%'.$term.'%')->when($identity, fn ($q) => $q->orWhere('nik', 'like', '%'.$term.'%')))
                ->limit(20)->get()->map(fn ($item) => ['value' => 'RESIDENT:'.$item->id, 'label' => $item->full_name, 'description' => 'NIK '.($identity ? $item->nik : SensitiveData::maskIdentifier($item->nik))])->all();
        }
        if (($this->taxpayer['type'] ?? null) === 'FAMILY') {
            return $scope->apply($this->user(), FamilyCard::query())->with('head')->where('village_id', $this->activeVillageId)
                ->where(fn ($query) => $query->whereHas('head', fn ($head) => $head->where('full_name', 'like', '%'.$term.'%'))->when($identity, fn ($q) => $q->orWhere('number', 'like', '%'.$term.'%')))
                ->limit(20)->get()->map(fn ($item) => ['value' => 'FAMILY:'.$item->id, 'label' => $item->head?->full_name ?: 'Kartu Keluarga', 'description' => 'KK '.($identity ? $item->number : SensitiveData::maskIdentifier($item->number))])->all();
        }

        return [];
    }

    private function ownerOptions(VillageTaxScope $scope): array
    {
        if (! $this->objectFormOpen || ! $this->activeVillageId || mb_strlen(trim($this->ownerSearch)) < 2) {
            return [];
        }
        $term = trim($this->ownerSearch);

        return $scope->apply($this->user(), VillageTaxpayer::query())->with(['resident', 'familyCard.head', 'umkmBusiness', 'bumdesUnit'])
            ->where('village_id', $this->activeVillageId)->where('status', 'VERIFIED')
            ->where(fn ($query) => $query->where('external_name', 'like', '%'.$term.'%')->orWhereHas('resident', fn ($resident) => $resident->where('full_name', 'like', '%'.$term.'%'))->orWhereHas('familyCard.head', fn ($head) => $head->where('full_name', 'like', '%'.$term.'%')))
            ->limit(20)->get()->map(fn ($item) => ['value' => (string) $item->id, 'label' => $item->displayName(), 'description' => $item->type])->all();
    }

    private function resetTaxpayerForm(): void
    {
        $this->taxpayer = ['type' => 'RESIDENT', 'source_id' => '', 'external_name' => '', 'tax_identifier' => '', 'contact_phone_override' => '', 'contact_email_override' => '', 'contact_override_reason' => '', 'external_identity_reason' => ''];
        $this->sourceSearch = '';
        $this->sourceLabel = '';
    }

    private function resetObjectForm(): void
    {
        $this->object = ['classification_id' => '', 'taxpayer_id' => '', 'ownership_role' => 'OWNER', 'object_number' => '', 'name' => '', 'description' => '', 'hamlet_id' => null, 'neighborhood_unit_id' => null, 'address_text' => '', 'land_area_sqm' => '', 'building_area_sqm' => '', 'tax_value' => '', 'latitude' => '', 'longitude' => ''];
        $this->ownerSearch = '';
        $this->ownerLabel = '';
    }

    private function resetSurveyForm(): void
    {
        $this->survey = ['assignment_id' => null, 'surveyed_at' => now()->format('Y-m-d\TH:i'), 'latitude' => '', 'longitude' => '', 'land_area_sqm' => '', 'building_area_sqm' => '', 'object_condition' => '', 'observations' => ''];
    }

    private function findSurvey(string $uid): VillageTaxSurvey
    {
        return VillageTaxSurvey::query()->where('uid', $uid)->whereHas('taxObject', fn (Builder $query) => app(VillageTaxScope::class)->apply($this->user(), $query))->firstOrFail();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
