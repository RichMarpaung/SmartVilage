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
use App\Models\OutOfSchoolChild;
use App\Models\OutgoingLetter;
use App\Models\Resident;
use App\Models\SocialAssistanceDistribution;
use App\Models\SocialAssistanceProgram;
use App\Models\SpecialPopulationRecord;
use App\Models\TourismAttraction;
use App\Models\TourismDestination;
use App\Models\UmkmBusiness;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageBudget;
use App\Models\VillageCashAccount;
use App\Models\VillageCashLand;
use App\Models\VillageFinanceTransaction;
use App\Models\VillageHeadDecision;
use App\Models\VillageInventory;
use App\Models\VillageLandDispute;
use App\Models\VillageLandParcel;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageRegisterEntry;
use App\Models\VillageRegulation;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenuePayment;
use App\Models\VillageTaxObject;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun data laporan lengkap Profil Desa & Kelurahan (mengacu pada cakupan data Prodeskel)
 * langsung dari basis data operasional desa.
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
        ];
    }

    private function territory(Village $village, mixed $areaSize, ?string $areaUnit): array
    {
        $hamlets = Hamlet::where('village_id', $village->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $hamletIds = $hamlets->pluck('id');

        $rwCount = $hamletIds->isNotEmpty()
            ? CommunityUnit::whereIn('hamlet_id', $hamletIds)->where('is_active', true)->count()
            : 0;
        $rtCount = $hamletIds->isNotEmpty()
            ? NeighborhoodUnit::whereIn('hamlet_id', $hamletIds)->where('is_active', true)->count()
            : 0;

        return [
            'hamlet_count' => $hamlets->count(),
            'rw_count' => $rwCount,
            'rt_count' => $rtCount,
            'hamlets' => $hamlets->pluck('name')->all(),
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
            ->keyBy('owner_type');

        $byCert = (clone $parcels)
            ->selectRaw('COALESCE(certification_status, "BELUM_TERDATA") as status, COUNT(*) as total, COALESCE(SUM(total_area_sqm), 0) as area_sqm')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $cashLand = VillageCashLand::where('village_id', $villageId)
            ->selectRaw('
                COUNT(*) as total_records,
                COALESCE(SUM(area_sqm), 0) as total_sqm,
                COALESCE(SUM(rice_field_sqm), 0) as rice_field_sqm,
                COALESCE(SUM(dry_field_sqm), 0) as dry_field_sqm,
                COALESCE(SUM(garden_sqm), 0) as garden_sqm,
                COALESCE(SUM(pond_sqm), 0) as pond_sqm,
                COALESCE(SUM(dry_land_sqm), 0) as dry_land_sqm
            ')
            ->first();

        $disputesOpen = VillageLandDispute::where('village_id', $villageId)->whereNotIn('status', ['CLOSED', 'RESOLVED', 'SELESAI'])->count();
        $disputesTotal = VillageLandDispute::where('village_id', $villageId)->count();

        return [
            'total_parcels' => (clone $parcels)->count(),
            'total_area_ha' => round(((float) (clone $parcels)->sum('total_area_sqm')) / 10000, 4),
            'by_owner' => $byOwner->map(fn ($row) => [
                'count' => (int) $row->total,
                'area_ha' => round(((float) $row->area_sqm) / 10000, 4),
            ])->all(),
            'by_certification' => $byCert,
            'cash_land' => [
                'count' => (int) ($cashLand?->total_records ?? 0),
                'total_ha' => round(((float) ($cashLand?->total_sqm ?? 0)) / 10000, 4),
                'rice_field_ha' => round(((float) ($cashLand?->rice_field_sqm ?? 0)) / 10000, 4),
                'dry_field_ha' => round(((float) ($cashLand?->dry_field_sqm ?? 0)) / 10000, 4),
                'garden_ha' => round(((float) ($cashLand?->garden_sqm ?? 0)) / 10000, 4),
                'pond_ha' => round(((float) ($cashLand?->pond_sqm ?? 0)) / 10000, 4),
                'dry_land_ha' => round(((float) ($cashLand?->dry_land_sqm ?? 0)) / 10000, 4),
            ],
            'disputes_total' => $disputesTotal,
            'disputes_open' => $disputesOpen,
        ];
    }

    private function agriculture(int $villageId): array
    {
        $farmersCount = AgricultureFarmer::where('village_id', $villageId)->where('is_active', true)->count();
        $landsQuery = AgricultureLand::where('village_id', $villageId);
        $landCount = (clone $landsQuery)->count();
        $landAreaHa = round(((float) (clone $landsQuery)->sum('area_sqm')) / 10000, 2);

        $cultivationIds = AgricultureCultivation::whereIn('agriculture_land_id', (clone $landsQuery)->select('id'))->pluck('id');
        $harvests = AgricultureHarvest::query()
            ->join('agriculture_cultivations', 'agriculture_cultivations.id', '=', 'agriculture_harvests.agriculture_cultivation_id')
            ->join('agriculture_commodities', 'agriculture_commodities.id', '=', 'agriculture_cultivations.agriculture_commodity_id')
            ->whereIn('agriculture_cultivations.id', $cultivationIds)
            ->selectRaw('agriculture_commodities.name as commodity, agriculture_harvests.unit, COALESCE(SUM(agriculture_harvests.quantity), 0) as total_qty')
            ->groupBy('agriculture_commodities.name', 'agriculture_harvests.unit')
            ->orderByDesc('total_qty')
            ->limit(15)
            ->get();

        return [
            'farmers_count' => $farmersCount,
            'lands_count' => $landCount,
            'land_area_ha' => $landAreaHa,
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
        $vesselsCount = FisheryVessel::where('village_id', $villageId)->count();
        $facilitiesCount = FisheryFacility::where('village_id', $villageId)->count();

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
            'vessels_count' => $vesselsCount,
            'facilities_count' => $facilitiesCount,
            'capture_kg' => round($captureKg, 2),
            'culture_kg' => round($cultureKg, 2),
        ];
    }

    private function demographics(int $villageId, mixed $areaSize, ?string $areaUnit): array
    {
        $residents = Resident::where('village_id', $villageId)
            ->where(fn ($q) => $q->whereNull('life_status')->orWhere('life_status', '!=', 'DECEASED'))
            ->get(['id', 'gender', 'birth_date', 'religion', 'marital_status', 'occupation', 'education', 'citizenship', 'has_disability']);

        $male = $residents->where('gender', 'L')->count();
        $female = $residents->where('gender', 'P')->count();
        $total = $residents->count();
        $kkCount = FamilyCard::where('village_id', $villageId)->count();
        $areaKm2 = $this->areaInKm2($areaSize, $areaUnit);

        $ageBrackets = [
            '0–4 Tahun (Balita)' => ['L' => 0, 'P' => 0],
            '5–14 Tahun (Anak/Sekolah)' => ['L' => 0, 'P' => 0],
            '15–24 Tahun (Pemuda)' => ['L' => 0, 'P' => 0],
            '25–54 Tahun (Produktif)' => ['L' => 0, 'P' => 0],
            '55+ Tahun (Lansia)' => ['L' => 0, 'P' => 0],
        ];

        $now = Carbon::now();
        foreach ($residents as $r) {
            if (! $r->birth_date) {
                continue;
            }
            $age = Carbon::parse($r->birth_date)->diffInYears($now);
            $g = $r->gender === 'P' ? 'P' : 'L';
            if ($age <= 4) {
                $ageBrackets['0–4 Tahun (Balita)'][$g]++;
            } elseif ($age <= 14) {
                $ageBrackets['5–14 Tahun (Anak/Sekolah)'][$g]++;
            } elseif ($age <= 24) {
                $ageBrackets['15–24 Tahun (Pemuda)'][$g]++;
            } elseif ($age <= 54) {
                $ageBrackets['25–54 Tahun (Produktif)'][$g]++;
            } else {
                $ageBrackets['55+ Tahun (Lansia)'][$g]++;
            }
        }

        $groupGender = function (string $field, string $fallback = 'Tidak Tercatat') use ($residents): array {
            $rows = [];
            foreach ($residents as $r) {
                $label = trim((string) ($r->{$field} ?? '')) ?: $fallback;
                $rows[$label] ??= ['label' => $label, 'L' => 0, 'P' => 0, 'total' => 0];
                $g = $r->gender === 'P' ? 'P' : 'L';
                $rows[$label][$g]++;
                $rows[$label]['total']++;
            }
            uasort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

            return array_values($rows);
        };

        $specialCount = SpecialPopulationRecord::whereIn('resident_id', $residents->pluck('id'))->count();

        return [
            'male' => $male,
            'female' => $female,
            'total' => $total,
            'kk_count' => $kkCount,
            'density_per_km2' => $areaKm2 > 0 ? round($total / $areaKm2, 2) : null,
            'disability_count' => $residents->where('has_disability', true)->count(),
            'special_population_count' => $specialCount,
            'age_brackets' => $ageBrackets,
            'by_education' => $groupGender('education', 'Belum/Tidak Sekolah'),
            'by_occupation' => array_slice($groupGender('occupation', 'Belum/Tidak Bekerja'), 0, 20),
            'by_religion' => $groupGender('religion'),
            'by_citizenship' => $groupGender('citizenship', 'WNI'),
            'by_marital_status' => $groupGender('marital_status'),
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

        return [
            'pemdes_count' => $pemdes->count(),
            'pemdes' => $pemdes->map(fn ($o) => [
                'name' => $o->official_name,
                'position' => $o->position_name ?: ($o->position?->name ?? 'Perangkat Desa'),
                'identifier' => $o->nip ?: ($o->niap ?: '—'),
                'education' => $o->last_education ?: '—',
                'appointment_type' => $o->appointment_type ?: 'DEFINITIVE',
            ])->all(),
            'bpd_count' => $bpd->count(),
            'bpd' => $bpd->map(fn ($o) => [
                'name' => $o->official_name,
                'position' => $o->position_name ?: ($o->position?->name ?? 'Anggota BPD'),
                'education' => $o->last_education ?: '—',
            ])->all(),
        ];
    }

    private function economy(int $villageId): array
    {
        $bumdes = Bumdes::withCount('units')->where('village_id', $villageId)->get();
        $umkm = UmkmBusiness::where('village_id', $villageId)
            ->selectRaw('COALESCE(scale, "MIKRO") as scale, COUNT(*) as total')
            ->groupBy('scale')
            ->pluck('total', 'scale')
            ->all();

        return [
            'bumdes_count' => $bumdes->count(),
            'bumdes_list' => $bumdes->map(fn ($b) => [
                'name' => $b->name,
                'status' => $b->status,
                'units_count' => (int) ($b->units_count ?? 0),
                'legal_basis' => $b->legal_basis_number ?: '—',
            ])->all(),
            'umkm_total' => array_sum($umkm),
            'umkm_by_scale' => $umkm,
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

        $tourism = TourismDestination::where('village_id', $villageId)->get(['id', 'name', 'operational_status']);
        $attractionsCount = $tourism->isNotEmpty()
            ? TourismAttraction::whereIn('tourism_destination_id', $tourism->pluck('id'))->count()
            : 0;

        $assetsCount = VillageAsset::where('village_id', $villageId)->count();
        $assetsValue = (float) VillageAsset::where('village_id', $villageId)->sum('acquisition_value');
        $inventories = VillageInventory::where('village_id', $villageId)->get(['item_type', 'ending_good_qty', 'ending_damaged_qty']);

        $outOfSchoolCount = OutOfSchoolChild::where('village_id', $villageId)->count();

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
            'kb_pus_count' => $kbRecords->where('is_pus', true)->count(),
            'kb_acceptor_count' => $kbRecords->where('is_acceptor', true)->count(),
            'out_of_school_count' => $outOfSchoolCount,
            'tourism_count' => $tourism->count(),
            'tourism_attractions_count' => $attractionsCount,
            'assets_count' => $assetsCount,
            'assets_value' => $assetsValue,
            'inventories_good_qty' => (int) $inventories->sum('ending_good_qty'),
            'inventories_damaged_qty' => (int) $inventories->sum('ending_damaged_qty'),
        ];
    }

    private function finance(int $villageId, int $year): array
    {
        $budget = VillageBudget::query()
            ->where('village_id', $villageId)
            ->whereHas('fiscalYear', fn ($q) => $q->where('year', $year))
            ->first();

        $budgetByType = ['REVENUE' => 0.0, 'EXPENDITURE' => 0.0, 'FINANCING' => 0.0];
        if ($budget) {
            $lines = DB::table('village_budget_lines')
                ->join('finance_account_codes', 'finance_account_codes.id', '=', 'village_budget_lines.finance_account_code_id')
                ->where('village_budget_lines.village_budget_id', $budget->id)
                ->selectRaw('finance_account_codes.type as type, COALESCE(SUM(village_budget_lines.amount), 0) as total')
                ->groupBy('finance_account_codes.type')
                ->pluck('total', 'type')
                ->all();
            foreach ($lines as $type => $total) {
                $budgetByType[$type] = (float) $total;
            }
        }

        $cashAccountsCount = VillageCashAccount::where('village_id', $villageId)->where('is_active', true)->count();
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
            'budget_revenue' => $budgetByType['REVENUE'],
            'budget_expenditure' => $budgetByType['EXPENDITURE'],
            'cash_accounts_count' => $cashAccountsCount,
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

        return [
            'regulations_count' => VillageRegulation::where('village_id', $villageId)->count(),
            'decisions_count' => VillageHeadDecision::where('village_id', $villageId)->count(),
            'incoming_letters_count' => IncomingLetter::where('village_id', $villageId)->count(),
            'outgoing_letters_count' => OutgoingLetter::where('village_id', $villageId)->count(),
            'document_applications_count' => DocumentApplication::where('village_id', $villageId)->count(),
            'complaints_count' => Complaint::where('village_id', $villageId)->count(),
            'register_entries_total' => array_sum($registerCounts),
            'register_books_filled' => count($registerCounts),
        ];
    }

    private function welfare(int $villageId): array
    {
        $familyCardIds = FamilyCard::where('village_id', $villageId)->pluck('id');
        $profiles = $familyCardIds->isNotEmpty()
            ? FamilySocioeconomicProfile::whereIn('family_card_id', $familyCardIds)->get()
            : collect();

        $byWelfare = $profiles->groupBy(fn ($p) => $p->welfare_category ?: 'Belum Diklasifikasi')
            ->map->count()
            ->all();

        $programs = SocialAssistanceProgram::where('village_id', $villageId)->get(['id', 'name', 'category', 'status']);
        $distributionsValue = (float) SocialAssistanceDistribution::query()
            ->join('social_assistance_applications', 'social_assistance_applications.id', '=', 'social_assistance_distributions.social_assistance_application_id')
            ->join('social_assistance_programs', 'social_assistance_programs.id', '=', 'social_assistance_applications.social_assistance_program_id')
            ->where('social_assistance_programs.village_id', $villageId)
            ->whereNull('social_assistance_distributions.voided_at')
            ->sum('social_assistance_distributions.value');

        return [
            'assessed_families_count' => $profiles->count(),
            'by_welfare_category' => $byWelfare,
            'programs_count' => $programs->count(),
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
