<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\LetterNumberSequence;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageRegulation;
use App\Models\VillageRevenueBill;
use App\Models\VillageRevenuePayment;
use App\Models\VillageRevenueType;
use App\Models\VillageRevenueTypeSetting;
use App\Support\AdministrationScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManageVillageRevenue
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function createType(User $actor, array $data): VillageRevenueType
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        $data = validator($data, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:TAX,LEVY'],
            'billing_cycle' => ['required', 'in:ONCE,MONTHLY,QUARTERLY,ANNUAL'],
            'object_number_label' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
        ])->validate();
        $villageId = (int) $data['village_id'];
        $this->authorizeVillage($actor, $villageId);

        $code = Str::of($data['code'])->ascii()->upper()->replaceMatches('/[^A-Z0-9]+/', '_')->trim('_')->toString();
        if ($code === '' || VillageRevenueType::query()->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $villageId))->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['type.code' => 'Kode jenis pungutan sudah digunakan atau tidak valid.']);
        }

        $type = DB::transaction(function () use ($data, $villageId, $code): VillageRevenueType {
            $type = VillageRevenueType::query()->create([
                'village_id' => $villageId, 'code' => $code, 'name' => $data['name'],
                'category' => $data['category'], 'authority_type' => $data['category'] === 'LEVY' ? 'VILLAGE_LEVY' : 'OTHER_INTERNAL',
                'billing_cycle' => $data['billing_cycle'], 'object_number_label' => $data['object_number_label'] ?? null,
                'description' => $data['description'] ?? null, 'is_system' => false, 'is_active' => true,
            ]);
            VillageRevenueTypeSetting::query()->create([
                'village_id' => $villageId, 'revenue_type_id' => $type->id,
                'is_enabled' => false, 'is_payable_in_village' => false, 'review_status' => 'NEEDS_REVIEW',
            ]);

            return $type;
        });

        $this->activity->handle($actor, 'village_revenue.type_created', 'Menambahkan jenis pajak/retribusi '.$type->name.'.', $type, null, $type->toArray(), $villageId);

        return $type;
    }

    public function updateType(User $actor, VillageRevenueType $type, array $data): VillageRevenueType
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        abort_if($type->is_system || ! $type->village_id, 403, 'Jenis pungutan bawaan tidak dapat diubah.');
        $this->authorizeVillage($actor, (int) $type->village_id);

        $data = validator($data, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'code' => ['required', 'string', 'max:64'], 'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:TAX,LEVY'],
            'billing_cycle' => ['required', 'in:ONCE,MONTHLY,QUARTERLY,ANNUAL'],
            'object_number_label' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
        ])->validate();
        $villageId = (int) $data['village_id'];
        $this->authorizeVillage($actor, $villageId);
        if ($villageId !== (int) $type->village_id) {
            throw ValidationException::withMessages(['village_id' => 'Desa asal jenis pungutan tidak dapat dipindahkan.']);
        }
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

    public function configureType(User $actor, VillageRevenueType $type, array $payload): VillageRevenueTypeSetting
    {
        $this->authorize($actor, 'pajak_retribusi.configure');
        $data = validator($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'legal_basis_source' => ['required', 'in:REGULATION,MANUAL_REFERENCE'],
            'village_regulation_id' => ['nullable', 'integer'],
            'legal_basis_reference' => ['nullable', 'string', 'max:255'],
            'manual_reference_reason' => ['nullable', 'string', 'max:1000'],
            'is_enabled' => ['required', 'boolean'],
            'is_payable_in_village' => ['required', 'boolean'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ])->validate();
        $villageId = (int) $data['village_id'];
        $this->authorizeVillage($actor, $villageId);
        if ($type->village_id && (int) $type->village_id !== $villageId) {
            throw ValidationException::withMessages(['village_id' => 'Jenis lokal hanya dapat dikonfigurasi oleh desa asalnya.']);
        }
        if ($type->authority_type === 'VILLAGE_LEVY') {
            $this->authorize($actor, 'peraturan_desa.view');
            if ($data['legal_basis_source'] !== 'REGULATION' || empty($data['village_regulation_id'])) {
                throw ValidationException::withMessages(['village_regulation_id' => 'Retribusi desa wajib menunjuk Peraturan Desa yang tercatat.']);
            }
            $regulation = VillageRegulation::query()->where('village_id', $villageId)->find($data['village_regulation_id']);
            if (! $regulation) {
                throw ValidationException::withMessages(['village_regulation_id' => 'Peraturan tidak ditemukan pada desa ini.']);
            }
        } else {
            if ($data['legal_basis_source'] !== 'MANUAL_REFERENCE' || blank($data['legal_basis_reference'] ?? null) || blank($data['manual_reference_reason'] ?? null)) {
                throw ValidationException::withMessages(['legal_basis_reference' => 'Referensi dan alasan manual wajib diisi untuk catatan non-retribusi.']);
            }
            if ($data['is_payable_in_village']) {
                throw ValidationException::withMessages(['is_payable_in_village' => 'Pajak daerah atau catatan internal tidak dapat dibayar melalui desa.']);
            }
        }

        $setting = VillageRevenueTypeSetting::query()->firstOrNew(['village_id' => $villageId, 'revenue_type_id' => $type->id]);
        $before = $setting->exists ? $setting->toArray() : null;
        $setting->fill([
            'legal_basis_source' => $data['legal_basis_source'],
            'village_regulation_id' => $data['legal_basis_source'] === 'REGULATION' ? $data['village_regulation_id'] : null,
            'legal_basis_reference' => $data['legal_basis_source'] === 'MANUAL_REFERENCE' ? trim($data['legal_basis_reference']) : null,
            'manual_reference_reason' => $data['legal_basis_source'] === 'MANUAL_REFERENCE' ? trim($data['manual_reference_reason']) : null,
            'is_enabled' => $data['is_enabled'],
            'is_payable_in_village' => $type->authority_type === 'VILLAGE_LEVY' && $data['is_payable_in_village'],
            'review_status' => 'APPROVED', 'reviewed_by' => $actor->id, 'reviewed_at' => now(),
            'review_notes' => $data['review_notes'] ?? null,
            'activated_by' => $data['is_enabled'] ? $actor->id : null,
            'activated_at' => $data['is_enabled'] ? now() : null,
            'deactivated_by' => $data['is_enabled'] ? null : $actor->id,
            'deactivated_at' => $data['is_enabled'] ? null : now(),
        ])->save();
        $this->activity->handle($actor, 'VILLAGE_REVENUE_TYPE_CONFIGURED', 'Konfigurasi jenis pungutan desa diperbarui.', $type, $before, $setting->fresh()->toArray(), $villageId);

        return $setting->fresh();
    }

    public function createBill(User $actor, array $data): VillageRevenueBill
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        $data = validator($data, [
            'revenue_type_id' => ['required', 'integer', 'exists:village_revenue_types,id'],
            'subject_type' => ['required', 'in:RESIDENT,FAMILY'],
            'subject_id' => ['required', 'integer'],
            'object_number' => ['nullable', 'string', 'max:100'],
            'tax_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'period' => ['nullable', 'string', 'max:32'],
            'amount_due' => ['required', 'numeric', 'min:1'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $data): VillageRevenueBill {
            [$villageId, $resident, $card] = $this->resolveSubject($data);
            $this->authorizeVillage($actor, $villageId);

            $type = VillageRevenueType::query()->whereKey($data['revenue_type_id'])->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $villageId))->firstOrFail();
            $setting = VillageRevenueTypeSetting::query()->where('village_id', $villageId)
                ->where('revenue_type_id', $type->id)->where('is_enabled', true)->where('review_status', 'APPROVED')->first();
            if (! $setting) {
                throw ValidationException::withMessages(['revenue_type_id' => 'Jenis pungutan belum disetujui dan diaktifkan untuk desa ini.']);
            }
            if ($type->requires_object && blank($data['object_number'] ?? null)) {
                throw ValidationException::withMessages(['object_number' => 'Nomor objek wajib diisi untuk jenis ini.']);
            }
            $year = (int) $data['tax_year'];
            $number = $this->nextNumber($villageId, 'REVENUE_BILL', $year);
            $subjectName = $resident?->full_name ?? ($card->head?->full_name ? 'Keluarga '.$card->head->full_name : 'Kartu Keluarga');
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
                'published_at' => now(),
                'published_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->activity->handle($actor, 'village_revenue.bill_created', 'Membuat tagihan '.$bill->bill_number.' untuk '.$subjectName.'.', $bill, null, $bill->toArray(), $villageId);

            return $bill;
        });
    }

    public function recordPayment(User $actor, VillageRevenueBill $bill, array $data): VillageRevenuePayment
    {
        $this->authorize($actor, 'pajak_retribusi.payment');
        $this->authorizeVillage($actor, (int) $bill->village_id);
        $data = validator($data, [
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:CASH,TRANSFER,QRIS,OTHER'],
            'reference_number' => ['nullable', 'string', 'max:100', 'required_if:payment_method,TRANSFER,QRIS'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ])->validate();
        $storedPath = null;

        try {
            return DB::transaction(function () use ($actor, $bill, $data, &$storedPath): VillageRevenuePayment {
                $lockedBill = VillageRevenueBill::query()->lockForUpdate()->findOrFail($bill->id);
                $lockedBill->loadMissing('revenueType');
                if ($lockedBill->revenueType->authority_type !== 'VILLAGE_LEVY') {
                    throw ValidationException::withMessages(['payment' => 'Pajak daerah hanya dicatat sebagai referensi dan tidak dapat dibayar melalui desa.']);
                }
                $setting = VillageRevenueTypeSetting::query()->where('village_id', $lockedBill->village_id)
                    ->where('revenue_type_id', $lockedBill->revenue_type_id)->first();
                if (! $setting?->is_enabled || ! $setting->is_payable_in_village || $setting->review_status !== 'APPROVED') {
                    throw ValidationException::withMessages(['payment' => 'Jenis pungutan ini belum sah untuk menerima pembayaran di desa.']);
                }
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
                    'notes' => $data['notes'] ?? null,
                    'status' => 'RECORDED',
                    'received_by' => $actor->id,
                ]);

                if (($data['proof'] ?? null) instanceof UploadedFile) {
                    [$content, $mime, $extension] = $this->normalizedEvidence($data['proof']);
                    $storedPath = 'administration/'.$lockedBill->village_id.'/revenues/payments/'.$payment->uid.'/'.Str::ulid().'.'.$extension;
                    Storage::disk('local')->put($storedPath, $content);
                    $payment->evidences()->create([
                        'disk' => 'local', 'path' => $storedPath,
                        'original_name' => $this->safeFileName($data['proof']->getClientOriginalName()),
                        'mime_type' => $mime, 'size_bytes' => strlen($content),
                        'checksum' => hash('sha256', $content), 'is_current' => true,
                        'uploaded_by' => $actor->id,
                    ]);
                }

                $newOutstanding = max(0, $outstanding - $amount);
                $lockedBill->update(['status' => $newOutstanding < 0.01 ? 'PAID' : 'PARTIAL']);
                $this->activity->handle($actor, 'village_revenue.payment_recorded', 'Mencatat pembayaran '.$payment->receipt_number.' untuk '.$lockedBill->bill_number.'.', $payment, null, $payment->toArray(), $lockedBill->village_id);

                return $payment;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $exception;
        }
    }

    public function voidPayment(User $actor, VillageRevenuePayment $payment, string $reason): VillageRevenuePayment
    {
        $this->authorize($actor, 'pajak_retribusi.void_payment');
        $payment->loadMissing('bill');
        $this->authorizeVillage($actor, (int) $payment->bill->village_id);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan pembayaran wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $payment, $reason): VillageRevenuePayment {
            $locked = VillageRevenuePayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status === 'VOIDED' || $locked->village_finance_transaction_id) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran sudah dibatalkan atau harus dikoreksi melalui Keuangan Desa.']);
            }
            $locked->update([
                'status' => 'VOIDED', 'voided_by' => $actor->id, 'voided_at' => now(),
                'void_reason' => trim($reason), 'version' => $locked->version + 1,
            ]);
            $bill = VillageRevenueBill::query()->lockForUpdate()->findOrFail($locked->revenue_bill_id);
            $outstanding = $bill->outstandingAmount();
            $bill->update(['status' => $outstanding >= (float) $bill->amount_due ? 'UNPAID' : 'PARTIAL', 'version' => $bill->version + 1, 'updated_by' => $actor->id]);
            $this->activity->handle($actor, 'village_revenue.payment_voided', 'Membatalkan pembayaran '.$locked->receipt_number.'.', $locked, null, ['reason' => trim($reason)], $bill->village_id);

            return $locked->fresh();
        });
    }

    public function verifyPayment(User $actor, VillageRevenuePayment $payment): VillageRevenuePayment
    {
        $this->authorize($actor, 'pajak_retribusi.verify');
        $payment->loadMissing('bill');
        $this->authorizeVillage($actor, (int) $payment->bill->village_id);

        return DB::transaction(function () use ($actor, $payment): VillageRevenuePayment {
            $locked = VillageRevenuePayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== 'RECORDED') {
                throw ValidationException::withMessages(['payment' => 'Hanya pembayaran tercatat yang dapat diverifikasi.']);
            }
            $locked->update(['status' => 'VERIFIED', 'verified_by' => $actor->id, 'verified_at' => now(), 'version' => $locked->version + 1]);
            $this->activity->handle($actor, 'VILLAGE_REVENUE_PAYMENT_VERIFIED', 'Pembayaran diverifikasi.', $locked, ['status' => 'RECORDED'], ['status' => 'VERIFIED'], $locked->bill()->value('village_id'));

            return $locked->fresh();
        });
    }

    public function cancelBill(User $actor, VillageRevenueBill $bill, string $reason): void
    {
        $this->authorize($actor, 'pajak_retribusi.manage');
        $this->authorizeVillage($actor, (int) $bill->village_id);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['cancellationReason' => 'Alasan pembatalan wajib diisi.']);
        }
        if ($bill->payments()->where('status', '!=', 'VOIDED')->exists()) {
            throw ValidationException::withMessages(['cancellationReason' => 'Tagihan yang sudah memiliki pembayaran tidak dapat dibatalkan.']);
        }

        $bill->update(['status' => 'CANCELLED', 'cancelled_by' => $actor->id, 'cancelled_at' => now(), 'cancellation_reason' => trim($reason), 'version' => $bill->version + 1, 'updated_by' => $actor->id]);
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
        $next = (int) $sequence->current_number + 1;
        $prefix = $type === 'REVENUE_BILL' ? sprintf('TAG/%d/', $year) : sprintf('BYR/%d/', $year);

        $exists = fn (int $num): bool => $type === 'REVENUE_BILL'
            ? VillageRevenueBill::query()->where('bill_number', $prefix.sprintf('%06d', $num))->exists()
            : VillageRevenuePayment::query()->where('receipt_number', $prefix.sprintf('%06d', $num))->exists();

        if ($exists($next)) {
            $maxExisting = $type === 'REVENUE_BILL'
                ? VillageRevenueBill::query()->where('bill_number', 'like', $prefix.'%')->max('bill_number')
                : VillageRevenuePayment::query()->where('receipt_number', 'like', $prefix.'%')->max('receipt_number');
            if (is_string($maxExisting) && preg_match('/(\d+)$/', $maxExisting, $matches)) {
                $next = max($next, (int) $matches[1] + 1);
            }
            while ($exists($next)) {
                $next++;
            }
        }

        $sequence->update(['current_number' => $next]);

        return $next;
    }

    /** @return array{string, string, string} */
    private function normalizedEvidence(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        if ($content === false) {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran tidak dapat dibaca.']);
        }
        $mime = (string) $file->getMimeType();
        if ($mime === 'application/pdf') {
            if (! str_starts_with($content, '%PDF-')) {
                throw ValidationException::withMessages(['proof' => 'Signature PDF bukti pembayaran tidak valid.']);
            }

            return [$content, 'application/pdf', 'pdf'];
        }
        if (! in_array($mime, ['image/jpeg', 'image/png'], true) || ! function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages(['proof' => 'Format gambar bukti tidak valid atau pemrosesan gambar tidak tersedia.']);
        }
        $image = @imagecreatefromstring($content);
        if ($image === false) {
            throw ValidationException::withMessages(['proof' => 'Isi gambar bukti tidak valid.']);
        }
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width * $height > 20_000_000) {
            imagedestroy($image);
            throw ValidationException::withMessages(['proof' => 'Resolusi gambar bukti terlalu besar.']);
        }
        ob_start();
        imagewebp($image, null, 85);
        $normalized = (string) ob_get_clean();
        imagedestroy($image);

        return [$normalized, 'image/webp', 'webp'];
    }

    private function safeFileName(string $name): string
    {
        $name = str_replace(["\r", "\n", '"'], '', basename($name));

        return mb_substr($name !== '' ? $name : 'bukti-pembayaran', 0, 200);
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
