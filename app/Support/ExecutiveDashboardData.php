<?php

namespace App\Support;

use App\Models\AgricultureLand;
use App\Models\BirthRegistration;
use App\Models\Bumdes;
use App\Models\BumdesUnit;
use App\Models\Complaint;
use App\Models\DeathRegistration;
use App\Models\DigitalArchive;
use App\Models\FamilyCard;
use App\Models\FisheryGroup;
use App\Models\IncomingLetter;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\SocialAssistanceApplication;
use App\Models\StuntingEnrollment;
use App\Models\StuntingIntervention;
use App\Models\StuntingRecord;
use App\Models\TourismDestination;
use App\Models\UmkmBusiness;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageBudget;
use App\Models\VillageBudgetLine;
use App\Models\VillageFinanceTransactionLine;
use App\Models\VillageInventory;
use App\Models\VillageLandParcel;
use App\Models\VillageOrganization;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenuePayment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ExecutiveDashboardData
{
    public function villages(User $user): Builder
    {
        abort_if($user->isCitizen() || ! $user->is_active, 403);

        return app(AdministrationScope::class)->apply($user, Village::query(), 'villages.id');
    }

    public function data(User $user, ?int $villageId = null, ?int $districtId = null): array
    {
        if (app()->runningUnitTests()) {
            return $this->computeData($user, $villageId, $districtId);
        }

        $cacheKey = "exec_dash_v4_{$user->id}_".($villageId ?? 'all').'_'.($districtId ?? 'all');

        return Cache::remember($cacheKey, 30, function () use ($user, $villageId, $districtId) {
            return $this->computeData($user, $villageId, $districtId);
        });
    }

    private function computeData(User $user, ?int $villageId = null, ?int $districtId = null): array
    {
        $villages = $this->villages($user);
        if ($districtId !== null) {
            $villages->where('villages.district_id', $districtId);
        }
        if ($villageId !== null) {
            abort_unless((clone $villages)->whereKey($villageId)->exists(), 403);
            $villages->whereKey($villageId);
        }
        $ids = $villages->select('villages.id');
        $now = LocalTime::now();
        $sections = [];

        $activeResidents = 0;
        $maleResidents = 0;
        $femaleResidents = 0;
        $totalResidentsAll = 0;
        $pendingResidents = 0;
        $activeCards = 0;
        $demographicBreakdowns = $this->emptyDemographicsBreakdown();

        if ($user->hasPermission('population.view')) {
            $scope = app(PopulationScope::class);
            $baseResidents = $scope->applyResidents($user, Resident::query())->whereIn('village_id', clone $ids)->where('life_status', 'ALIVE')->where('resident_status', '!=', 'MOVED');

            $resStats = (clone $baseResidents)->selectRaw("
                COUNT(*) as total_all,
                COUNT(CASE WHEN verification_status = 'VERIFIED' THEN 1 END) as active_count,
                COUNT(CASE WHEN verification_status = 'VERIFIED' AND gender = 'MALE' THEN 1 END) as male_count,
                COUNT(CASE WHEN verification_status = 'VERIFIED' AND gender = 'FEMALE' THEN 1 END) as female_count,
                COUNT(CASE WHEN verification_status = 'PENDING' THEN 1 END) as pending_count
            ")->first();

            $totalResidentsAll = (int) ($resStats->total_all ?? 0);
            $activeResidents = (int) ($resStats->active_count ?? 0);
            $maleResidents = (int) ($resStats->male_count ?? 0);
            $femaleResidents = (int) ($resStats->female_count ?? 0);
            $pendingResidents = (int) ($resStats->pending_count ?? 0)
                + PopulationChangeRequest::query()->whereHas('resident', fn (Builder $q) => $q->whereIn('village_id', clone $ids))->where('status', 'PENDING')->count();

            $cards = $scope->applyFamilyCards($user, FamilyCard::query())->whereIn('village_id', clone $ids)->where('status', 'ACTIVE');
            $activeCards = $cards->count();
            $demographicBreakdowns = $this->computeDemographicsBreakdown(
                (clone $baseResidents)->where('verification_status', 'VERIFIED'),
                $now
            );
            $sections['population'] = $this->section('Kependudukan', 'Saat ini', 'population_residents', [
                'Penduduk aktif' => $activeResidents, 'KK aktif' => $activeCards,
            ]);
        }

        $servicePending = 0;
        $serviceCompletedMonth = 0;
        $serviceCompletedTotal = 0;
        $serviceNeedsAction = 0;
        $trendMonths = [];

        // Service workflows currently support village-wide and regional access only.
        if ($user->hasPermission('pelayanan_publik.view') && ($user->hasActiveRole('super_admin') || in_array($user->scope_type, ['village', 'district', 'regency'], true))) {
            $queries = [
                BirthRegistration::query()->whereHas('familyCard', fn (Builder $q) => $q->whereIn('village_id', clone $ids)),
                DeathRegistration::query()->whereHas('resident', fn (Builder $q) => $q->whereIn('village_id', clone $ids)),
                MovementRegistration::query()->where(fn (Builder $q) => $q->whereIn('origin_village_id', clone $ids)->orWhereIn('destination_village_id', clone $ids)),
            ];
            $serviceLetterTypes = array_unique(array_merge(
                ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'],
                PublicServiceCatalog::codes(),
            ));
            $serviceLettersQuery = OutgoingLetter::query()
                ->whereIn('village_id', clone $ids)
                ->whereIn('letter_type', $serviceLetterTypes);
            $monthStartUtc = $now->copy()->startOfMonth()->utc();
            $nowUtc = $now->copy()->utc();

            foreach ($queries as $query) {
                $stat = (clone $query)->selectRaw("
                    COUNT(CASE WHEN status IN ('PENDING', 'VERIFIED') THEN 1 END) as pending_cnt,
                    COUNT(CASE WHEN status = 'APPROVED' AND approved_at >= ? AND approved_at <= ? THEN 1 END) as completed_month_cnt,
                    COUNT(CASE WHEN status = 'APPROVED' THEN 1 END) as completed_total_cnt,
                    COUNT(CASE WHEN status = 'REJECTED' THEN 1 END) as needs_action_cnt
                ", [$monthStartUtc, $nowUtc])->first();

                $servicePending += (int) ($stat->pending_cnt ?? 0);
                $serviceCompletedMonth += (int) ($stat->completed_month_cnt ?? 0);
                $serviceCompletedTotal += (int) ($stat->completed_total_cnt ?? 0);
                $serviceNeedsAction += (int) ($stat->needs_action_cnt ?? 0);
            }

            $letterServiceStat = (clone $serviceLettersQuery)->selectRaw("
                COUNT(CASE WHEN status IN ('IN_PRECHECK', 'IN_REVIEW', 'PENDING_APPROVAL', 'APPROVED') THEN 1 END) as pending_cnt,
                COUNT(CASE WHEN status IN ('SIGNED', 'NUMBERED', 'DISTRIBUTED', 'ARCHIVED') AND COALESCE(approved_at, signed_at, updated_at) >= ? AND COALESCE(approved_at, signed_at, updated_at) <= ? THEN 1 END) as completed_month_cnt,
                COUNT(CASE WHEN status IN ('SIGNED', 'NUMBERED', 'DISTRIBUTED', 'ARCHIVED') THEN 1 END) as completed_total_cnt,
                COUNT(CASE WHEN status = 'REVISION_REQUIRED' THEN 1 END) as needs_action_cnt
            ", [$monthStartUtc, $nowUtc])->first();

            $servicePending += (int) ($letterServiceStat->pending_cnt ?? 0);
            $serviceCompletedMonth += (int) ($letterServiceStat->completed_month_cnt ?? 0);
            $serviceCompletedTotal += (int) ($letterServiceStat->completed_total_cnt ?? 0);
            $serviceNeedsAction += (int) ($letterServiceStat->needs_action_cnt ?? 0);

            $sections['services'] = $this->section('Pelayanan', 'Kelahiran, kematian, perpindahan, dan surat layanan', 'public_service_applications', [
                'Perlu diproses · saat ini' => $servicePending, 'Selesai · bulan ini' => $serviceCompletedMonth,
            ]);

            $sixMonthsAgo = $now->copy()->subMonths(5)->startOfMonth()->utc();
            $allDates = collect();
            foreach ($queries as $query) {
                $dates = (clone $query)->where('created_at', '>=', $sixMonthsAgo)->pluck('created_at');
                $allDates = $allDates->concat($dates);
            }
            $outgoingTrendQuery = $user->hasPermission('surat_keluar.view')
                ? OutgoingLetter::query()->whereIn('village_id', clone $ids)
                : (clone $serviceLettersQuery);
            $allDates = $allDates->concat($outgoingTrendQuery->where('created_at', '>=', $sixMonthsAgo)->pluck('created_at'));
            $groupedMonths = $allDates->groupBy(fn ($dt) => Carbon::parse($dt)->format('Y-m'));

            for ($i = 5; $i >= 0; $i--) {
                $targetMonth = $now->copy()->subMonths($i);
                $key = $targetMonth->format('Y-m');
                $trendMonths[] = [
                    'label' => $targetMonth->translatedFormat('M'),
                    'count' => isset($groupedMonths[$key]) ? $groupedMonths[$key]->count() : 0,
                ];
            }
        }

        if ($user->hasPermission('surat_keluar.view')) {
            $letterStat = OutgoingLetter::query()->whereIn('village_id', clone $ids)->selectRaw("
                COUNT(CASE WHEN status IN ('DRAFT', 'REVISION_REQUIRED') THEN 1 END) as needs_action_cnt,
                COUNT(CASE WHEN status IN ('IN_PRECHECK', 'IN_REVIEW', 'PENDING_APPROVAL') THEN 1 END) as pending_cnt,
                COUNT(CASE WHEN status IN ('APPROVED', 'SIGNED', 'NUMBERED', 'DISTRIBUTED', 'ARCHIVED') THEN 1 END) as completed_cnt
            ")->first();

            $serviceNeedsAction += (int) ($letterStat->needs_action_cnt ?? 0);
            $servicePending += (int) ($letterStat->pending_cnt ?? 0);
            $serviceCompletedTotal += (int) ($letterStat->completed_cnt ?? 0);
        }

        $budgetAmount = 0;
        $realizationAmount = 0;
        $absorptionPct = 0.0;
        $availableBudgets = 0;
        $bidangBreakdown = [];
        $taxPct = 0;

        if ($user->hasPermission('apbdes.view')) {
            $budgets = app(FinanceScope::class)->apply($user, VillageBudget::query())->whereIn('village_id', clone $ids)
                ->where('status', 'APPROVED')->whereHas('fiscalYear', fn (Builder $q) => $q->where('year', $now->year));
            $budgetIds = (clone $budgets)->select('village_budgets.id');
            $lines = VillageBudgetLine::query()->whereIn('village_budget_id', $budgetIds)
                ->whereHas('accountCode', fn (Builder $q) => $q->where('type', 'EXPENSE'));
            $budgetAmount = Money::toCents((clone $lines)->sum('amount'));
            $realization = VillageFinanceTransactionLine::query()
                ->join('village_finance_transactions as tx', 'tx.id', '=', 'village_finance_transaction_lines.village_finance_transaction_id')
                ->whereIn('village_finance_transaction_lines.village_budget_line_id', (clone $lines)->select('village_budget_lines.id'))
                ->whereIn('tx.village_id', clone $ids)->where('tx.transaction_type', 'EXPENSE')
                ->whereIn('tx.status', ['POSTED', 'REVERSED'])
                ->whereBetween('tx.transaction_date', [$now->startOfYear()->toDateString(), $now->toDateString()])
                ->sum(DB::raw('CASE WHEN tx.reversal_of_id IS NULL THEN village_finance_transaction_lines.amount ELSE -village_finance_transaction_lines.amount END'));
            $realizationAmount = Money::toCents($realization);
            $availableBudgets = $budgets->count();
            $absorptionPct = $budgetAmount > 0 ? round($realizationAmount / $budgetAmount * 100, 1) : 0.0;

            $sections['finance'] = $this->section('Keuangan', 'Tahun anggaran '.$now->year.' · sampai '.$now->format('d/m/Y'), 'finance_budget', [
                'Anggaran belanja disetujui' => $availableBudgets ? $this->rupiah($budgetAmount) : 'Belum tersedia',
                'Realisasi belanja' => $availableBudgets ? $this->rupiah($realizationAmount) : 'Belum tersedia',
                'Serapan anggaran' => $budgetAmount > 0 ? number_format($realizationAmount / $budgetAmount * 100, 1, ',', '.').'%' : 'Belum dapat dihitung',
            ]);
            $sections['finance']['note'] = $availableBudgets.' desa memiliki anggaran disetujui.';

            $bidangConfigs = [
                '5.1' => ['code' => '5.1', 'label' => 'Bidang Penyelenggaraan Pemerintahan', 'shortLabel' => 'Pemerintahan', 'color' => 'bg-emerald-600'],
                '5.2' => ['code' => '5.2', 'label' => 'Bidang Pelaksanaan Pembangunan Desa', 'shortLabel' => 'Pembangunan', 'color' => 'bg-teal-500'],
                '5.3' => ['code' => '5.3', 'label' => 'Bidang Pembinaan Kemasyarakatan', 'shortLabel' => 'Pembinaan', 'color' => 'bg-sky-500'],
                '5.4' => ['code' => '5.4', 'label' => 'Bidang Pemberdayaan Masyarakat', 'shortLabel' => 'Pemberdayaan', 'color' => 'bg-indigo-500'],
                '5.5' => ['code' => '5.5', 'label' => 'Bidang Penanggulangan Bencana & Mendesak', 'shortLabel' => 'Darurat & Bencana', 'color' => 'bg-rose-500'],
            ];

            $bidangBreakdown = [];
            foreach ($bidangConfigs as $prefix => $cfg) {
                $bLines = (clone $lines)->whereHas('accountCode', fn (Builder $q) => $q->where('code', 'like', $prefix.'%'));
                $bBudget = (float) (clone $bLines)->sum('amount');
                $bBudgetCents = Money::toCents($bBudget);

                $bLineIds = (clone $bLines)->select('village_budget_lines.id');
                $bRealization = (float) VillageFinanceTransactionLine::query()
                    ->join('village_finance_transactions as tx', 'tx.id', '=', 'village_finance_transaction_lines.village_finance_transaction_id')
                    ->whereIn('village_finance_transaction_lines.village_budget_line_id', $bLineIds)
                    ->whereIn('tx.village_id', clone $ids)
                    ->where('tx.transaction_type', 'EXPENSE')
                    ->whereIn('tx.status', ['POSTED', 'REVERSED'])
                    ->whereBetween('tx.transaction_date', [$now->startOfYear()->toDateString(), $now->toDateString()])
                    ->sum(DB::raw('CASE WHEN tx.reversal_of_id IS NULL THEN village_finance_transaction_lines.amount ELSE -village_finance_transaction_lines.amount END'));
                $bRealizationCents = Money::toCents($bRealization);

                $bPct = $bBudgetCents > 0 ? min(100, (int) round($bRealizationCents / $bBudgetCents * 100)) : 0;

                $bidangBreakdown[] = [
                    'code' => $cfg['code'],
                    'label' => $cfg['label'],
                    'shortLabel' => $cfg['shortLabel'],
                    'color' => $cfg['color'],
                    'budget' => $this->shortRupiah($bBudgetCents),
                    'budgetFull' => $this->rupiah($bBudgetCents),
                    'amount' => $this->shortRupiah($bRealizationCents),
                    'amountFull' => $this->rupiah($bRealizationCents),
                    'pct' => $bPct,
                ];
            }
        }

        if ($user->hasPermission('pajak_retribusi.view')) {
            $billTotal = (float) VillageRevenueBill::query()->whereIn('village_id', clone $ids)->where('status', '!=', 'CANCELLED')->sum('amount_due');
            $paidTotal = (float) VillageRevenuePayment::query()->where('status', '!=', 'VOIDED')
                ->whereHas('bill', fn (Builder $q) => $q->whereIn('village_id', clone $ids)->where('status', '!=', 'CANCELLED'))
                ->sum('amount');
            $taxPct = $billTotal > 0 ? min(100, (int) round($paidTotal / $billTotal * 100)) : 0;
        }

        $complaintsWaiting = 0;
        $complaintsInProgress = 0;
        if ($user->hasPermission('pengaduan.view')) {
            $query = app(ComplaintScope::class)->apply($user, Complaint::query())->whereIn('village_id', clone $ids);
            $complaintsWaiting = (clone $query)->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED'])->count();
            $complaintsInProgress = (clone $query)->whereIn('status', ['IN_PROGRESS', 'REOPENED'])->count();
            $sections['complaints'] = $this->section('Pengaduan', 'Saat ini', 'complaint_dashboard', [
                'Menunggu tindak lanjut' => $complaintsWaiting,
                'Sedang diproses' => $complaintsInProgress,
            ]);
        }

        $umkmActive = $user->hasPermission('umkm.view')
            ? UmkmBusiness::query()->whereIn('village_id', clone $ids)->where('operational_status', 'ACTIVE')->count()
            : 0;

        $bumdesUnits = $user->hasPermission('bumdes.view')
            ? (BumdesUnit::query()->whereHas('bumdes', fn (Builder $q) => $q->whereIn('village_id', clone $ids))->where('is_active', true)->count()
                ?: Bumdes::query()->whereIn('village_id', clone $ids)->count())
            : 0;

        $agriAreaSqm = $user->hasPermission('pertanian.view')
            ? (float) AgricultureLand::query()->whereIn('village_id', clone $ids)->sum('area_sqm')
            : 0.0;
        $agriAreaHa = round($agriAreaSqm / 10000, 1);

        $fisheryGroups = $user->hasPermission('perikanan.view')
            ? FisheryGroup::query()->whereIn('village_id', clone $ids)->count()
            : 0;

        $tourismDestinations = $user->hasPermission('pariwisata.view')
            ? TourismDestination::query()->whereIn('village_id', clone $ids)->count()
            : 0;

        $recordedAssets = ($user->hasPermission('aset_desa.view') ? VillageAsset::query()->whereIn('village_id', clone $ids)->count() : 0)
            + ($user->hasPermission('inventaris_desa.view') ? (int) VillageInventory::query()->whereIn('village_id', clone $ids)->sum('ending_good_qty') : 0);

        $parcelCount = $user->hasPermission('tanah_di_desa.view')
            ? VillageLandParcel::query()->whereIn('village_id', clone $ids)->count()
            : 0;

        $posyanduActive = VillageOrganization::query()->whereIn('village_id', clone $ids)->where('type', 'POSYANDU')->where('is_active', true)->count();
        $monitoredChildren = $user->hasPermission('stunting.view')
            ? StuntingEnrollment::query()->whereIn('village_id', clone $ids)->count()
            : 0;
        $stuntingFollowUp = $user->hasPermission('stunting.view')
            ? StuntingIntervention::query()->whereHas('enrollment', fn (Builder $q) => $q->whereIn('village_id', clone $ids))->count()
                + StuntingRecord::query()->whereHas('enrollment', fn (Builder $q) => $q->whereIn('village_id', clone $ids))->where('status', 'SUBMITTED')->count()
            : 0;

        $bansosApproved = $user->hasPermission('bansos.view')
            ? SocialAssistanceApplication::query()->whereHas('program', fn (Builder $q) => $q->whereIn('village_id', clone $ids))->where('status', 'APPROVED')->count()
            : 0;
        $bansosPending = $user->hasPermission('bansos.view')
            ? SocialAssistanceApplication::query()->whereHas('program', fn (Builder $q) => $q->whereIn('village_id', clone $ids))->whereIn('status', ['SUBMITTED', 'VERIFIED'])->count()
            : 0;

        $completenessPct = $totalResidentsAll > 0 ? min(100, (int) round($activeResidents / $totalResidentsAll * 100)) : 0;
        $malePct = $activeResidents > 0 ? round($maleResidents / $activeResidents * 100, 1) : 50.0;
        $femalePct = $activeResidents > 0 ? round(100 - $malePct, 1) : 50.0;

        $archiveCount = $user->hasPermission('arsip_digital.view')
            ? DigitalArchive::query()->whereIn('village_id', clone $ids)->count()
            : 0;
        $incomingCount = $user->hasPermission('surat_masuk.view')
            ? IncomingLetter::query()->whereIn('village_id', clone $ids)->count()
            : 0;

        // Early Warning System (EWS)
        $ewsAlerts = [];

        // 1. STUNTING CRITICAL
        $criticalStuntingCount = 0;
        if ($user->hasPermission('stunting.view')) {
            $criticalStuntingCount = StuntingRecord::query()
                ->whereHas('enrollment', fn (Builder $q) => $q->whereIn('village_id', clone $ids))
                ->where(function (Builder $q) {
                    $q->where('weight_for_age_zscore', '<=', -3.0)
                        ->orWhere('height_for_age_zscore', '<=', -3.0)
                        ->orWhere('weight_for_height_zscore', '<=', -3.0)
                        ->orWhere('status', 'REJECTED');
                })
                ->where('created_at', '>=', $now->copy()->subDays(90))
                ->count();

            if ($criticalStuntingCount > 0) {
                $ewsAlerts[] = [
                    'id' => 'stunting_critical',
                    'level' => 'CRITICAL',
                    'title' => 'Balita Berisiko Tinggi Gizi Buruk & Stunting',
                    'message' => $criticalStuntingCount.' balita terdeteksi z-score gizi buruk atau sangat pendek (perlu intervensi khusus).',
                    'action_label' => 'Buka Intervensi Stunting',
                    'page' => 'stunting_overview',
                    'badge' => 'Kritis',
                    'icon' => 'spark',
                ];
            }
        }

        // 2. EMERGENCY COMPLAINTS
        if ($user->hasPermission('pengaduan.view')) {
            $emergencyComplaints = Complaint::query()
                ->whereIn('village_id', clone $ids)
                ->where(function (Builder $q) {
                    $q->where('priority', 'EMERGENCY')
                        ->orWhere('is_sla_breached', true);
                })
                ->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'REOPENED'])
                ->count();

            if ($emergencyComplaints > 0) {
                $ewsAlerts[] = [
                    'id' => 'complaint_emergency',
                    'level' => 'CRITICAL',
                    'title' => 'Pengaduan Warga Darurat / Melewati SLA',
                    'message' => $emergencyComplaints.' laporan warga berstatus darurat atau telah melewati batas respon SLA.',
                    'action_label' => 'Tindak Lanjuti Pengaduan',
                    'page' => 'complaint_dashboard',
                    'badge' => 'Darurat',
                    'icon' => 'bell',
                ];
            }
        }

        // 3. LAND DISPUTES
        if ($user->hasPermission('tanah_di_desa.view')) {
            $disputedParcels = VillageLandParcel::query()
                ->whereIn('village_id', clone $ids)
                ->where('status', 'DISPUTED')
                ->count();

            if ($disputedParcels > 0) {
                $ewsAlerts[] = [
                    'id' => 'land_dispute',
                    'level' => 'WARNING',
                    'title' => 'Sengketa Batas & Kepemilikan Persil Tanah',
                    'message' => $disputedParcels.' bidang persil tanah berstatus sengketa memerlukan mediasi desa.',
                    'action_label' => 'Buka Buku Tanah',
                    'page' => 'administration_village_lands',
                    'badge' => 'Perhatian',
                    'icon' => 'map',
                ];
            }
        }

        // 4. LOW BUDGET ABSORPTION (Semester 2 warning)
        if ($user->hasPermission('apbdes.view') && $budgetAmount > 0) {
            $currentMonth = $now->month;
            if ($currentMonth >= 6 && $absorptionPct < 30.0) {
                $ewsAlerts[] = [
                    'id' => 'low_absorption',
                    'level' => 'WARNING',
                    'title' => 'Serapan Anggaran Belanja Rendah',
                    'message' => 'Realisasi belanja APBDes baru mencapai '.number_format($absorptionPct, 1, ',', '.').'% di semester berjalan.',
                    'action_label' => 'Cek Anggaran APBDes',
                    'page' => 'finance_budget',
                    'badge' => 'Perhatian',
                    'icon' => 'chart',
                ];
            }
        }

        // 5. TAX REVENUE ARREARS
        if ($user->hasPermission('pajak_retribusi.view')) {
            $unpaidBillCount = VillageRevenueBill::query()
                ->whereIn('village_id', clone $ids)
                ->whereIn('status', ['UNPAID', 'PARTIAL', 'OVERDUE'])
                ->where('due_date', '<', $now->toDateString())
                ->count();

            if ($unpaidBillCount > 0) {
                $ewsAlerts[] = [
                    'id' => 'tax_overdue',
                    'level' => 'WARNING',
                    'title' => 'Piutang & Tunggakan Pajak / Retribusi Daerah',
                    'message' => $unpaidBillCount.' tagihan telah melewati tanggal jatuh tempo pembayaran.',
                    'action_label' => 'Cek Tagihan Pajak',
                    'page' => 'administration_revenues',
                    'badge' => 'Jatuh Tempo',
                    'icon' => 'building',
                ];
            }
        }

        // 6. PENDING PUBLIC SERVICES OVERDUE
        if ($user->hasPermission('pelayanan_publik.view')) {
            $threeDaysAgo = $now->copy()->subDays(3)->utc();
            $pendingOverdue = BirthRegistration::query()
                ->whereHas('familyCard', fn (Builder $q) => $q->whereIn('village_id', clone $ids))
                ->where('status', 'PENDING')
                ->where('created_at', '<', $threeDaysAgo)
                ->count()
                + DeathRegistration::query()
                ->whereHas('resident', fn (Builder $q) => $q->whereIn('village_id', clone $ids))
                ->where('status', 'PENDING')
                ->where('created_at', '<', $threeDaysAgo)
                ->count()
                + OutgoingLetter::query()
                ->whereIn('village_id', clone $ids)
                ->whereIn('status', ['IN_PRECHECK', 'IN_REVIEW', 'PENDING_APPROVAL'])
                ->where('created_at', '<', $threeDaysAgo)
                ->count();

            if ($pendingOverdue > 0) {
                $ewsAlerts[] = [
                    'id' => 'service_overdue',
                    'level' => 'INFO',
                    'title' => 'Antrean Permohonan Layanan > 3 Hari',
                    'message' => $pendingOverdue.' berkas permohonan surat warga belum selesai diverifikasi.',
                    'action_label' => 'Buka Permohonan',
                    'page' => 'public_service_applications',
                    'badge' => 'Antrean Berkas',
                    'icon' => 'file',
                ];
            }
        }

        // SDGs Desa Scorecard
        $sdgsScores = [
            [
                'number' => 1,
                'title' => 'Desa Tanpa Kemiskinan',
                'target' => 'Penurunan beban ekonomi warga pra-sejahtera',
                'status_label' => $bansosApproved > 0 ? 'Bansos Tersalur' : 'Verifikasi Target',
                'score' => min(100, max(20, $activeCards > 0 ? (int) round(($bansosApproved / max(1, $activeCards * 0.15)) * 100) : 75)),
                'metric' => number_format($bansosApproved, 0, ',', '.').' KPM penerima bansos',
                'color' => 'rose',
            ],
            [
                'number' => 3,
                'title' => 'Desa Sehat & Sejahtera',
                'target' => 'Bebas stunting & cakupan posyandu aktif',
                'status_label' => $posyanduActive > 0 ? 'Posyandu Terjadwal' : 'Perlu Aktivasi',
                'score' => $posyanduActive > 0 ? min(100, 70 + ($monitoredChildren > 0 ? 25 : 0) - ($criticalStuntingCount * 10)) : 40,
                'metric' => $posyanduActive.' posyandu · '.$monitoredChildren.' sasaran dipantau',
                'color' => 'emerald',
            ],
            [
                'number' => 8,
                'title' => 'Pekerjaan Layak & Pertumbuhan Ekonomi',
                'target' => 'Penguatan BUMDes & penggerak UMKM lokal',
                'status_label' => ($bumdesUnits > 0 || $umkmActive > 0) ? 'Ekonomi Bergeliat' : 'Pembinaan Usaha',
                'score' => min(100, max(25, ($umkmActive * 5) + ($bumdesUnits * 20))),
                'metric' => $umkmActive.' UMKM aktif · '.$bumdesUnits.' unit BUMDes',
                'color' => 'amber',
            ],
            [
                'number' => 11,
                'title' => 'Kawasan Pemukiman Desa Berkelanjutan',
                'target' => 'Kepemilikan persil terdata & tertib tata ruang',
                'status_label' => $parcelCount > 0 ? 'Tertib Administrasi' : 'Pendataan Lahan',
                'score' => $parcelCount > 0 ? min(100, max(30, (int) round($parcelCount / 5))) : 20,
                'metric' => $parcelCount.' persil tanah terpetakan',
                'color' => 'teal',
            ],
            [
                'number' => 16,
                'title' => 'Perdamaian, Keadilan & Kelembagaan Tangguh',
                'target' => 'Layanan publik cepat, tanggap & transparan',
                'status_label' => $serviceCompletedTotal > 0 ? 'Layanan Prima' : 'Siap Melayani',
                'score' => min(100, max(30, 80 + ($complaintsWaiting === 0 ? 15 : -10))),
                'metric' => $serviceCompletedTotal.' layanan tuntas · '.($complaintsWaiting + $complaintsInProgress).' aduan aktif',
                'color' => 'sky',
            ],
        ];

        $criticalCount = collect($ewsAlerts)->where('level', 'CRITICAL')->count();
        $warningCount = collect($ewsAlerts)->where('level', 'WARNING')->count();
        $sdgsAvgScore = ! empty($sdgsScores) ? (int) round(collect($sdgsScores)->avg('score')) : 75;

        $visibility = [
            'population' => isset($sections['population']),
            'services' => isset($sections['services']) || $user->hasPermission('surat_keluar.view'),
            'finance' => isset($sections['finance']) || $user->hasPermission('pajak_retribusi.view'),
            'complaints' => isset($sections['complaints']),
            'spatial' => $user->hasPermission('tanah_di_desa.view') || $user->hasPermission('gis_wilayah.view') || $user->hasPermission('wilayah_administrasi.view'),
            'healthSocial' => $user->hasPermission('stunting.view') || $user->hasPermission('kesehatan_penduduk.view') || $user->hasPermission('bansos.view'),
            'economy' => $user->hasPermission('bumdes.view') || $user->hasPermission('pertanian.view') || $user->hasPermission('perikanan.view') || $user->hasPermission('pariwisata.view') || $user->hasPermission('umkm.view') || $user->hasPermission('aset_desa.view') || $user->hasPermission('inventaris_desa.view'),
            'archives' => $user->hasPermission('surat_masuk.view') || $user->hasPermission('arsip_digital.view'),
            'ews' => $user->hasPermission('stunting.view') || $user->hasPermission('pengaduan.view') || $user->hasPermission('tanah_di_desa.view') || $user->hasPermission('apbdes.view') || $user->hasPermission('pajak_retribusi.view') || $user->hasPermission('pelayanan_publik.view'),
            'sdgs' => isset($sections['population']) || $user->hasPermission('stunting.view') || $user->hasPermission('bansos.view') || $user->hasPermission('apbdes.view'),
        ];

        $kpis = array_values(array_filter([
            $visibility['population'] ? ['label' => 'Penduduk', 'value' => number_format($activeResidents, 0, ',', '.'), 'unit' => 'jiwa', 'icon' => 'users', 'tone' => 'emerald', 'page' => 'population_residents'] : null,
            $visibility['population'] ? ['label' => 'Kepala Keluarga', 'value' => number_format($activeCards, 0, ',', '.'), 'unit' => 'KK', 'icon' => 'family', 'tone' => 'teal', 'page' => 'population_family_cards'] : null,
            $visibility['services'] ? ['label' => 'Layanan Selesai', 'value' => number_format($serviceCompletedTotal ?: $serviceCompletedMonth, 0, ',', '.'), 'unit' => 'permohonan', 'icon' => 'file', 'tone' => 'sky', 'page' => 'public_service_applications'] : null,
            $user->hasPermission('apbdes.view') ? ['label' => 'Realisasi APBDes', 'value' => number_format($absorptionPct, 0, ',', '.').'%', 'unit' => 'serapan tahun ini', 'icon' => 'chart', 'tone' => 'lime', 'page' => 'finance_budget'] : null,
            $user->hasPermission('umkm.view') ? ['label' => 'UMKM Aktif', 'value' => number_format($umkmActive, 0, ',', '.'), 'unit' => 'usaha', 'icon' => 'building', 'tone' => 'amber', 'page' => 'umkm_businesses'] : null,
            $visibility['complaints'] ? ['label' => 'Pengaduan Terbuka', 'value' => number_format($complaintsWaiting + $complaintsInProgress, 0, ',', '.'), 'unit' => 'laporan', 'icon' => 'bell', 'tone' => 'rose', 'page' => 'complaint_list'] : null,
        ]));

        $followUps = array_values(array_filter([
            $visibility['services'] ? [
                'module' => 'Persuratan & Layanan',
                'icon' => 'file',
                'info' => ($servicePending + $serviceNeedsAction) > 0
                    ? ($servicePending + $serviceNeedsAction).' berkas menunggu verifikasi / tindak lanjut'
                    : 'Seluruh berkas layanan telah terverifikasi',
                'status' => ($servicePending + $serviceNeedsAction) > 0 ? 'Perlu verifikasi' : 'Terkendali',
                'tone' => ($servicePending + $serviceNeedsAction) > 0 ? 'amber' : 'emerald',
                'page' => 'public_service_applications',
            ] : null,
            $visibility['complaints'] ? [
                'module' => 'Pengaduan Masyarakat',
                'icon' => 'bell',
                'info' => ($complaintsWaiting + $complaintsInProgress) > 0
                    ? $complaintsWaiting.' menunggu tindak lanjut · '.$complaintsInProgress.' sedang diproses'
                    : 'Tidak ada antrean pengaduan terbuka',
                'status' => $complaintsWaiting > 0 ? 'Prioritas' : (($complaintsInProgress > 0) ? 'Diproses' : 'Terkendali'),
                'tone' => $complaintsWaiting > 0 ? 'rose' : (($complaintsInProgress > 0) ? 'amber' : 'emerald'),
                'page' => 'complaint_list',
            ] : null,
            $user->hasPermission('bansos.view') ? [
                'module' => 'Bantuan Sosial',
                'icon' => 'spark',
                'info' => $bansosPending > 0
                    ? $bansosPending.' pengajuan penerima perlu validasi'
                    : $bansosApproved.' penerima aktif telah tervalidasi',
                'status' => $bansosPending > 0 ? 'Tinjau' : 'Tervalidasi',
                'tone' => $bansosPending > 0 ? 'sky' : 'emerald',
                'page' => 'bansos_recipients',
            ] : null,
            $visibility['population'] ? [
                'module' => 'Kependudukan & KK',
                'icon' => 'users',
                'info' => $pendingResidents > 0
                    ? $pendingResidents.' data penduduk / mutasi menunggu verifikasi'
                    : number_format($activeResidents, 0, ',', '.').' penduduk aktif terverifikasi',
                'status' => $pendingResidents > 0 ? 'Perlu verifikasi' : 'Terverifikasi',
                'tone' => $pendingResidents > 0 ? 'amber' : 'emerald',
                'page' => 'population_residents',
            ] : null,
        ]));

        $dataQuality = array_values(array_filter([
            $visibility['population'] ? [
                'label' => 'Basis Data Kependudukan & KK',
                'detail' => $activeResidents > 0 ? $completenessPct.'% penduduk aktif telah terverifikasi' : 'Belum ada data penduduk',
                'status' => $activeResidents > 0 ? 'Terverifikasi' : 'Belum terisi',
                'connected' => $activeResidents > 0,
            ] : null,
            $visibility['archives'] ? [
                'label' => 'Persuratan & Arsip Digital',
                'detail' => ($incomingCount + $archiveCount) > 0 ? ($incomingCount + $archiveCount).' dokumen teregistrasi di sistem' : 'Siap menerima registrasi surat & arsip',
                'status' => ($incomingCount + $archiveCount) > 0 ? 'Aktif' : 'Siap digunakan',
                'connected' => ($incomingCount + $archiveCount) > 0,
            ] : null,
            $visibility['spatial'] ? [
                'label' => 'GIS Wilayah & Persil Tanah',
                'detail' => $parcelCount > 0 ? number_format($parcelCount, 0, ',', '.').' persil tanah desa tercatat' : 'Belum ada persil tanah terpetakan',
                'status' => $parcelCount > 0 ? 'Tersinkron' : 'Perlu pendataan',
                'connected' => $parcelCount > 0,
            ] : null,
            $user->hasPermission('apbdes.view') ? [
                'label' => 'APBDes & Buku Kas Desa',
                'detail' => $availableBudgets > 0 ? $availableBudgets.' desa memiliki APBDes disetujui ('.$now->year.')' : 'APBDes tahun '.$now->year.' belum disahkan',
                'status' => $availableBudgets > 0 ? 'Aktif' : 'Belum disahkan',
                'connected' => $availableBudgets > 0,
            ] : null,
        ]));

        $overview = [
            'visibility' => $visibility,
            'ews' => [
                'criticalCount' => $criticalCount,
                'warningCount' => $warningCount,
                'alerts' => $ewsAlerts,
            ],
            'sdgs' => [
                'score' => $sdgsAvgScore,
                'goals' => $sdgsScores,
            ],
            'kpis' => $kpis,
            'demographics' => [
                'total' => $activeResidents,
                'male' => $maleResidents,
                'female' => $femaleResidents,
                'malePct' => $malePct,
                'femalePct' => $femalePct,
                'completenessPct' => $completenessPct,
                'familyCards' => $activeCards,
                'pendingVerification' => $pendingResidents,
                ...$demographicBreakdowns,
            ],
            'serviceTrend' => [
                'months' => $trendMonths ?: [
                    ['label' => 'Jun', 'count' => 0],
                    ['label' => 'Jul', 'count' => 0],
                    ['label' => 'Ags', 'count' => 0],
                    ['label' => 'Sep', 'count' => 0],
                    ['label' => 'Okt', 'count' => 0],
                    ['label' => 'Nov', 'count' => 0],
                ],
                'completed' => $serviceCompletedTotal ?: $serviceCompletedMonth,
                'processing' => $servicePending,
                'needsAction' => $serviceNeedsAction,
                'avgLabel' => $serviceCompletedMonth > 0 ? 'Rata-rata penyelesaian < 1 hari kerja' : 'Siap memproses permohonan layanan warga',
            ],
            'finance' => [
                'available' => $availableBudgets > 0,
                'budgetShort' => $this->shortRupiah($budgetAmount),
                'realizationShort' => $this->shortRupiah($realizationAmount),
                'budgetFull' => $this->rupiah($budgetAmount),
                'realizationFull' => $this->rupiah($realizationAmount),
                'absorptionPct' => min(100, (int) round($absorptionPct)),
                'absorptionText' => number_format($absorptionPct, 1, ',', '.').'%',
                'bidang' => $bidangBreakdown,
                'taxPct' => $taxPct,
            ],
            'spatial' => [
                'parcelCount' => $parcelCount,
                'villageCount' => (clone $villages)->count(),
                'posyanduCount' => $posyanduActive,
                'umkmCount' => $umkmActive,
                'agriLandsCount' => $user->hasPermission('pertanian.view') ? AgricultureLand::query()->whereIn('village_id', clone $ids)->count() : 0,
            ],
            'healthSocial' => [
                'posyanduActive' => $posyanduActive,
                'monitoredChildren' => $monitoredChildren,
                'stuntingFollowUp' => $stuntingFollowUp,
                'bansosRecipients' => $bansosApproved,
            ],
            'economy' => [
                'bumdesUnits' => $bumdesUnits,
                'agricultureAreaHa' => number_format($agriAreaHa, $agriAreaHa == (int) $agriAreaHa ? 0 : 1, ',', '.'),
                'fisheryGroups' => $fisheryGroups,
                'tourismDestinations' => $tourismDestinations,
                'recordedAssets' => $recordedAssets,
            ],
            'followUps' => $followUps,
            'dataQuality' => $dataQuality,
        ];

        return [
            'sections' => $sections,
            'overview' => $overview,
            'updatedAt' => $now->format('d/m/Y H:i').' WITA',
        ];
    }

    private function section(string $title, string $period, string $page, array $metrics): array
    {
        return compact('title', 'period', 'page', 'metrics');
    }

    private function rupiah(int $cents): string
    {
        return 'Rp '.number_format($cents / 100, 2, ',', '.');
    }

    private function shortRupiah(int $cents): string
    {
        $rupiah = $cents / 100;
        if ($rupiah >= 1_000_000_000) {
            return 'Rp'.number_format($rupiah / 1_000_000_000, 2, ',', '.').' M';
        }
        if ($rupiah >= 1_000_000) {
            return 'Rp'.number_format($rupiah / 1_000_000, 1, ',', '.').' Jt';
        }

        return 'Rp'.number_format($rupiah, 0, ',', '.');
    }

    private function emptyDemographicsBreakdown(): array
    {
        return [
            'ageGroups' => [],
            'ageSummary' => [
                'averageAge' => 0.0,
                'productiveCount' => 0,
                'productivePct' => 0,
                'schoolAgeCount' => 0,
                'elderlyCount' => 0,
            ],
            'education' => [],
            'educationSummary' => [
                'studentCount' => 0,
                'scholarshipCount' => 0,
            ],
            'income' => [],
            'incomeSummary' => [
                'earnerCount' => 0,
                'averageShort' => 'Rp0',
                'averageFull' => 'Rp0',
            ],
            'employment' => [],
            'marital' => [],
            'religion' => [],
            'bpjs' => [],
            'disabilityCount' => 0,
        ];
    }

    private function computeDemographicsBreakdown(Builder $verifiedResidentsQuery, CarbonInterface $now): array
    {
        $rows = $verifiedResidentsQuery->get([
            'birth_date',
            'gender',
            'education',
            'monthly_income',
            'employment_status',
            'marital_status',
            'religion',
            'bpjs_status',
            'has_disability',
            'has_scholarship',
        ]);

        $total = $rows->count();
        if ($total === 0) {
            return $this->emptyDemographicsBreakdown();
        }

        $ageBuckets = [
            'balita' => ['label' => '0–5 th', 'sublabel' => 'Balita', 'total' => 0, 'male' => 0, 'female' => 0],
            'anak' => ['label' => '6–12 th', 'sublabel' => 'Anak', 'total' => 0, 'male' => 0, 'female' => 0],
            'remaja' => ['label' => '13–17 th', 'sublabel' => 'Remaja', 'total' => 0, 'male' => 0, 'female' => 0],
            'pemuda' => ['label' => '18–30 th', 'sublabel' => 'Pemuda', 'total' => 0, 'male' => 0, 'female' => 0],
            'produktif' => ['label' => '31–45 th', 'sublabel' => 'Produktif', 'total' => 0, 'male' => 0, 'female' => 0],
            'pralansia' => ['label' => '46–59 th', 'sublabel' => 'Pra-Lansia', 'total' => 0, 'male' => 0, 'female' => 0],
            'lansia' => ['label' => '60+ th', 'sublabel' => 'Lansia', 'total' => 0, 'male' => 0, 'female' => 0],
        ];

        $ageSum = 0;
        $ageKnownCount = 0;
        $productiveCount = 0;
        $schoolAgeCount = 0;
        $elderlyCount = 0;

        $educationCounts = [
            'NONE' => 0,
            'ELEMENTARY' => 0,
            'JUNIOR_HIGH' => 0,
            'SENIOR_HIGH' => 0,
            'DIPLOMA' => 0,
            'BACHELOR' => 0,
            'POSTGRADUATE' => 0,
            'UNSET' => 0,
        ];
        $studentCount = 0;
        $scholarshipCount = 0;

        $incomeCounts = [
            'zero' => 0,
            'under_1m' => 0,
            '1m_to_2_5m' => 0,
            '2_5m_to_5m' => 0,
            'above_5m' => 0,
            'unset' => 0,
        ];
        $incomeSum = 0;
        $earnerCount = 0;

        $employmentCounts = [
            'EMPLOYED' => 0,
            'STUDENT' => 0,
            'HOMEMAKER' => 0,
            'UNEMPLOYED' => 0,
            'RETIRED' => 0,
            'UNSET' => 0,
        ];

        $maritalCounts = [
            'SINGLE' => 0,
            'MARRIED' => 0,
            'DIVORCED' => 0,
            'WIDOWED' => 0,
            'UNSET' => 0,
        ];

        $religionCounts = [
            'ISLAM' => 0,
            'PROTESTANT' => 0,
            'CATHOLIC' => 0,
            'HINDU' => 0,
            'BUDDHIST' => 0,
            'CONFUCIAN' => 0,
            'BELIEF' => 0,
            'UNSET' => 0,
        ];

        $bpjsCounts = [
            'PBI' => 0,
            'NON_PBI' => 0,
            'TIDAK_ADA' => 0,
            'UNSET' => 0,
        ];
        $disabilityCount = 0;

        foreach ($rows as $row) {
            if ($row->birth_date) {
                $age = max(0, (int) Carbon::parse($row->birth_date)->diffInYears($now));
                $ageSum += $age;
                $ageKnownCount++;

                if ($age >= 15 && $age <= 64) {
                    $productiveCount++;
                }
                if ($age >= 6 && $age <= 18) {
                    $schoolAgeCount++;
                }
                if ($age >= 60) {
                    $elderlyCount++;
                }

                $bucketKey = match (true) {
                    $age <= 5 => 'balita',
                    $age <= 12 => 'anak',
                    $age <= 17 => 'remaja',
                    $age <= 30 => 'pemuda',
                    $age <= 45 => 'produktif',
                    $age <= 59 => 'pralansia',
                    default => 'lansia',
                };
                $ageBuckets[$bucketKey]['total']++;
                if ($row->gender === 'MALE') {
                    $ageBuckets[$bucketKey]['male']++;
                } elseif ($row->gender === 'FEMALE') {
                    $ageBuckets[$bucketKey]['female']++;
                }
            }

            $eduKey = array_key_exists((string) $row->education, $educationCounts) ? (string) $row->education : 'UNSET';
            $educationCounts[$eduKey]++;

            if ($row->employment_status === 'STUDENT') {
                $studentCount++;
            }
            if ($row->has_scholarship) {
                $scholarshipCount++;
            }

            if ($row->monthly_income === null) {
                $incomeCounts['unset']++;
            } else {
                $income = (int) $row->monthly_income;
                if ($income <= 0) {
                    $incomeCounts['zero']++;
                } elseif ($income < 1_000_000) {
                    $incomeCounts['under_1m']++;
                    $incomeSum += $income;
                    $earnerCount++;
                } elseif ($income < 2_500_000) {
                    $incomeCounts['1m_to_2_5m']++;
                    $incomeSum += $income;
                    $earnerCount++;
                } elseif ($income < 5_000_000) {
                    $incomeCounts['2_5m_to_5m']++;
                    $incomeSum += $income;
                    $earnerCount++;
                } else {
                    $incomeCounts['above_5m']++;
                    $incomeSum += $income;
                    $earnerCount++;
                }
            }

            $empKey = array_key_exists((string) $row->employment_status, $employmentCounts) ? (string) $row->employment_status : 'UNSET';
            $employmentCounts[$empKey]++;

            $marKey = array_key_exists((string) $row->marital_status, $maritalCounts) ? (string) $row->marital_status : 'UNSET';
            $maritalCounts[$marKey]++;

            $relKey = array_key_exists((string) $row->religion, $religionCounts) ? (string) $row->religion : 'UNSET';
            $religionCounts[$relKey]++;

            $bpjsKey = array_key_exists((string) $row->bpjs_status, $bpjsCounts) ? (string) $row->bpjs_status : 'UNSET';
            $bpjsCounts[$bpjsKey]++;

            if ($row->has_disability) {
                $disabilityCount++;
            }
        }

        $ageGroups = [];
        foreach ($ageBuckets as $key => $bucket) {
            $ageGroups[] = [
                'key' => $key,
                'label' => $bucket['label'],
                'sublabel' => $bucket['sublabel'],
                'total' => $bucket['total'],
                'male' => $bucket['male'],
                'female' => $bucket['female'],
                'pct' => (int) round(($bucket['total'] / $total) * 100),
            ];
        }

        $educationMeta = [
            'NONE' => ['label' => 'Tidak/Belum Sekolah', 'color' => 'bg-stone-400'],
            'ELEMENTARY' => ['label' => 'SD/Sederajat', 'color' => 'bg-amber-500'],
            'JUNIOR_HIGH' => ['label' => 'SMP/Sederajat', 'color' => 'bg-sky-500'],
            'SENIOR_HIGH' => ['label' => 'SMA/Sederajat', 'color' => 'bg-emerald-500'],
            'DIPLOMA' => ['label' => 'Diploma', 'color' => 'bg-teal-500'],
            'BACHELOR' => ['label' => 'Sarjana (S1)', 'color' => 'bg-indigo-500'],
            'POSTGRADUATE' => ['label' => 'Pascasarjana', 'color' => 'bg-violet-600'],
            'UNSET' => ['label' => 'Belum Diisi', 'color' => 'bg-stone-300'],
        ];
        $education = $this->formatDistributionItems($educationCounts, $educationMeta, $total, dropEmptyUnset: true);

        $incomeMeta = [
            'zero' => ['label' => 'Tidak / Rp0', 'color' => 'bg-stone-400'],
            'under_1m' => ['label' => '< Rp1 Jt', 'color' => 'bg-amber-500'],
            '1m_to_2_5m' => ['label' => 'Rp1–2,5 Jt', 'color' => 'bg-lime-500'],
            '2_5m_to_5m' => ['label' => 'Rp2,5–5 Jt', 'color' => 'bg-emerald-500'],
            'above_5m' => ['label' => '> Rp5 Jt', 'color' => 'bg-teal-600'],
            'unset' => ['label' => 'Belum Diisi', 'color' => 'bg-stone-300'],
        ];
        $income = $this->formatDistributionItems($incomeCounts, $incomeMeta, $total, dropEmptyUnset: true, unsetKey: 'unset');

        $employmentMeta = [
            'EMPLOYED' => ['label' => 'Bekerja / Berpenghasilan', 'color' => 'bg-emerald-500'],
            'STUDENT' => ['label' => 'Pelajar / Mahasiswa', 'color' => 'bg-sky-500'],
            'HOMEMAKER' => ['label' => 'Mengurus Rumah Tangga', 'color' => 'bg-amber-500'],
            'UNEMPLOYED' => ['label' => 'Tidak / Belum Bekerja', 'color' => 'bg-rose-500'],
            'RETIRED' => ['label' => 'Pensiunan', 'color' => 'bg-violet-500'],
            'UNSET' => ['label' => 'Belum Diisi', 'color' => 'bg-stone-300'],
        ];
        $employment = $this->formatDistributionItems($employmentCounts, $employmentMeta, $total, dropEmptyUnset: true);

        $maritalMeta = [
            'MARRIED' => ['label' => 'Kawin', 'color' => 'bg-emerald-500'],
            'SINGLE' => ['label' => 'Belum Kawin', 'color' => 'bg-sky-500'],
            'DIVORCED' => ['label' => 'Cerai Hidup', 'color' => 'bg-amber-500'],
            'WIDOWED' => ['label' => 'Cerai Mati', 'color' => 'bg-rose-500'],
            'UNSET' => ['label' => 'Belum Diisi', 'color' => 'bg-stone-300'],
        ];
        $marital = $this->formatDistributionItems($maritalCounts, $maritalMeta, $total, dropEmptyUnset: true);

        $religionMeta = [
            'ISLAM' => ['label' => 'Islam', 'color' => 'bg-emerald-600'],
            'PROTESTANT' => ['label' => 'Kristen', 'color' => 'bg-sky-500'],
            'CATHOLIC' => ['label' => 'Katolik', 'color' => 'bg-indigo-500'],
            'HINDU' => ['label' => 'Hindu', 'color' => 'bg-amber-500'],
            'BUDDHIST' => ['label' => 'Buddha', 'color' => 'bg-lime-600'],
            'CONFUCIAN' => ['label' => 'Khonghucu', 'color' => 'bg-rose-500'],
            'BELIEF' => ['label' => 'Kepercayaan', 'color' => 'bg-teal-500'],
            'UNSET' => ['label' => 'Belum Diisi', 'color' => 'bg-stone-300'],
        ];
        $religion = $this->formatDistributionItems($religionCounts, $religionMeta, $total, dropEmptyUnset: true);

        $bpjsMeta = [
            'PBI' => ['label' => 'BPJS PBI (Subsidi)', 'color' => 'bg-emerald-500'],
            'NON_PBI' => ['label' => 'BPJS Non-PBI / Mandiri', 'color' => 'bg-sky-500'],
            'TIDAK_ADA' => ['label' => 'Belum Terdaftar BPJS', 'color' => 'bg-amber-500'],
            'UNSET' => ['label' => 'Belum Diisi', 'color' => 'bg-stone-300'],
        ];
        $bpjs = $this->formatDistributionItems($bpjsCounts, $bpjsMeta, $total, dropEmptyUnset: true);

        $avgIncomeRupiah = $earnerCount > 0 ? (int) round($incomeSum / $earnerCount) : 0;

        return [
            'ageGroups' => $ageGroups,
            'ageSummary' => [
                'averageAge' => $ageKnownCount > 0 ? round($ageSum / $ageKnownCount, 1) : 0.0,
                'productiveCount' => $productiveCount,
                'productivePct' => (int) round(($productiveCount / $total) * 100),
                'schoolAgeCount' => $schoolAgeCount,
                'elderlyCount' => $elderlyCount,
            ],
            'education' => $education,
            'educationSummary' => [
                'studentCount' => $studentCount,
                'scholarshipCount' => $scholarshipCount,
            ],
            'income' => $income,
            'incomeSummary' => [
                'earnerCount' => $earnerCount,
                'averageShort' => $this->shortRupiah($avgIncomeRupiah * 100),
                'averageFull' => 'Rp '.number_format($avgIncomeRupiah, 0, ',', '.'),
            ],
            'employment' => $employment,
            'marital' => $marital,
            'religion' => $religion,
            'bpjs' => $bpjs,
            'disabilityCount' => $disabilityCount,
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, array{label: string, color: string}>  $meta
     * @return array<int, array{key: string, label: string, count: int, pct: int, color: string}>
     */
    private function formatDistributionItems(
        array $counts,
        array $meta,
        int $total,
        bool $dropEmptyUnset = false,
        string $unsetKey = 'UNSET'
    ): array {
        $items = [];
        foreach ($meta as $key => $info) {
            $count = $counts[$key] ?? 0;
            if ($dropEmptyUnset && $key === $unsetKey && $count === 0) {
                continue;
            }
            $items[] = [
                'key' => $key,
                'label' => $info['label'],
                'count' => $count,
                'pct' => $total > 0 ? (int) round(($count / $total) * 100) : 0,
                'color' => $info['color'],
            ];
        }

        return $items;
    }
}
