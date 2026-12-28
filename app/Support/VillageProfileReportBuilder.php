<?php

namespace App\Support;

use App\Models\AgricultureCultivation;
use App\Models\AgricultureFarmer;
use App\Models\AgricultureHarvest;
use App\Models\AgricultureLand;
use App\Models\Bumdes;
use App\Models\CommunityUnit;
use App\Models\Complaint;
use App\Models\DocumentApplication;
use App\Models\FamilyCard;
use App\Models\FamilyPlanningRecord;
use App\Models\FamilySocioeconomicProfile;
use App\Models\FisheryActor;
use App\Models\FisheryCaptureRecord;
use App\Models\FisheryCultureHarvest;
use App\Models\FisheryFacility;
use App\Models\FisheryVessel;
use App\Models\Hamlet;
use App\Models\HealthFacility;
use App\Models\HealthProgram;
use App\Models\IncomingLetter;
use App\Models\NeighborhoodUnit;
use App\Models\OutgoingLetter;
use App\Models\OutOfSchoolChild;
use App\Models\Resident;
use App\Models\SocialAssistanceDistribution;
use App\Models\SocialAssistanceProgram;
use App\Models\SpecialPopulationRecord;
use App\Models\StuntingRecord;
use App\Models\TourismAttraction;
use App\Models\TourismDestination;
use App\Models\UmkmBusiness;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageBudget;
use App\Models\VillageCashAccount;
use App\Models\VillageCashLand;
use App\Models\VillageEducationInstitution;
use App\Models\VillageFinanceTransaction;
use App\Models\VillageHeadDecision;
use App\Models\VillageInfrastructure;
use App\Models\VillageInventory;
use App\Models\VillageLandDispute;
use App\Models\VillageLandParcel;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageOrganization;
use App\Models\VillageProdeskelEntry;
use App\Models\VillageRegisterEntry;
use App\Models\VillageRegulation;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenuePayment;
use App\Models\VillageTaxObject;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun data laporan lengkap Profil Desa & Kelurahan (mengacu pada cakupan data Prodeskel)
 * langsung dari seluruh modul basis data operasional desa.
 */
class VillageProfileReportBuilder
{
    public function build(Village $village): array
    {
        $villageId = $village->id;
        $profile = $village->currentProfile;
        $year = (int) now()->year;

        $logoDataUri = VillageLetterPresentation::image($profile?->logo_path, 'public')
            ?: VillageLetterPresentation::image($profile?->logo_path, 'local');

        if (! $logoDataUri && is_file(public_path('images/logo_mateng.png'))) {
            $logoDataUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path('images/logo_mateng.png')));
        }

        $head = VillageOfficerIdentity::forRole($villageId, 'kepala_desa');
        $secretary = VillageOfficerIdentity::forRole($villageId, 'sekretaris_desa');

        return [
            'year' => $year,
            'generated_at' => now(),
            'logo_data_uri' => $logoDataUri,
            'head' => $head,
            'secretary' => $secretary,
            'territory' => $this->territory($village, $profile?->area_size, $profile?->area_unit),
            'land' => $this->land($villageId),
            'agriculture' => $this->agriculture($villageId),
            'fishery' => $this->fishery($villageId),
            'demographics' => $this->demographics($villageId, $profile?->area_size, $profile?->area_unit),
            'governance' => $this->governance($villageId),
            'economy' => $this->economy($villageId),
            'infrastructure' => $this->infrastructure($villageId),
            'finance' => $this->finance($villageId, $year),
            'administration' => $this->administration($villageId, $year),
            'welfare' => $this->welfare($villageId),
            'prodeskel_extra' => VillageProdeskelEntry::where('village_id', $villageId)->where('year', $year)->first()?->payload ?? [],
        ];
    }

    private function territory(Village $village, mixed $areaSize, ?string $areaUnit): array
    {
        $hamlets = Hamlet::where('village_id', $village->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $hamletIds = $hamlets->pluck('id');

        $rwByHamlet = $hamletIds->isNotEmpty()
            ? CommunityUnit::whereIn('hamlet_id', $hamletIds)->where('is_active', true)->selectRaw('hamlet_id, COUNT(*) as total')->groupBy('hamlet_id')->pluck('total', 'hamlet_id')
            : collect();
        $rtByHamlet = $hamletIds->isNotEmpty()
            ? NeighborhoodUnit::whereIn('hamlet_id', $hamletIds)->where('is_active', true)->selectRaw('hamlet_id, COUNT(*) as total')->groupBy('hamlet_id')->pluck('total', 'hamlet_id')
            : collect();

        return [
            'hamlet_count' => $hamlets->count(),
            'rw_count' => (int) $rwByHamlet->sum(),
            'rt_count' => (int) $rtByHamlet->sum(),
            'hamlets' => $hamlets->pluck('name')->all(),
            'hamlet_rows' => $hamlets->map(fn ($h) => [
                'name' => $h->name,
                'rw_count' => (int) ($rwByHamlet[$h->id] ?? 0),
                'rt_count' => (int) ($rtByHamlet[$h->id] ?? 0),
            ])->all(),
            'area_km2' => $this->areaInKm2($areaSize, $areaUnit),
        ];
    }

    private function land(int $villageId): array
    {
        $parcels = VillageLandParcel::where('village_id', $villageId);
        $byOwner = (clone $parcels)
            ->selectRaw('owner_type, COUNT(*) as total, COALESCE(SUM(total_area_sqm), 0) as area_sqm')
            ->groupBy('owner_type')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->owner_type => [
                'count' => (int) $row->total,
                'area_ha' => round(((float) $row->area_sqm) / 10000, 4),
            ]])
            ->all();

        $byCert = (clone $parcels)
            ->selectRaw('COALESCE(certification_status, "BELUM_TERDATA") as status, COUNT(*) as total, COALESCE(SUM(total_area_sqm), 0) as area_sqm')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->status => [
                'count' => (int) $row->total,
                'area_ha' => round(((float) $row->area_sqm) / 10000, 4),
            ]])
            ->all();

        $cashLands = VillageCashLand::where('village_id', $villageId)->get();
        $disputesOpen = VillageLandDispute::where('village_id', $villageId)->whereNotIn('status', ['CLOSED', 'RESOLVED', 'SELESAI'])->count();
        $disputesTotal = VillageLandDispute::where('village_id', $villageId)->count();

        return [
            'total_parcels' => (clone $parcels)->count(),
            'total_area_ha' => round(((float) (clone $parcels)->sum('total_area_sqm')) / 10000, 4),
            'by_owner' => $byOwner,
            'by_certification' => $byCert,
            'cash_land' => [
                'count' => $cashLands->count(),
                'total_ha' => round(((float) $cashLands->sum('area_sqm')) / 10000, 4),
                'rice_field_ha' => round(((float) $cashLands->sum('rice_field_sqm')) / 10000, 4),
                'dry_field_ha' => round(((float) $cashLands->sum('dry_field_sqm')) / 10000, 4),
                'garden_ha' => round(((float) $cashLands->sum('garden_sqm')) / 10000, 4),
                'pond_ha' => round(((float) $cashLands->sum('pond_sqm')) / 10000, 4),
                'dry_land_ha' => round(((float) $cashLands->sum('dry_land_sqm')) / 10000, 4),
            ],
            'cash_land_rows' => $cashLands->map(fn ($c) => [
                'origin' => $c->origin_type ?: '—',
                'document' => trim(($c->document_type ?: '').' '.($c->document_number ?: '')) ?: '—',
                'land_use' => $c->land_use ?: ($c->land_use_other ?: '—'),
                'area_ha' => round(((float) $c->area_sqm) / 10000, 4),
            ])->all(),
            'disputes_total' => $disputesTotal,
            'disputes_open' => $disputesOpen,
        ];
    }

    private function agriculture(int $villageId): array
    {
        $farmersCount = AgricultureFarmer::where('village_id', $villageId)->where('is_active', true)->count();
        $lands = AgricultureLand::where('village_id', $villageId)->get(['id', 'name', 'area_sqm', 'soil_type', 'irrigation_type']);
        $landAreaHa = round(((float) $lands->sum('area_sqm')) / 10000, 2);

        $cultivationIds = AgricultureCultivation::whereIn('agriculture_land_id', $lands->pluck('id'))->pluck('id');
        $harvests = AgricultureHarvest::query()
            ->join('agriculture_cultivations', 'agriculture_cultivations.id', '=', 'agriculture_harvests.agriculture_cultivation_id')
            ->join('agriculture_commodities', 'agriculture_commodities.id', '=', 'agriculture_cultivations.agriculture_commodity_id')
            ->whereIn('agriculture_cultivations.id', $cultivationIds)
            ->selectRaw('agriculture_commodities.name as commodity, agriculture_harvests.unit, COALESCE(SUM(agriculture_harvests.quantity), 0) as total_qty')
            ->groupBy('agriculture_commodities.name', 'agriculture_harvests.unit')
            ->orderByDesc('total_qty')
            ->get();

        return [
            'farmers_count' => $farmersCount,
            'lands_count' => $lands->count(),
            'land_area_ha' => $landAreaHa,
            'by_irrigation' => $lands->groupBy(fn ($l) => $l->irrigation_type ?: 'Belum Diisi')
                ->map(fn ($grp) => ['count' => $grp->count(), 'area_ha' => round(((float) $grp->sum('area_sqm')) / 10000, 2)])
                ->all(),
            'cultivations_count' => $cultivationIds->count(),
            'harvests' => $harvests->map(fn ($r) => [
                'commodity' => $r->commodity,
                'quantity' => (float) $r->total_qty,
                'unit' => $r->unit ?: 'kg',
            ])->all(),
        ];
    }

    private function fishery(int $villageId): array
    {
        $actorsCount = FisheryActor::where('village_id', $villageId)->where('is_active', true)->count();
        $vessels = FisheryVessel::where('village_id', $villageId)->get(['name', 'type', 'gross_tonnage', 'status']);
        $facilities = FisheryFacility::where('village_id', $villageId)->get(['name', 'type', 'area_sqm', 'capacity', 'status']);

        $captureKg = (float) FisheryCaptureRecord::query()
            ->join('fishery_capture_trips', 'fishery_capture_trips.id', '=', 'fishery_capture_records.fishery_capture_trip_id')
            ->where('fishery_capture_trips.village_id', $villageId)
            ->sum('fishery_capture_records.quantity_kg');

        $cultureKg = (float) FisheryCultureHarvest::query()
            ->join('fishery_culture_cycles', 'fishery_culture_cycles.id', '=', 'fishery_culture_harvests.fishery_culture_cycle_id')
            ->where('fishery_culture_cycles.village_id', $villageId)
            ->sum('fishery_culture_harvests.quantity_kg');

        return [
            'actors_count' => $actorsCount,
            'vessels_count' => $vessels->count(),
            'vessels' => $vessels->map(fn ($v) => [
                'name' => $v->name,
                'type' => $v->type ?: '—',
                'gt' => $v->gross_tonnage,
                'status' => $v->status ?: '—',
            ])->all(),
            'facilities_count' => $facilities->count(),
            'facilities' => $facilities->map(fn ($f) => [
                'name' => $f->name,
                'type' => $f->type ?: '—',
                'area_sqm' => (float) ($f->area_sqm ?? 0),
                'status' => $f->status ?: '—',
            ])->all(),
            'capture_kg' => round($captureKg, 2),
            'culture_kg' => round($cultureKg, 2),
        ];
    }

    private function demographics(int $villageId, mixed $areaSize, ?string $areaUnit): array
    {
        $residents = Resident::where('village_id', $villageId)
            ->where(fn ($q) => $q->whereNull('life_status')->orWhere('life_status', '!=', 'DECEASED'))
            ->get([
                'id', 'gender', 'birth_date', 'religion', 'marital_status', 'occupation',
                'education', 'citizenship', 'has_disability', 'blood_type', 'resident_status',
                'employment_status', 'bpjs_status', 'literacy_code',
            ]);

        $isFemale = fn (?string $gender): bool => in_array(strtoupper(trim((string) $gender)), ['P', 'FEMALE', 'PEREMPUAN'], true);

        $female = $residents->filter(fn ($r) => $isFemale($r->gender))->count();
        $male = $residents->count() - $female;
        $total = $residents->count();
        $kkCount = FamilyCard::where('village_id', $villageId)->count();
        $areaKm2 = $this->areaInKm2($areaSize, $areaUnit);

        $ageBrackets = [
            '0–4 Tahun' => ['L' => 0, 'P' => 0],
            '5–9 Tahun' => ['L' => 0, 'P' => 0],
            '10–14 Tahun' => ['L' => 0, 'P' => 0],
            '15–19 Tahun' => ['L' => 0, 'P' => 0],
            '20–24 Tahun' => ['L' => 0, 'P' => 0],
            '25–29 Tahun' => ['L' => 0, 'P' => 0],
            '30–34 Tahun' => ['L' => 0, 'P' => 0],
            '35–39 Tahun' => ['L' => 0, 'P' => 0],
            '40–44 Tahun' => ['L' => 0, 'P' => 0],
            '45–49 Tahun' => ['L' => 0, 'P' => 0],
            '50–54 Tahun' => ['L' => 0, 'P' => 0],
            '55–59 Tahun' => ['L' => 0, 'P' => 0],
            '60–64 Tahun' => ['L' => 0, 'P' => 0],
            '65–69 Tahun' => ['L' => 0, 'P' => 0],
            '70–74 Tahun' => ['L' => 0, 'P' => 0],
            '75+ Tahun' => ['L' => 0, 'P' => 0],
        ];

        $now = Carbon::now();
        foreach ($residents as $r) {
            if (! $r->birth_date) {
                continue;
            }
            $age = (int) Carbon::parse($r->birth_date)->diffInYears($now);
            $g = $isFemale($r->gender) ? 'P' : 'L';
            $key = match (true) {
                $age <= 4 => '0–4 Tahun',
                $age <= 9 => '5–9 Tahun',
                $age <= 14 => '10–14 Tahun',
                $age <= 19 => '15–19 Tahun',
                $age <= 24 => '20–24 Tahun',
                $age <= 29 => '25–29 Tahun',
                $age <= 34 => '30–34 Tahun',
                $age <= 39 => '35–39 Tahun',
                $age <= 44 => '40–44 Tahun',
                $age <= 49 => '45–49 Tahun',
                $age <= 54 => '50–54 Tahun',
                $age <= 59 => '55–59 Tahun',
                $age <= 64 => '60–64 Tahun',
                $age <= 69 => '65–69 Tahun',
                $age <= 74 => '70–74 Tahun',
                default => '75+ Tahun',
            };
            $ageBrackets[$key][$g]++;
        }

        $groupGender = function (string $field, string $fallback = 'Tidak Tercatat') use ($residents, $isFemale): array {
            $rows = [];
            foreach ($residents as $r) {
                $label = trim((string) ($r->{$field} ?? '')) ?: $fallback;
                $rows[$label] ??= ['label' => $label, 'L' => 0, 'P' => 0, 'total' => 0];
                $g = $isFemale($r->gender) ? 'P' : 'L';
                $rows[$label][$g]++;
                $rows[$label]['total']++;
            }
            uasort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

            return array_values($rows);
        };

        $specialByCategory = SpecialPopulationRecord::whereIn('resident_id', $residents->pluck('id'))
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        return [
            'male' => $male,
            'female' => $female,
            'total' => $total,
            'kk_count' => $kkCount,
            'density_per_km2' => $areaKm2 > 0 ? round($total / $areaKm2, 2) : null,
            'disability_count' => $residents->where('has_disability', true)->count(),
            'special_population_count' => array_sum($specialByCategory),
            'special_by_category' => $specialByCategory,
            'age_brackets' => $ageBrackets,
            'by_education' => $groupGender('education', 'Belum/Tidak Sekolah'),
            'by_occupation' => $groupGender('occupation', 'Belum/Tidak Bekerja'),
            'by_religion' => $groupGender('religion'),
            'by_citizenship' => $groupGender('citizenship', 'WNI'),
            'by_marital_status' => $groupGender('marital_status'),
            'by_blood_type' => $groupGender('blood_type', 'Belum Diketahui'),
            'by_resident_status' => $groupGender('resident_status', 'Tetap'),
            'by_employment_status' => $groupGender('employment_status', 'Belum Tercatat'),
            'by_bpjs_status' => $groupGender('bpjs_status', 'Belum Tercatat'),
        ];
    }

    private function governance(int $villageId): array
    {
        $officials = VillageOfficialAssignment::with('position:id,code,name')
            ->where('village_id', $villageId)
            ->where('status', 'ACTIVE')
            ->orderBy('position_id')
            ->get();

        $bpd = $officials->filter(function ($item) {
            $code = strtolower((string) ($item->position?->code ?? ''));
            $name = strtolower((string) ($item->position_name ?: $item->position?->name ?? ''));

            return str_contains($code, 'bpd') || str_contains($name, 'bpd');
        })->values();

        $pemdes = $officials->reject(fn ($item) => $bpd->contains('id', $item->id))->values();

        $organizations = VillageOrganization::where('village_id', $villageId)
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get(['name', 'type', 'legal_basis_number']);

        $formatPeriod = static function ($o): string {
            $start = $o->started_at ? Carbon::parse($o->started_at)->format('d/m/Y') : '—';
            $end = $o->ended_at ? Carbon::parse($o->ended_at)->format('d/m/Y') : 'Aktif';

            return $start === '—' && $end === 'Aktif' ? 'Aktif' : "{$start} – {$end}";
        };

        $bpdFemaleCount = $bpd->filter(fn ($o) => strtoupper((string) $o->gender) === 'FEMALE' || strtoupper((string) $o->gender) === 'P')->count();
        $bpdTotal = $bpd->count();

        return [
            'pemdes_count' => $pemdes->count(),
            'pemdes' => $pemdes->map(fn ($o) => [
                'name' => $o->official_name,
                'position' => $o->position_name ?: ($o->position?->name ?? 'Perangkat Desa'),
                'identifier' => $o->nip ?: ($o->niap ?: '—'),
                'education' => VillageOfficialAssignment::EDUCATIONS[$o->last_education] ?? ($o->last_education ?: '—'),
                'appointment_type' => VillageOfficialAssignment::APPOINTMENT_TYPES[$o->appointment_type] ?? ($o->appointment_type ?: 'Definitif'),
                'period' => $formatPeriod($o),
            ])->all(),
            'bpd_count' => $bpdTotal,
            'bpd_female_count' => $bpdFemaleCount,
            'bpd_female_percentage' => $bpdTotal > 0 ? round(($bpdFemaleCount / $bpdTotal) * 100, 1) : 0.0,
            'bpd' => $bpd->map(fn ($o) => [
                'name' => $o->official_name,
                'position' => $o->position_name ?: ($o->position?->name ?? 'Anggota BPD'),
                'gender' => match (strtoupper((string) $o->gender)) {
                    'MALE', 'L' => 'L',
                    'FEMALE', 'P' => 'P',
                    default => '—',
                },
                'education' => VillageOfficialAssignment::EDUCATIONS[$o->last_education] ?? ($o->last_education ?: '—'),
                'period' => $formatPeriod($o),
            ])->all(),
            'organizations_count' => $organizations->count(),
            'organizations' => $organizations->map(fn ($org) => [
                'name' => $org->name,
                'type' => $org->type ?: 'Lembaga Desa',
                'legal_basis' => $org->legal_basis_number ?: '—',
            ])->all(),
        ];
    }

    private function economy(int $villageId): array
    {
        $bumdes = Bumdes::with('units:id,bumdes_id,name,business_type,is_active')->where('village_id', $villageId)->get();
        $umkmRows = UmkmBusiness::with('category:id,name')->where('village_id', $villageId)->get(['name', 'scale', 'business_category_id', 'operational_status']);

        $umkmByScale = $umkmRows->groupBy(fn ($u) => $u->scale ?: 'MIKRO')->map->count()->all();
        $umkmByCategory = $umkmRows->groupBy(fn ($u) => $u->category?->name ?: 'Lainnya')->map->count()->all();

        return [
            'bumdes_count' => $bumdes->count(),
            'bumdes_list' => $bumdes->map(fn ($b) => [
                'name' => $b->name,
                'status' => $b->status,
                'units_count' => $b->units->count(),
                'units_names' => $b->units->pluck('name')->implode(', ') ?: '—',
                'legal_basis' => $b->legal_basis_number ?: '—',
            ])->all(),
            'umkm_total' => $umkmRows->count(),
            'umkm_by_scale' => $umkmByScale,
            'umkm_by_category' => $umkmByCategory,
        ];
    }

    private function infrastructure(int $villageId): array
    {
        $healthFacilities = HealthFacility::where('village_id', $villageId)->where('is_active', true)->get();
        $healthProgramsCount = HealthProgram::where('village_id', $villageId)->count();

        $familyCardIds = FamilyCard::where('village_id', $villageId)->pluck('id');
        $kbRecords = $familyCardIds->isNotEmpty()
            ? FamilyPlanningRecord::whereIn('family_card_id', $familyCardIds)->get()
            : collect();

        $kbMethods = $kbRecords->where('is_acceptor', true)
            ->groupBy(fn ($k) => $k->contraceptive_type ?: 'Tidak Tercatat')
            ->map->count()
            ->all();

        $tourism = TourismDestination::where('village_id', $villageId)->get(['id', 'name', 'operational_status', 'address']);
        $attractionsCount = $tourism->isNotEmpty()
            ? TourismAttraction::whereIn('tourism_destination_id', $tourism->pluck('id'))->count()
            : 0;

        $assets = VillageAsset::with('category:id,name')->where('village_id', $villageId)->get(['asset_category_id', 'acquisition_value', 'condition']);
        $inventories = VillageInventory::where('village_id', $villageId)->get(['item_type', 'ending_good_qty', 'ending_damaged_qty']);

        $outOfSchool = OutOfSchoolChild::where('village_id', $villageId)->get(['education_level', 'category']);
        $stuntingCount = StuntingRecord::where('village_id', $villageId)->count();
        $infrastructures = VillageInfrastructure::where('village_id', $villageId)
            ->orderBy('category_group')
            ->orderBy('sub_category')
            ->orderBy('name')
            ->get();
        $educations = VillageEducationInstitution::where('village_id', $villageId)
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('level')
            ->orderBy('name')
            ->get();

        return [
            'health_facilities_count' => $healthFacilities->count(),
            'health_facilities' => $healthFacilities->map(fn ($f) => [
                'name' => $f->name,
                'type' => $f->facility_type,
                'doctors' => (int) $f->doctor_count,
                'midwives' => (int) $f->midwife_count,
                'nurses' => (int) $f->nurse_count,
                'beds' => (int) $f->bed_count,
            ])->all(),
            'health_programs_count' => $healthProgramsCount,
            'stunting_records_count' => $stuntingCount,
            'kb_pus_count' => $kbRecords->where('is_pus', true)->count(),
            'kb_acceptor_count' => $kbRecords->where('is_acceptor', true)->count(),
            'kb_methods' => $kbMethods,
            'out_of_school_count' => $outOfSchool->count(),
            'out_of_school_by_level' => $outOfSchool->groupBy(fn ($o) => $o->education_level ?: 'Belum Tercatat')->map->count()->all(),
            'tourism_count' => $tourism->count(),
            'tourism_list' => $tourism->map(fn ($t) => ['name' => $t->name, 'status' => $t->operational_status ?: '—', 'address' => $t->address ?: '—'])->all(),
            'tourism_attractions_count' => $attractionsCount,
            'assets_count' => $assets->count(),
            'assets_value' => (float) $assets->sum('acquisition_value'),
            'inventories_good_qty' => (int) $inventories->sum('ending_good_qty'),
            'inventories_damaged_qty' => (int) $inventories->sum('ending_damaged_qty'),
            'inventory_rows' => $inventories->map(fn ($inv) => [
                'item_type' => $inv->item_type,
                'good' => (int) $inv->ending_good_qty,
                'damaged' => (int) $inv->ending_damaged_qty,
            ])->all(),
            'infrastructures_count' => $infrastructures->count(),
            'infrastructures' => $infrastructures->map(fn ($inf) => [
                'sub_category' => $inf->sub_category,
                'name' => $inf->name,
                'good_qty' => (float) $inf->good_qty,
                'damaged_qty' => (float) $inf->damaged_qty,
                'unit' => $inf->unit,
                'condition' => VillageInfrastructureCatalog::CONDITIONS[$inf->condition_status] ?? $inf->condition_status,
                'ownership' => $inf->ownership ?: '—',
            ])->all(),
            'educations_count' => $educations->count(),
            'education_teachers_total' => (int) $educations->sum('teacher_count'),
            'education_students_total' => (int) $educations->sum('student_count'),
            'educations' => $educations->map(fn ($edu) => [
                'category' => VillageEducationCatalog::CATEGORIES[$edu->category] ?? $edu->category,
                'level' => $edu->level,
                'name' => $edu->name,
                'accreditation' => VillageEducationCatalog::ACCREDITATIONS[$edu->accreditation_status] ?? $edu->accreditation_status,
                'ownership' => VillageEducationCatalog::OWNERSHIPS[$edu->ownership] ?? $edu->ownership,
                'teachers' => (int) $edu->teacher_count,
                'students' => (int) $edu->student_count,
            ])->all(),
        ];
    }

    private function finance(int $villageId, int $year): array
    {
        $budget = VillageBudget::query()
            ->where('village_id', $villageId)
            ->whereHas('fiscalYear', fn ($q) => $q->where('year', $year))
            ->first();

        $budgetByType = ['RECEIPT' => 0.0, 'EXPENSE' => 0.0, 'FINANCING' => 0.0];
        $budgetLines = [];
        if ($budget) {
            $rows = DB::table('village_budget_lines')
                ->join('finance_account_codes', 'finance_account_codes.id', '=', 'village_budget_lines.finance_account_code_id')
                ->where('village_budget_lines.village_budget_id', $budget->id)
                ->selectRaw('finance_account_codes.code, finance_account_codes.name, finance_account_codes.type, village_budget_lines.amount')
                ->orderBy('finance_account_codes.code')
                ->get();
            foreach ($rows as $row) {
                $key = match (strtoupper((string) $row->type)) {
                    'REVENUE', 'RECEIPT' => 'RECEIPT',
                    'EXPENDITURE', 'EXPENSE' => 'EXPENSE',
                    default => (string) $row->type,
                };
                $budgetByType[$key] = ($budgetByType[$key] ?? 0.0) + (float) $row->amount;
                $budgetLines[] = [
                    'code' => $row->code,
                    'name' => $row->name,
                    'type' => $key === 'RECEIPT' ? 'Pendapatan' : ($key === 'EXPENSE' ? 'Belanja' : $key),
                    'amount' => (float) $row->amount,
                ];
            }
        }

        $cashAccounts = VillageCashAccount::where('village_id', $villageId)->where('is_active', true)->get(['name', 'type', 'bank_name', 'account_number']);
        $transactionsCount = VillageFinanceTransaction::where('village_id', $villageId)->count();

        $taxObjectsCount = VillageTaxObject::where('village_id', $villageId)->count();
        $taxBillsAmount = (float) VillageRevenueBill::where('village_id', $villageId)->where('tax_year', $year)->sum('amount_due');
        $taxPaymentsAmount = (float) VillageRevenuePayment::query()
            ->join('village_revenue_bills', 'village_revenue_bills.id', '=', 'village_revenue_payments.revenue_bill_id')
            ->where('village_revenue_bills.village_id', $villageId)
            ->where('village_revenue_bills.tax_year', $year)
            ->whereNull('village_revenue_payments.voided_at')
            ->sum('village_revenue_payments.amount');

        return [
            'has_budget' => $budget !== null,
            'budget_status' => $budget?->status ?? 'BELUM_DISUSUN',
            'budget_revenue' => $budgetByType['RECEIPT'],
            'budget_expenditure' => $budgetByType['EXPENSE'],
            'budget_lines' => $budgetLines,
            'cash_accounts_count' => $cashAccounts->count(),
            'cash_accounts' => $cashAccounts->map(fn ($a) => [
                'name' => $a->name,
                'type' => $a->type,
                'bank' => $a->bank_name ?: 'Kas Tunai',
                'number' => $a->account_number ?: '—',
            ])->all(),
            'transactions_count' => $transactionsCount,
            'tax_objects_count' => $taxObjectsCount,
            'tax_bills_amount' => $taxBillsAmount,
            'tax_payments_amount' => $taxPaymentsAmount,
        ];
    }

    private function administration(int $villageId, int $year): array
    {
        $registerCounts = VillageRegisterEntry::where('village_id', $villageId)
            ->where('fiscal_year', $year)
            ->selectRaw('book_code, COUNT(*) as total')
            ->groupBy('book_code')
            ->pluck('total', 'book_code')
            ->all();

        $booksChecklist = [];
        foreach (VillageRegisterCatalog::groups() as $group) {
            foreach ($group['books'] as $code => $meta) {
                $cnt = (int) ($registerCounts[$code] ?? 0);
                $booksChecklist[] = [
                    'group' => $group['name'],
                    'code' => $meta['code'] ?? $code,
                    'label' => $meta['label'],
                    'count' => $cnt,
                    'filled' => $cnt > 0,
                ];
            }
        }

        return [
            'regulations_count' => VillageRegulation::where('village_id', $villageId)->count(),
            'decisions_count' => VillageHeadDecision::where('village_id', $villageId)->count(),
            'incoming_letters_count' => IncomingLetter::where('village_id', $villageId)->count(),
            'outgoing_letters_count' => OutgoingLetter::where('village_id', $villageId)->count(),
            'document_applications_count' => DocumentApplication::where('village_id', $villageId)->count(),
            'complaints_count' => Complaint::where('village_id', $villageId)->count(),
            'register_entries_total' => array_sum($registerCounts),
            'register_books_filled' => count($registerCounts),
            'books_checklist' => $booksChecklist,
        ];
    }

    private function welfare(int $villageId): array
    {
        $familyCardIds = FamilyCard::where('village_id', $villageId)->pluck('id');
        $profiles = $familyCardIds->isNotEmpty()
            ? FamilySocioeconomicProfile::whereIn('family_card_id', $familyCardIds)->get()
            : collect();

        $tally = function (Collection $items, string $field, string $fallback = 'Belum Tercatat'): array {
            return $items->groupBy(fn ($p) => trim((string) ($p->{$field} ?? '')) ?: $fallback)
                ->map->count()
                ->sortDesc()
                ->all();
        };

        $programs = SocialAssistanceProgram::where('village_id', $villageId)->get(['id', 'name', 'category', 'status']);
        $distributionsValue = (float) SocialAssistanceDistribution::query()
            ->join('social_assistance_applications', 'social_assistance_applications.id', '=', 'social_assistance_distributions.social_assistance_application_id')
            ->join('social_assistance_programs', 'social_assistance_programs.id', '=', 'social_assistance_applications.social_assistance_program_id')
            ->where('social_assistance_programs.village_id', $villageId)
            ->whereNull('social_assistance_distributions.voided_at')
            ->sum('social_assistance_distributions.value');

        return [
            'assessed_families_count' => $profiles->count(),
            'by_welfare_category' => $tally($profiles, 'welfare_category', 'Belum Diklasifikasi'),
            'by_dwelling_status' => $tally($profiles, 'dwelling_status'),
            'by_wall_material' => $tally($profiles, 'wall_material'),
            'by_floor_material' => $tally($profiles, 'floor_material'),
            'by_roof_material' => $tally($profiles, 'roof_material'),
            'by_water_source' => $tally($profiles, 'drinking_water_source'),
            'by_sanitation' => $tally($profiles, 'sanitation'),
            'by_electricity' => $tally($profiles, 'electricity_source'),
            'by_cooking_fuel' => $tally($profiles, 'cooking_fuel'),
            'programs_count' => $programs->count(),
            'programs' => $programs->map(fn ($p) => ['name' => $p->name, 'category' => $p->category ?: '—', 'status' => $p->status ?: '—'])->all(),
            'distributions_value' => $distributionsValue,
        ];
    }

    private function areaInKm2(mixed $areaSize, ?string $areaUnit): float
    {
        $value = (float) ($areaSize ?? 0);
        if ($value <= 0) {
            return 0.0;
        }

        return match (strtoupper((string) $areaUnit)) {
            'HA' => $value / 100.0,
            'M2' => $value / 1000000.0,
            default => $value,
        };
    }
}
