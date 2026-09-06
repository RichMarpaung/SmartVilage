<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\LetterNumberSequence;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenuePayment;
use App\Models\VillageRevenueType;
use App\Support\AdministrationScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageVillageRevenue
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function createType(User $actor, array $data): VillageRevenueType
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        $villageId = (int) $data['village_id'];
        $this->authorizeVillage($actor, $villageId);

        $code = Str::of($data['code'])->ascii()->upper()->replaceMatches('/[^A-Z0-9]+/', '_')->trim('_')->toString();
        if ($code === '' || VillageRevenueType::query()->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $villageId))->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['type.code' => 'Kode jenis pungutan sudah digunakan atau tidak valid.']);
        }

        $type = VillageRevenueType::query()->create([
            'village_id' => $villageId,
            'code' => $code,
            'name' => $data['name'],
            'category' => $data['category'],
            'billing_cycle' => $data['billing_cycle'],
            'object_number_label' => $data['object_number_label'] ?? null,
            'description' => $data['description'] ?? null,
            'is_system' => false,
            'is_active' => true,
        ]);

        $this->activity->handle($actor, 'village_revenue.type_created', 'Menambahkan jenis pajak/retribusi '.$type->name.'.', $type, null, $type->toArray(), $villageId);

        return $type;
    }

    public function updateType(User $actor, VillageRevenueType $type, array $data): VillageRevenueType
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        abort_if($type->is_system || ! $type->village_id, 403, 'Jenis pungutan bawaan tidak dapat diubah.');
        $this->authorizeVillage($actor, (int) $type->village_id);

        $villageId = (int) $data['village_id'];
        $this->authorizeVillage($actor, $villageId);
        $code = Str::of($data['code'])->ascii()->upper()->replaceMatches('/[^A-Z0-9]+/', '_')->trim('_')->toString();
        $duplicate = VillageRevenueType::query()
            ->whereKeyNot($type->getKey())
            ->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $villageId))
            ->where('code', $code)
            ->exists();

        if ($code === '' || $duplicate) {
            throw ValidationException::withMessages(['type.code' => 'Kode jenis pungutan sudah digunakan atau tidak valid.']);
        }

        $before = $type->toArray();
        $type->update([
            'village_id' => $villageId,
            'code' => $code,
            'name' => $data['name'],
            'category' => $data['category'],
            'billing_cycle' => $data['billing_cycle'],
            'object_number_label' => $data['object_number_label'] ?? null,
            'description' => $data['description'] ?? null,
        ]);
        $this->activity->handle($actor, 'village_revenue.type_updated', 'Memperbarui jenis pajak/retribusi '.$type->name.'.', $type, $before, $type->fresh()->toArray(), $villageId);

        return $type->fresh();
    }

    public function toggleTypeStatus(User $actor, VillageRevenueType $type): VillageRevenueType
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        abort_if($type->is_system || ! $type->village_id, 403, 'Jenis pungutan bawaan tidak dapat dinonaktifkan.');
        $this->authorizeVillage($actor, (int) $type->village_id);

        $before = $type->toArray();
        $type->update(['is_active' => ! $type->is_active]);
        $this->activity->handle($actor, 'village_revenue.type_status_updated', ($type->is_active ? 'Mengaktifkan' : 'Menonaktifkan').' jenis pajak/retribusi '.$type->name.'.', $type, $before, $type->fresh()->toArray(), (int) $type->village_id);

        return $type->fresh();
    }

    public function createBill(User $actor, array $data): VillageRevenueBill
    {
        $this->authorize($actor, 'pajak_retribusi.manage');

        return DB::transaction(function () use ($actor, $data): VillageRevenueBill {
            [$villageId, $resident, $card] = $this->resolveSubject($data);
            $this->authorizeVillage($actor, $villageId);

            $type = VillageRevenueType::query()->whereKey($data['revenue_type_id'])->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $villageId))->firstOrFail();
            $year = (int) $data['tax_year'];
            $number = $this->nextNumber($villageId, 'REVENUE_BILL', $year);
            $subjectName = $resident?->full_name ?? ('KK '.$card->number.($card->head?->full_name ? ' · '.$card->head->full_name : ''));
            $identifier = $resident?->nik ?? $card->number;

            $bill = VillageRevenueBill::query()->create([
                'village_id' => $villageId,
                'revenue_type_id' => $type->id,
                'resident_id' => $resident?->id,
                'family_card_id' => $card?->id,
                'bill_number' => sprintf('TAG/%d/%06d', $year, $number),
                'subject_name' => $subjectName,
                'subject_identifier' => $identifier,
                'object_number' => $data['object_number'] ?? null,
                'tax_year' => $year,
                'period' => $data['period'] ?? null,
                'amount_due' => $data['amount_due'],
                'due_date' => $data['due_date'],
                'status' => 'UNPAID',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->activity->handle($actor, 'village_revenue.bill_created', 'Membuat tagihan '.$bill->bill_number.' untuk '.$subjectName.'.', $bill, null, $bill->toArray(), $villageId);

            return $bill;
        });
    }

    public function recordPayment(User $actor, VillageRevenueBill $bill, array $data): VillageRevenuePayment
    {
        $this->authorize($actor, 'pajak_retribusi.payment');
        $this->authorizeVillage($actor, (int) $bill->village_id);

        return DB::transaction(function () use ($actor, $bill, $data): VillageRevenuePayment {
            $lockedBill = VillageRevenueBill::query()->lockForUpdate()->findOrFail($bill->id);
            if (in_array($lockedBill->status, ['PAID', 'CANCELLED'], true)) {
                throw ValidationException::withMessages(['payment.amount' => 'Tagihan ini tidak dapat menerima pembayaran lagi.']);
            }

            $outstanding = $lockedBill->outstandingAmount();
            $amount = (float) $data['amount'];
            if ($amount <= 0 || $amount > $outstanding) {
                throw ValidationException::withMessages(['payment.amount' => 'Nominal pembayaran harus lebih dari nol dan tidak melebihi sisa tagihan.']);
            }

            $paidAt = now()->parse($data['paid_at']);
            $number = $this->nextNumber($lockedBill->village_id, 'REVENUE_PAYMENT', (int) $paidAt->format('Y'));
            $payment = $lockedBill->payments()->create([
                'receipt_number' => sprintf('BYR/%s/%06d', $paidAt->format('Y'), $number),
                'paid_at' => $paidAt->toDateString(),
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'reference_number' => $data['reference_number'] ?? null,
                'proof_disk' => $data['proof_disk'] ?? null,
                'proof_path' => $data['proof_path'] ?? null,
                'proof_original_name' => $data['proof_original_name'] ?? null,
                'notes' => $data['notes'] ?? null,
                'received_by' => $actor->id,
            ]);

            $newOutstanding = max(0, $outstanding - $amount);
            $lockedBill->update(['status' => $newOutstanding < 0.01 ? 'PAID' : 'PARTIAL']);
            $this->activity->handle($actor, 'village_revenue.payment_recorded', 'Mencatat pembayaran '.$payment->receipt_number.' untuk '.$lockedBill->bill_number.'.', $payment, null, $payment->toArray(), $lockedBill->village_id);

            return $payment;
        });
    }

    public function cancelBill(User $actor, VillageRevenueBill $bill, string $reason): void
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        $this->authorizeVillage($actor, (int) $bill->village_id);
        if ($bill->payments()->exists()) {
            throw ValidationException::withMessages(['cancellationReason' => 'Tagihan yang sudah memiliki pembayaran tidak dapat dibatalkan.']);
        }

        $bill->update(['status' => 'CANCELLED', 'cancelled_by' => $actor->id, 'cancelled_at' => now(), 'cancellation_reason' => $reason]);
        $this->activity->handle($actor, 'village_revenue.bill_cancelled', 'Membatalkan tagihan '.$bill->bill_number.'.', $bill, null, $bill->fresh()->toArray(), $bill->village_id);
    }

    private function resolveSubject(array $data): array
    {
        if (($data['subject_type'] ?? null) === 'RESIDENT') {
            $resident = Resident::query()->findOrFail($data['subject_id']);

            return [(int) $resident->village_id, $resident, null];
        }

        $card = FamilyCard::query()->with('head')->findOrFail($data['subject_id']);

        return [(int) $card->village_id, null, $card];
    }

    private function nextNumber(int $villageId, string $type, int $year): int
    {
        $sequence = LetterNumberSequence::query()->lockForUpdate()->firstOrCreate(
            ['village_id' => $villageId, 'type' => $type, 'year' => $year],
            ['current_number' => 0],
        );
        $sequence->increment('current_number');

        return (int) $sequence->fresh()->current_number;
    }

    private function authorize(User $actor, string $permission): void
    {
        if (! $actor->hasPermission($permission)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk tindakan ini.');
        }
    }

    private function authorizeVillage(User $actor, int $villageId): void
    {
        if (! $this->scope->allowsVillage($actor, $villageId)) {
            throw new AuthorizationException('Data berada di luar cakupan wilayah Anda.');
        }
    }
}
