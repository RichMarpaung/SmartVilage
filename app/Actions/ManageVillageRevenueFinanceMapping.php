<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageBudgetLine;
use App\Models\VillageRevenueFinanceMapping;
use App\Models\VillageRevenueType;
use App\Models\VillageRevenueTypeSetting;
use App\Support\AdministrationScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageVillageRevenueFinanceMapping
{
    public function __construct(
        private AdministrationScope $scope,
        private RecordUserActivity $activity,
    ) {}

    public function save(User $actor, VillageRevenueType $type, int $villageId, int $budgetLineId): VillageRevenueFinanceMapping
    {
        $this->authorize($actor, 'pajak_retribusi.configure', $villageId);
        $setting = $this->validatedSetting($type, $villageId);
        $line = VillageBudgetLine::query()->with(['budget.fiscalYear', 'accountCode'])->find($budgetLineId);
        if (! $line || (int) $line->budget->village_id !== $villageId || $line->budget->status !== 'APPROVED'
            || $line->budget->fiscalYear->status !== 'OPEN' || $line->accountCode->type !== 'RECEIPT'
            || ! $line->accountCode->is_active || ! $line->accountCode->is_postable) {
            throw ValidationException::withMessages(['village_budget_line_id' => 'Pilih akun penerimaan dari APBDes desa yang telah disetujui dan tahun anggarannya masih terbuka.']);
        }

        return DB::transaction(function () use ($actor, $type, $villageId, $line, $setting): VillageRevenueFinanceMapping {
            $mapping = VillageRevenueFinanceMapping::query()->lockForUpdate()->firstOrNew([
                'village_id' => $villageId,
                'revenue_type_id' => $type->id,
                'fiscal_year_id' => $line->budget->fiscal_year_id,
            ]);
            $before = $mapping->exists ? $mapping->only(['village_budget_line_id', 'is_active', 'approved_by', 'approved_at']) : null;
            $mapping->fill([
                'village_budget_line_id' => $line->id,
                'is_active' => true,
                'valid_from' => $line->budget->fiscalYear->starts_at,
                'valid_until' => $line->budget->fiscalYear->ends_at,
                'created_by' => $actor->id,
                'approved_by' => null,
                'approved_at' => null,
            ])->save();
            $this->activity->handle($actor, 'VILLAGE_REVENUE_FINANCE_MAPPING_SAVED', 'Usulan mapping akun penerimaan Pajak & Retribusi disimpan.', $mapping, $before, [
                'revenue_type_id' => $setting->revenue_type_id,
                'village_budget_line_id' => $line->id,
                'fiscal_year_id' => $line->budget->fiscal_year_id,
            ], $villageId);

            return $mapping->fresh();
        });
    }

    public function approve(User $actor, VillageRevenueFinanceMapping $mapping): VillageRevenueFinanceMapping
    {
        $this->authorize($actor, 'pajak_retribusi.approve_finance_mapping', (int) $mapping->village_id);

        return DB::transaction(function () use ($actor, $mapping): VillageRevenueFinanceMapping {
            $locked = VillageRevenueFinanceMapping::query()->with(['revenueType', 'fiscalYear', 'budgetLine.budget', 'budgetLine.accountCode'])
                ->lockForUpdate()->findOrFail($mapping->id);
            if ((int) $locked->created_by === (int) $actor->id) {
                throw ValidationException::withMessages(['mapping' => 'Pengusul mapping tidak boleh menyetujui usulannya sendiri.']);
            }
            $this->validatedSetting($locked->revenueType, (int) $locked->village_id);
            if ($locked->fiscalYear->status !== 'OPEN' || $locked->budgetLine->budget->status !== 'APPROVED'
                || (int) $locked->budgetLine->budget->village_id !== (int) $locked->village_id
                || $locked->budgetLine->accountCode->type !== 'RECEIPT') {
                throw ValidationException::withMessages(['mapping' => 'Mapping tidak lagi sesuai dengan APBDes aktif dan harus diperbarui.']);
            }
            $locked->update(['approved_by' => $actor->id, 'approved_at' => now(), 'is_active' => true]);
            $this->activity->handle($actor, 'VILLAGE_REVENUE_FINANCE_MAPPING_APPROVED', 'Mapping akun penerimaan Pajak & Retribusi disetujui.', $locked, ['approved_at' => null], ['approved_at' => $locked->approved_at], (int) $locked->village_id);

            return $locked->fresh();
        });
    }

    private function validatedSetting(VillageRevenueType $type, int $villageId): VillageRevenueTypeSetting
    {
        if ($type->authority_type !== 'VILLAGE_LEVY') {
            throw ValidationException::withMessages(['revenue_type_id' => 'Pajak regional atau referensi eksternal tidak boleh menjadi penerimaan desa.']);
        }
        $setting = VillageRevenueTypeSetting::query()->where('village_id', $villageId)->where('revenue_type_id', $type->id)
            ->where('is_enabled', true)->where('is_payable_in_village', true)->where('review_status', 'APPROVED')->first();
        if (! $setting) {
            throw ValidationException::withMessages(['revenue_type_id' => 'Kewenangan pemungutan retribusi desa belum aktif dan disetujui.']);
        }

        return $setting;
    }

    private function authorize(User $actor, string $permission, int $villageId): void
    {
        if (! $actor->hasPermission($permission) || ! $actor->hasPermission('apbdes.view') || ! $this->scope->allowsVillage($actor, $villageId)) {
            throw new AuthorizationException('Anda tidak memiliki akses mengelola mapping penerimaan ini.');
        }
    }
}
