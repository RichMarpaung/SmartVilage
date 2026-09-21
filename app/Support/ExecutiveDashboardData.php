<?php

namespace App\Support;

use App\Models\BirthRegistration;
use App\Models\Complaint;
use App\Models\DeathRegistration;
use App\Models\FamilyCard;
use App\Models\MovementRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudget;
use App\Models\VillageBudgetLine;
use App\Models\VillageFinanceTransactionLine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ExecutiveDashboardData
{
    public function villages(User $user): Builder
    {
        abort_if($user->isCitizen() || ! $user->is_active, 403);

        return app(AdministrationScope::class)->apply($user, Village::query(), 'villages.id');
    }

    public function data(User $user, ?int $villageId = null): array
    {
        $villages = $this->villages($user);
        if ($villageId !== null) {
            abort_unless((clone $villages)->whereKey($villageId)->exists(), 403);
            $villages->whereKey($villageId);
        }
        $ids = $villages->select('villages.id');
        $now = LocalTime::now();
        $sections = [];
        if ($user->hasPermission('population.view')) {
            $scope = app(PopulationScope::class);
            $residents = $scope->applyResidents($user, Resident::query())->whereIn('village_id', clone $ids)
                ->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE');
            $cards = $scope->applyFamilyCards($user, FamilyCard::query())->whereIn('village_id', clone $ids)->where('status', 'ACTIVE');
            $sections['population'] = $this->section('Kependudukan', 'Saat ini', 'population_residents', [
                'Penduduk aktif' => $residents->count(), 'KK aktif' => $cards->count(),
            ]);
        }
        // Service workflows currently support village-wide and regional access only.
        if ($user->hasPermission('pelayanan_publik.view') && ($user->hasActiveRole('super_admin') || in_array($user->scope_type, ['village', 'district', 'regency'], true))) {
            $queries = [
                BirthRegistration::query()->whereHas('familyCard', fn (Builder $q) => $q->whereIn('village_id', clone $ids)),
                DeathRegistration::query()->whereHas('resident', fn (Builder $q) => $q->whereIn('village_id', clone $ids)),
                MovementRegistration::query()->where(fn (Builder $q) => $q->whereIn('origin_village_id', clone $ids)->orWhereIn('destination_village_id', clone $ids)),
            ];
            $pending = $completed = 0;
            foreach ($queries as $query) {
                $pending += (clone $query)->whereIn('status', ['PENDING', 'VERIFIED'])->count();
                $completed += (clone $query)->where('status', 'APPROVED')
                    ->where('approved_at', '>=', $now->startOfMonth()->utc())->where('approved_at', '<=', $now->utc())->count();
            }
            $sections['services'] = $this->section('Pelayanan', 'Kelahiran, kematian, dan perpindahan', 'public_service_applications', [
                'Perlu diproses · saat ini' => $pending, 'Selesai · bulan ini' => $completed,
            ]);
        }
        if ($user->hasPermission('apbdes.view')) {
            $budgets = app(FinanceScope::class)->apply($user, VillageBudget::query())->whereIn('village_id', clone $ids)
                ->where('status', 'APPROVED')->whereHas('fiscalYear', fn (Builder $q) => $q->where('year', $now->year));
            $budgetIds = (clone $budgets)->select('village_budgets.id');
            $lines = VillageBudgetLine::query()->whereIn('village_budget_id', $budgetIds)
                ->whereHas('accountCode', fn (Builder $q) => $q->where('type', 'EXPENSE'));
            $amount = Money::toCents((clone $lines)->sum('amount'));
            $realization = VillageFinanceTransactionLine::query()
                ->join('village_finance_transactions as tx', 'tx.id', '=', 'village_finance_transaction_lines.village_finance_transaction_id')
                ->whereIn('village_finance_transaction_lines.village_budget_line_id', (clone $lines)->select('village_budget_lines.id'))
                ->whereIn('tx.village_id', clone $ids)->where('tx.transaction_type', 'EXPENSE')
                ->whereIn('tx.status', ['POSTED', 'REVERSED'])
                ->whereBetween('tx.transaction_date', [$now->startOfYear()->toDateString(), $now->toDateString()])
                ->sum(DB::raw('CASE WHEN tx.reversal_of_id IS NULL THEN village_finance_transaction_lines.amount ELSE -village_finance_transaction_lines.amount END'));
            $realization = Money::toCents($realization);
            $available = $budgets->count();
            $sections['finance'] = $this->section('Keuangan', 'Tahun anggaran '.$now->year.' · sampai '.$now->format('d/m/Y'), 'finance_budget', [
                'Anggaran belanja disetujui' => $available ? $this->rupiah($amount) : 'Belum tersedia',
                'Realisasi belanja' => $available ? $this->rupiah($realization) : 'Belum tersedia',
                'Serapan anggaran' => $amount > 0 ? number_format($realization / $amount * 100, 1, ',', '.').'%' : 'Belum dapat dihitung',
            ]);
            $sections['finance']['note'] = $available.' desa memiliki anggaran disetujui.';
        }
        if ($user->hasPermission('pengaduan.view')) {
            $query = app(ComplaintScope::class)->apply($user, Complaint::query())->whereIn('village_id', clone $ids);
            $sections['complaints'] = $this->section('Pengaduan', 'Saat ini', 'complaint_dashboard', [
                'Menunggu tindak lanjut' => (clone $query)->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED'])->count(),
                'Sedang diproses' => (clone $query)->whereIn('status', ['IN_PROGRESS', 'REOPENED'])->count(),
            ]);
        }

        return ['sections' => $sections, 'updatedAt' => $now->format('d/m/Y H:i').' WITA'];
    }

    private function section(string $title, string $period, string $page, array $metrics): array
    {
        return compact('title', 'period', 'page', 'metrics');
    }

    private function rupiah(int $cents): string
    {
        return 'Rp '.number_format($cents / 100, 2, ',', '.');
    }
}
