<?php

namespace App\Livewire;

use App\Models\AdministrativeAreaGeometry;
use App\Models\AgricultureLand;
use App\Models\Complaint;
use App\Models\District;
use App\Models\FamilyCardLocation;
use App\Models\FisheryFacility;
use App\Models\HealthFacility;
use App\Models\RegionalAreaGeometry;
use App\Models\StuntingRecord;
use App\Models\TourismDestination;
use App\Models\UmkmBusiness;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageInfrastructure;
use App\Models\VillageLandParcel;
use App\Models\VillageLandParcelGeometry;
use App\Models\VillageOrganization;
use App\Models\VillageProfileVersion;
use App\Models\VillageTaxObject;
use App\Support\AdministrationScope;
use App\Support\MapConfiguration;
use App\Support\SensitiveData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class VillageUnifiedGis extends Component
{
    public bool $embedded = false;

    #[Locked]
    public ?int $selectedVillageId = null;

    public ?int $selectedDistrictId = null;

    public string $villageSearch = '';

    // Layer Controls
    public bool $layerBoundaries = true;

    public bool $layerNeighborhoods = true;

    public bool $layerParcels = true;

    public bool $layerTax = true;

    public bool $layerEconomy = true;

    public bool $layerHealth = true;

    public bool $layerComplaints = true;

    public bool $layerFamilies = false;

    public bool $layerFacilities = true;

    // Filters & Search
    public string $basemap = 'osm';

    public string $search = '';

    public string $filterSector = 'ALL';

    public ?string $inspectType = null;

    public ?string $inspectTitle = null;

    public array $inspectData = [];

    public function mount(?int $selectedVillageId = null, bool $embedded = false): void
    {
        $this->authorizeView();
        $this->embedded = $embedded;

        if ($selectedVillageId) {
            $this->selectedVillageId = $selectedVillageId;
        } else {
            $this->selectedVillageId = $this->defaultVillageId();
        }
    }

    public function selectVillage(int $id): void
    {
        abort_unless($this->canSelectVillage(), 403);
        $village = $this->allowedVillages()->findOrFail($id);
        $this->selectedVillageId = $village->id;
        $this->villageSearch = $village->name;
        $this->inspectType = null;
    }

    public function clearVillage(): void
    {
        abort_unless($this->canSelectVillage(), 403);
        $this->selectedVillageId = null;
        $this->selectedDistrictId = null;
        $this->villageSearch = '';
        $this->inspectType = null;
    }

    public function toggleLayer(string $layer): void
    {
        if (property_exists($this, $layer)) {
            $this->{$layer} = ! $this->{$layer};
        }
    }

    public function setBasemap(string $basemap): void
    {
        if (in_array($basemap, ['osm', 'satellite', 'topo'], true)) {
            $this->basemap = $basemap;
        }
    }

    public function inspectObject(string $type, string $title, array $data): void
    {
        $this->inspectType = $type;
        $this->inspectTitle = $title;
        $this->inspectData = $data;
    }

    public function closeInspect(): void
    {
        $this->inspectType = null;
        $this->inspectTitle = null;
        $this->inspectData = [];
    }

    public function render(): View
    {
        $user = $this->user();
        $village = $this->selectedVillageId
            ? Village::query()->with('district.regency')->find($this->selectedVillageId)
            : ($this->defaultVillageId() ? Village::query()->with('district.regency')->find($this->defaultVillageId()) : null);

        $villageIds = $village
            ? collect([$village->id])
            : $this->allowedVillages()->pluck('id');

        // Compile layers data into GeoJSON Feature Collections
        $layers = $this->compileLayers($village, $villageIds);
        $stats = $this->compileStats($villageIds);

        $mapOptions = MapConfiguration::options($user, $village, null, [
            'editable' => false,
            'defaultZoom' => $village ? 14 : 12,
        ]);

        $villageOptions = [];
        if ($this->canSelectVillage() && mb_strlen(trim($this->villageSearch)) >= 2) {
            $villageOptions = $this->allowedVillages()
                ->when($this->selectedDistrictId, fn ($q) => $q->where('district_id', $this->selectedDistrictId))
                ->where('name', 'like', '%'.mb_substr($this->villageSearch, 0, 100).'%')
                ->orderBy('name')->limit(15)->get()
                ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => $v->code])->all();
        }

        $districts = $this->canSelectDistrict()
            ? District::query()->whereIn('id', $this->allowedVillages()->select('district_id'))->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.village-unified-gis', [
            'village' => $village,
            'layers' => $layers,
            'stats' => $stats,
            'mapOptions' => $mapOptions,
            'villageOptions' => $villageOptions,
            'districts' => $districts,
            'canSelectVillage' => $this->canSelectVillage(),
            'canSelectDistrict' => $this->canSelectDistrict(),
            'presets' => MapConfiguration::presets(),
        ]);
    }

    private function compileLayers(?Village $village, $villageIds): array
    {
        $features = [
            'boundaries' => [],
            'neighborhoods' => [],
            'parcels' => [],
            'tax' => [],
            'umkm' => [],
            'agriculture' => [],
            'fishery' => [],
            'tourism' => [],
            'health' => [],
            'complaints' => [],
            'families' => [],
            'facilities' => [],
        ];

        // 1. BOUNDARIES LAYER (Batas Desa & Dusun)
        if ($village) {
            // Village boundary
            $villageGeom = AdministrativeAreaGeometry::query()
                ->where('village_id', $village->id)
                ->where('area_level', 'VILLAGE')
                ->where('is_current', true)
                ->first();

            if (! $villageGeom) {
                $villageGeom = RegionalAreaGeometry::query()
                    ->where('area_level', 'VILLAGE')
                    ->where('id', $village->id)
                    ->where('is_current', true)
                    ->first();
            }

            if ($villageGeom && $villageGeom->geojson) {
                $features['boundaries'][] = [
                    'type' => 'Feature',
                    'geometry' => $villageGeom->geojson,
                    'properties' => [
                        'type' => 'Batas Desa',
                        'name' => 'Desa '.$village->name,
                        'level' => 'Desa (Batas Wilayah Induk)',
                        'color' => '#1e293b',
                        'fillColor' => '#0f172a',
                        'fillOpacity' => 0.02,
                        'weight' => 3.5,
                        'badgeBg' => '#f1f5f9',
                        'badgeText' => '#0f172a',
                        'parent_desc' => 'Kecamatan ' . ($village->district?->name ?? 'Mamuju Tengah'),
                    ],
                ];
            }

            // Hamlets (Dusun)
            $hamletGeoms = AdministrativeAreaGeometry::query()
                ->where('village_id', $village->id)
                ->where('area_level', 'HAMLET')
                ->where('is_current', true)
                ->with('hamlet')
                ->get();

            // Palette warna kontras dan harmonis untuk membedakan tiap Dusun
            $palette = [
                ['color' => '#059669', 'fillColor' => '#10b981', 'badgeBg' => '#d1fae5', 'badgeText' => '#065f46'], // Hijau Emerald (Dusun Topoyo/Pusat)
                ['color' => '#d97706', 'fillColor' => '#f59e0b', 'badgeBg' => '#fef3c7', 'badgeText' => '#92400e'], // Oranye Amber (Dusun Tabolang/Barat)
                ['color' => '#2563eb', 'fillColor' => '#3b82f6', 'badgeBg' => '#dbeafe', 'badgeText' => '#1e40af'], // Biru Sapphire (Dusun Bambamanurung/Timur)
                ['color' => '#7c3aed', 'fillColor' => '#8b5cf6', 'badgeBg' => '#ede9fe', 'badgeText' => '#5b21b6'], // Ungu Violet
                ['color' => '#db2777', 'fillColor' => '#ec4899', 'badgeBg' => '#fce7f3', 'badgeText' => '#9d174d'], // Merah Muda Rose
                ['color' => '#0891b2', 'fillColor' => '#06b6d4', 'badgeBg' => '#cffafe', 'badgeText' => '#155e75'], // Biru Laut Cyan
                ['color' => '#dc2626', 'fillColor' => '#ef4444', 'badgeBg' => '#fee2e2', 'badgeText' => '#991b1b'], // Merah Karmin
                ['color' => '#4f46e5', 'fillColor' => '#6366f1', 'badgeBg' => '#e0e7ff', 'badgeText' => '#3730a3'], // Indigo
            ];

            // Petakan setiap dusun (hamlet_id) ke warna unik
            $hamletColorMap = [];
            $colorIdx = 0;

            foreach ($hamletGeoms as $hg) {
                if (! $hg->geojson) {
                    continue;
                }

                $hamletId = $hg->hamlet_id ?? 0;
                if (! isset($hamletColorMap[$hamletId])) {
                    $hamletColorMap[$hamletId] = $palette[$colorIdx % count($palette)];
                    $colorIdx++;
                }

                $theme = $hamletColorMap[$hamletId];
                $name = $hg->hamlet?->name ?? 'Dusun';

                $features['boundaries'][] = [
                    'type' => 'Feature',
                    'geometry' => $hg->geojson,
                    'properties' => [
                        'type' => 'Batas Dusun',
                        'name' => $name,
                        'level' => 'HAMLET',
                        'color' => $theme['color'],
                        'fillColor' => $theme['fillColor'],
                        'fillOpacity' => 0.28,
                        'weight' => 3,
                        'dashArray' => null,
                        'badgeBg' => $theme['badgeBg'],
                        'badgeText' => $theme['badgeText'],
                        'parent_desc' => 'Desa ' . $village->name,
                    ],
                ];
            }

            // 1b. NEIGHBORHOODS LAYER (Batas RT & RW)
            $subGeoms = AdministrativeAreaGeometry::query()
                ->where('village_id', $village->id)
                ->whereIn('area_level', ['COMMUNITY', 'NEIGHBORHOOD', 'COMMUNITY_UNIT', 'NEIGHBORHOOD_UNIT'])
                ->where('is_current', true)
                ->with(['hamlet', 'communityUnit', 'neighborhoodUnit'])
                ->orderByRaw("CASE 
                    WHEN area_level IN ('COMMUNITY', 'COMMUNITY_UNIT') THEN 1 
                    ELSE 2 END")
                ->get();

            foreach ($subGeoms as $sg) {
                if (! $sg->geojson) {
                    continue;
                }

                $hamletId = $sg->hamlet_id ?? 0;
                $theme = $hamletColorMap[$hamletId] ?? ['color' => '#334155', 'fillColor' => '#64748b', 'badgeBg' => '#f1f5f9', 'badgeText' => '#334155'];

                $isRw = in_array($sg->area_level, ['COMMUNITY', 'COMMUNITY_UNIT'], true);
                $isRt = in_array($sg->area_level, ['NEIGHBORHOOD', 'NEIGHBORHOOD_UNIT'], true);

                if ($isRt) {
                    $rtNum = $sg->neighborhoodUnit?->rt ?? '001';
                    $rwNum = $sg->neighborhoodUnit?->communityUnit?->number ?? ($sg->neighborhoodUnit?->rw ?? '001');
                    $hName = $sg->hamlet?->name ?? 'Dusun';
                    $name = "RT {$rtNum} / RW {$rwNum} · {$hName}";
                    $typeLabel = "Batas RT {$rtNum}";
                    $shortLabel = "RT " . ltrim($rtNum, '0');
                    $parentDesc = "Wilayah RW {$rwNum}, {$hName}";
                    $strokeColor = '#0f172a';
                    $fillColor = '#ffffff';
                    $fillOpacity = 0.08;
                    $weight = 2;
                    $dashArray = '4, 4';
                    $badgeBg = '#dcfce7';
                    $badgeText = '#166534';
                } else {
                    $rwNum = $sg->communityUnit?->number ?? '001';
                    $hName = $sg->hamlet?->name ?? 'Dusun';
                    $name = "RW {$rwNum} · {$hName}";
                    $typeLabel = "Batas RW {$rwNum}";
                    $shortLabel = "RW " . ltrim($rwNum, '0');
                    $parentDesc = "Wilayah {$hName}";
                    $strokeColor = $theme['color'];
                    $fillColor = 'transparent';
                    $fillOpacity = 0;
                    $weight = 2.2;
                    $dashArray = '6, 4';
                    $badgeBg = '#e0e7ff';
                    $badgeText = '#3730a3';
                }

                $features['neighborhoods'][] = [
                    'type' => 'Feature',
                    'geometry' => $sg->geojson,
                    'properties' => [
                        'type' => $typeLabel,
                        'name' => $name,
                        'short_label' => $shortLabel,
                        'level' => $sg->area_level,
                        'color' => $strokeColor,
                        'fillColor' => $fillColor,
                        'fillOpacity' => $fillOpacity,
                        'weight' => $weight,
                        'dashArray' => $dashArray,
                        'badgeBg' => $badgeBg,
                        'badgeText' => $badgeText,
                        'parent_desc' => $parentDesc,
                    ],
                ];
            }
        }

        // 2. PARCELS LAYER (Persil Tanah)
        $parcels = VillageLandParcelGeometry::query()
            ->where('is_current', true)
            ->whereIn('village_id', $villageIds)
            ->with('parcel')
            ->limit(800)
            ->get();

        foreach ($parcels as $p) {
            if ($p->geojson && $p->parcel) {
                $isDisputed = $p->parcel->status === 'DISPUTED' || $p->parcel->issue_status === 'DISPUTED';
                $isCertified = in_array($p->parcel->certification_status, ['CERTIFIED', 'SHM', 'HGB'], true);

                $color = $isDisputed ? '#e11d48' : ($isCertified ? '#059669' : '#2563eb');
                $fillColor = $isDisputed ? '#f43f5e' : ($isCertified ? '#10b981' : '#3b82f6');

                $features['parcels'][] = [
                    'type' => 'Feature',
                    'geometry' => $p->geojson,
                    'properties' => [
                        'type' => 'PERSIL',
                        'parcel_number' => $p->parcel->parcel_number,
                        'owner_name' => $p->parcel->owner_name ?: 'Warga Desa',
                        'area_sqm' => number_format((float) ($p->calculated_area_sqm ?: $p->parcel->total_area_sqm), 1, ',', '.').' m²',
                        'status' => $p->parcel->status,
                        'is_disputed' => $isDisputed,
                        'is_certified' => $isCertified,
                        'color' => $color,
                        'fillColor' => $fillColor,
                        'fillOpacity' => 0.28,
                        'weight' => 2,
                    ],
                ];
            }
        }

        // 3. TAX OBJECTS LAYER (Pajak PBB-P2)
        $taxObjects = VillageTaxObject::query()
            ->whereIn('village_id', $villageIds)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with('classification')
            ->limit(600)
            ->get();

        foreach ($taxObjects as $obj) {
            $isPaid = $obj->verification_status === 'VERIFIED';
            $features['tax'][] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $obj->longitude, (float) $obj->latitude],
                ],
                'properties' => [
                    'type' => 'PAJAK',
                    'nop' => $obj->object_number ?: 'NOP-'.$obj->id,
                    'name' => $obj->name,
                    'owner' => $obj->owner_name ?? 'Wajib Pajak',
                    'classification' => $obj->classification?->name ?? 'PBB-P2',
                    'status' => $obj->verification_status,
                    'is_paid' => $isPaid,
                    'color' => $isPaid ? '#059669' : '#e11d48',
                ],
            ];
        }

        // 4A. AGRICULTURE LAYER (Pertanian)
        $irrigationLabels = [
            'IRRIGATED' => 'Irigasi',
            'RAINFED' => 'Tadah Hujan',
            'PUMP' => 'Pompa',
            'TIDAL' => 'Pasang Surut',
            'OTHER' => 'Lainnya',
        ];
        $agri = AgricultureLand::query()
            ->with('group:id,name')
            ->whereIn('village_id', $villageIds)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->limit(200)
            ->get();
        foreach ($agri as $item) {
            $areaHa = (float) $item->area_sqm > 0
                ? number_format((float) $item->area_sqm / 10000, 2, ',', '.').' Ha'
                : null;
            $subtitleParts = array_filter([
                $item->group?->name ? 'Poktan: '.$item->group->name : null,
                $item->soil_type ? 'Lahan: '.$item->soil_type : null,
                $item->irrigation_type ? 'Irigasi: '.($irrigationLabels[$item->irrigation_type] ?? $item->irrigation_type) : null,
                $areaHa ? 'Luas: '.$areaHa : null,
            ]);
            $features['agriculture'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $item->longitude, (float) $item->latitude]],
                'properties' => [
                    'type' => 'PERTANIAN',
                    'title' => $item->name ?: 'Lahan Pertanian',
                    'subtitle' => implode(' · ', $subtitleParts) ?: 'Lahan Pertanian Desa',
                    'icon' => 'leaf',
                    'color' => '#16a34a',
                ],
            ];
        }

        // 4B. FISHERY LAYER (Perikanan)
        $fisheryTypeLabels = [
            'POND' => 'Tambak',
            'TANK' => 'Kolam',
            'CAGE' => 'Keramba',
            'BRACKISH_POND' => 'Tambak',
            'FLOATING_NET' => 'Keramba Jaring Apung',
            'HATCHERY' => 'Pembenihan / Hatchery',
            'LANDING_SITE' => 'Tempat Pendaratan Ikan',
            'COLD_STORAGE' => 'Cold Storage',
            'PROCESSING_UNIT' => 'Unit Pengolahan Ikan',
        ];
        $fishery = FisheryFacility::query()
            ->with('hamlet:id,name')
            ->whereIn('village_id', $villageIds)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->limit(200)
            ->get();
        foreach ($fishery as $item) {
            $typeLabel = $fisheryTypeLabels[$item->type] ?? ($item->type ?: 'Tambak / Kolam');
            $subtitleParts = array_filter([
                $typeLabel,
                $item->hamlet?->name ? 'Dusun '.$item->hamlet->name : null,
                (float) $item->area_sqm > 0 ? number_format((float) $item->area_sqm, 0, ',', '.').' m²' : null,
                (float) $item->capacity > 0 ? 'Kapasitas '.number_format((float) $item->capacity, 0, ',', '.').' kg' : null,
            ]);
            $features['fishery'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $item->longitude, (float) $item->latitude]],
                'properties' => [
                    'type' => 'PERIKANAN',
                    'title' => $item->name ?: 'Fasilitas Perikanan',
                    'subtitle' => implode(' · ', $subtitleParts),
                    'icon' => 'fish',
                    'color' => '#0891b2',
                ],
            ];
        }

        // 4C. UMKM LAYER (UMKM Desa)
        $umkm = UmkmBusiness::query()
            ->with('category:id,name')
            ->whereIn('village_id', $villageIds)
            ->where('operational_status', 'ACTIVE')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->limit(300)
            ->get();
        $umkmScaleLabels = ['MICRO' => 'Mikro', 'SMALL' => 'Kecil', 'MEDIUM' => 'Menengah'];
        foreach ($umkm as $item) {
            $features['umkm'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $item->longitude, (float) $item->latitude]],
                'properties' => [
                    'type' => 'UMKM',
                    'title' => $item->name ?: 'Usaha Warga',
                    'subtitle' => ($item->category?->name ?? 'UMKM').' · Skala '.($umkmScaleLabels[$item->scale] ?? $item->scale).($item->operating_hours ? ' · '.$item->operating_hours : ''),
                    'tagline' => $item->tagline,
                    'whatsapp' => $item->whatsappUrl(),
                    'icon' => 'store',
                    'color' => '#f59e0b',
                ],
            ];
        }

        // 4D. TOURISM LAYER (Pariwisata Desa)
        $tourism = TourismDestination::query()
            ->with('category:id,name')
            ->whereIn('village_id', $villageIds)
            ->where('operational_status', 'ACTIVE')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->limit(100)
            ->get();
        foreach ($tourism as $item) {
            $subtitleParts = array_filter([
                $item->category?->name ?? 'Wisata Desa',
                'Tiket: '.$item->formattedTicketPrice(),
                $item->operating_hours ?: null,
            ]);
            $features['tourism'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $item->longitude, (float) $item->latitude]],
                'properties' => [
                    'type' => 'WISATA',
                    'title' => $item->name ?: 'Destinasi Wisata',
                    'subtitle' => implode(' · ', $subtitleParts),
                    'tagline' => $item->tagline,
                    'whatsapp' => $item->whatsappUrl(),
                    'icon' => 'star',
                    'color' => '#9333ea',
                ],
            ];
        }

        // 5. HEALTH & STUNTING LAYER
        $healthFacilities = HealthFacility::query()
            ->whereIn('village_id', $villageIds)
            ->where('is_active', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        foreach ($healthFacilities as $hf) {
            $resourceSummary = $hf->resourceSummary();
            $subtitleParts = array_filter([
                $hf->typeLabel(),
                $hf->has_igd ? 'IGD 24 Jam' : null,
                $hf->bpjs_partner ? 'BPJS' : null,
                $resourceSummary !== '' ? $resourceSummary : null,
                $hf->operating_hours ?: null,
            ]);
            $features['health'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $hf->longitude, (float) $hf->latitude]],
                'properties' => [
                    'type' => $hf->typeLabel(),
                    'title' => $hf->name,
                    'subtitle' => implode(' · ', $subtitleParts),
                    'address' => $hf->address,
                    'phone' => $hf->phone,
                    'icon' => 'heart',
                    'color' => '#db2777',
                ],
            ];
        }

        $actor = auth()->user();
        if ($actor && $actor->hasPermission('stunting.map_individual') && $actor->hasPermission('stunting.individual')) {
            $stuntingEnrollments = app(\App\Support\StuntingScope::class)
                ->apply($actor, \App\Models\StuntingEnrollment::query())
                ->whereIn('village_id', $villageIds)
                ->whereNull('ends_at')
                ->with(['subject.resident', 'subject.birth', 'posyandu'])
                ->limit(150)
                ->get();

            $cardIds = $stuntingEnrollments->pluck('family_card_id')->filter()->unique()->all();
            $consentedLocations = $cardIds !== []
                ? FamilyCardLocation::query()
                    ->whereIn('family_card_id', $cardIds)
                    ->where('is_current', true)
                    ->whereNotNull('privacy_consent_reference')
                    ->get()
                    ->keyBy('family_card_id')
                : collect();

            foreach ($stuntingEnrollments as $enrollment) {
                $loc = $consentedLocations->get($enrollment->family_card_id);
                if (! $loc) {
                    continue;
                }
                $latestMeasurement = $enrollment->records()
                    ->where('kind', 'MEASUREMENT')
                    ->where('status', 'VALIDATED')
                    ->whereDoesntHave('replacement')
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->first();

                $hfaClass = $latestMeasurement?->payload['assessment']['classifications']['hfa'] ?? 'UNAVAILABLE';
                $statusLabel = \App\Support\StuntingCatalog::CLASSES[$hfaClass] ?? 'Belum dinilai';
                $isStunted = in_array($hfaClass, ['STUNTED', 'SEVERELY_STUNTED'], true);

                $features['health'][] = [
                    'type' => 'Feature',
                    'geometry' => ['type' => 'Point', 'coordinates' => [(float) $loc->longitude, (float) $loc->latitude]],
                    'properties' => [
                        'type' => $enrollment->subject?->kind === 'PREGNANCY' ? 'IBU HAMIL' : 'STUNTING',
                        'title' => 'Sasaran Stunting: '.($enrollment->subject?->name() ?? 'Balita/Ibu Hamil'),
                        'subtitle' => ($enrollment->posyandu?->name ? $enrollment->posyandu->name.' · ' : '').'Status Gizi: '.$statusLabel,
                        'icon' => 'spark',
                        'color' => $isStunted ? '#dc2626' : '#db2777',
                    ],
                ];
            }
        }

        // 6. COMPLAINTS LAYER
        $complaints = Complaint::query()
            ->whereIn('village_id', $villageIds)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'REOPENED'])
            ->with('category:id,name')
            ->limit(150)
            ->get();

        foreach ($complaints as $c) {
            $isEmergency = $c->urgency === 'EMERGENCY' || $c->priority === 'EMERGENCY' || $c->is_sla_breached;
            $features['complaints'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $c->longitude, (float) $c->latitude]],
                'properties' => [
                    'type' => 'PENGADUAN',
                    'ticket' => $c->ticket_number,
                    'title' => $c->title,
                    'subtitle' => trim(($c->ticket_number ? $c->ticket_number.' · ' : '').($c->category?->name ?? 'Pengaduan Warga')),
                    'urgency' => $isEmergency ? 'DARURAT' : '',
                    'priority' => $c->priority,
                    'is_emergency' => $isEmergency,
                    'color' => '#e11d48',
                ],
            ];
        }

        // 7. FAMILIES LAYER
        $families = FamilyCardLocation::query()
            ->where('is_current', true)
            ->whereHas('familyCard', fn ($q) => $q->whereIn('village_id', $villageIds))
            ->with([
                'familyCard' => fn ($q) => $q->withCount('members')->with(['head:id,full_name', 'hamlet:id,name']),
            ])
            ->limit(600)
            ->get();

        foreach ($families as $f) {
            $headName = $f->familyCard?->head?->full_name ?: 'Kepala Keluarga Belum Ditetapkan';
            $maskedKk = SensitiveData::maskIdentifier($f->familyCard?->number);
            $memberCount = (int) ($f->familyCard?->members_count ?? 0);
            $address = trim(implode(' · ', array_filter([
                $f->familyCard?->hamlet?->name,
                $f->familyCard?->address,
            ])));

            $features['families'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $f->longitude, (float) $f->latitude]],
                'properties' => [
                    'type' => 'KK',
                    'title' => $headName,
                    'head_name' => $headName,
                    'kk_number' => $maskedKk,
                    'member_count' => $memberCount,
                    'address' => $address ?: '-',
                    'subtitle' => 'No. KK '.$maskedKk.($memberCount > 0 ? ' · '.$memberCount.' jiwa' : ''),
                    'color' => '#0d9488',
                ],
            ];
        }

        // 8. FACILITIES LAYER (Kantor Desa dari Profil Desa aktif)
        $officeProfiles = VillageProfileVersion::query()
            ->with('village:id,name')
            ->whereIn('village_id', $villageIds)
            ->where('is_current', true)
            ->whereNotNull('office_latitude')
            ->whereNotNull('office_longitude')
            ->get();

        $plottedVillageIds = [];
        foreach ($officeProfiles as $profile) {
            $villageName = $profile->village?->name ?? 'Desa';
            $plottedVillageIds[] = $profile->village_id;
            $features['facilities'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $profile->office_longitude, (float) $profile->office_latitude]],
                'properties' => [
                    'type' => 'KANTOR_DESA',
                    'title' => 'Kantor Desa '.$villageName,
                    'subtitle' => $profile->office_address ?: 'Pusat Pemerintahan & Pelayanan Desa',
                    'color' => '#047857',
                    'icon' => 'building',
                ],
            ];
        }

        if ($village && ! in_array($village->id, $plottedVillageIds, true) && $village->latitude && $village->longitude) {
            $features['facilities'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $village->longitude, (float) $village->latitude]],
                'properties' => [
                    'type' => 'KANTOR_DESA',
                    'title' => 'Kantor Desa '.$village->name,
                    'subtitle' => 'Pusat Pemerintahan & Pelayanan Desa',
                    'color' => '#047857',
                    'icon' => 'building',
                ],
            ];
        }

        // 8B. SARANA & PRASARANA DESA (Peribadatan, Olahraga, Pemerintahan, Utilitas)
        $infrastructures = VillageInfrastructure::query()
            ->whereIn('village_id', $villageIds)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        foreach ($infrastructures as $infra) {
            $subtitleParts = array_filter([
                $infra->facility_type ?: $infra->sub_category,
                $infra->religion_type ? 'Agama '.$infra->religion_type : null,
                $infra->leader_name ? trim(($infra->leader_role ? $infra->leader_role.': ' : '').$infra->leader_name) : null,
                $infra->manager_name ? 'Pengelola: '.$infra->manager_name : null,
            ]);

            $features['facilities'][] = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [(float) $infra->longitude, (float) $infra->latitude]],
                'properties' => [
                    'type' => 'PRASARANA',
                    'title' => $infra->name,
                    'subtitle' => implode(' • ', $subtitleParts) ?: $infra->sub_category,
                    'color' => $infra->sub_category === 'Prasarana Peribadatan' ? '#4f46e5' : ($infra->sub_category === 'Prasarana Olahraga' ? '#0284c7' : '#047857'),
                    'icon' => 'building',
                ],
            ];
        }

        return $features;
    }

    private function compileStats($villageIds): array
    {
        $parcelCount = VillageLandParcel::query()->whereIn('village_id', $villageIds)->count();
        $disputeCount = VillageLandParcel::query()->whereIn('village_id', $villageIds)->where('status', 'DISPUTED')->count();
        $taxCount = VillageTaxObject::query()->whereIn('village_id', $villageIds)->count();
        $familyCount = FamilyCardLocation::query()->where('is_current', true)->whereHas('familyCard', fn ($q) => $q->whereIn('village_id', $villageIds))->count();
        $umkmCount = UmkmBusiness::query()->whereIn('village_id', $villageIds)->count();
        $agriAreaSqm = (float) AgricultureLand::query()->whereIn('village_id', $villageIds)->sum('area_sqm');

        return [
            'total_parcels' => $parcelCount,
            'disputed_parcels' => $disputeCount,
            'tax_objects' => $taxCount,
            'family_locations' => $familyCount,
            'umkm_count' => $umkmCount,
            'agri_area_ha' => round($agriAreaSqm / 10000, 1),
        ];
    }

    private function defaultVillageId(): ?int
    {
        $user = $this->user();
        if ($user->scope_type === 'village' && $user->scope_id) {
            return (int) $user->scope_id;
        }

        return $this->allowedVillages()->value('id');
    }

    private function allowedVillages(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id');
    }

    private function canSelectDistrict(): bool
    {
        return $this->user()->hasActiveRole('super_admin') || $this->user()->scope_type === 'regency';
    }

    private function canSelectVillage(): bool
    {
        return $this->user()->hasActiveRole('super_admin') || in_array($this->user()->scope_type, ['district', 'regency'], true);
    }

    private function authorizeView(): void
    {
        $user = $this->user();
        abort_unless(
            $user->hasPermission('gis_wilayah.view')
            || $user->hasPermission('gis_penduduk.view')
            || $user->hasPermission('tanah_di_desa.view')
            || $user->hasPermission('master_data.view')
            || $user->hasActiveRole('super_admin')
            || in_array($user->scope_type, ['village', 'district', 'regency'], true),
            403
        );
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && ! $user->isCitizen(), 403);

        return $user;
    }
}
