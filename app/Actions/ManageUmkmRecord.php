<?php

namespace App\Actions;

use App\Models\DigitalArchive;
use App\Models\ProductCategory;
use App\Models\UmkmBusiness;
use App\Models\UmkmLegality;
use App\Models\UmkmMonthlyMetric;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Support\UmkmScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageUmkmRecord
{
    public function __construct(private readonly UmkmScope $scope, private readonly RecordUserActivity $activity) {}

    public function saveLegality(User $actor, UmkmBusiness $business, ?UmkmLegality $record, array $data): UmkmLegality
    {
        $this->authorize($actor, $business);
        if ($data['status'] === 'VERIFIED' && ! $actor->hasPermission('umkm.verify')) {
            throw ValidationException::withMessages(['form.status' => 'Hanya verifikator yang dapat menyatakan legalitas terverifikasi.']);
        }
        $number = trim((string) ($data['document_number'] ?? ''));
        $hash = $number === '' ? null : hash('sha256', preg_replace('/[^A-Z0-9]/', '', strtoupper($number)) ?: strtoupper($number));
        if ($hash && UmkmLegality::query()->where('type', $data['type'])->where('normalized_number_hash', $hash)->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
            throw ValidationException::withMessages(['form.document_number' => 'Nomor legalitas ini sudah digunakan.']);
        }
        if (! empty($data['digital_archive_id']) && ! DigitalArchive::query()->whereKey($data['digital_archive_id'])->where('village_id', $business->village_id)->exists()) {
            throw ValidationException::withMessages(['form.digital_archive_id' => 'Arsip tidak tersedia pada desa usaha.']);
        }

        return $this->save($actor, $business, $record, UmkmLegality::class, [
            'digital_archive_id' => $data['digital_archive_id'] ?: null, 'type' => $data['type'],
            'document_number' => $number ?: null, 'normalized_number_hash' => $hash,
            'issued_on' => $data['issued_on'] ?: null, 'expires_on' => $data['expires_on'] ?: null,
            'status' => $data['status'], 'verification_method' => 'MANUAL',
            'verified_by' => $data['status'] === 'VERIFIED' ? $actor->id : null,
            'verified_at' => $data['status'] === 'VERIFIED' ? now() : null,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ], 'LEGALITY');
    }

    public function saveProduct(User $actor, UmkmBusiness $business, ?UmkmProduct $record, array $data): UmkmProduct
    {
        $this->authorize($actor, $business);
        if (! ProductCategory::query()->whereKey($data['product_category_id'] ?? null)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['form.product_category_id' => 'Kategori produk tidak valid.']);
        }

        $values = [
            'product_category_id' => (int) $data['product_category_id'],
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'type' => $data['type'],
            'unit' => $data['unit'],
            'price' => $data['price'],
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'stock_status' => $data['stock_status'] ?? 'AVAILABLE',
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
        ];

        if (array_key_exists('photo_path', $data)) {
            $values['photo_path'] = $data['photo_path'];
        }

        return $this->save($actor, $business, $record, UmkmProduct::class, $values, 'PRODUCT');
    }

    public function saveMetric(User $actor, UmkmBusiness $business, ?UmkmMonthlyMetric $record, array $data): UmkmMonthlyMetric
    {
        $this->authorize($actor, $business);
        $period = Carbon::parse($data['period_month'])->startOfMonth()->toDateString();
        if ((float) $data['online_sales'] + (float) $data['offline_sales'] > (float) $data['turnover']) {
            throw ValidationException::withMessages(['form.turnover' => 'Total penjualan online dan offline tidak boleh melebihi omzet.']);
        }
        if (UmkmMonthlyMetric::query()->where('umkm_business_id', $business->id)->whereDate('period_month', $period)->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
            throw ValidationException::withMessages(['form.period_month' => 'Perkembangan untuk bulan ini sudah tercatat.']);
        }

        return $this->save($actor, $business, $record, UmkmMonthlyMetric::class, [
            'period_month' => $period, 'turnover' => $data['turnover'], 'expenses' => $data['expenses'],
            'online_sales' => $data['online_sales'], 'offline_sales' => $data['offline_sales'],
            'employee_count' => $data['employee_count'], 'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'recorded_by' => $actor->id,
        ], 'METRIC');
    }

    private function authorize(User $actor, UmkmBusiness $business): void
    {
        abort_unless($actor->hasPermission('umkm.manage') && $this->scope->allowsBusiness($actor, $business), 403);
    }

    private function save(User $actor, UmkmBusiness $business, ?Model $record, string $model, array $values, string $kind): Model
    {
        if ($record && (int) $record->umkm_business_id !== (int) $business->id) {
            abort(404);
        }
        $before = $record?->toArray();

        return DB::transaction(function () use ($actor, $business, $record, $model, $values, $kind, $before): Model {
            if ($record) {
                $record->update($values);
            } else {
                $record = $model::query()->create(['umkm_business_id' => $business->id, ...$values, ...($kind === 'LEGALITY' ? ['created_by' => $actor->id] : [])]);
            }
            $record = $record->fresh();
            $this->activity->handle($actor, 'UMKM_'.$kind.'_'.($before ? 'UPDATED' : 'CREATED'), 'Data '.strtolower($kind === 'METRIC' ? 'perkembangan bulanan' : ($kind === 'LEGALITY' ? 'legalitas' : 'produk')).' UMKM '.($before ? 'diperbarui.' : 'dibuat.'), $record, $before, $record->toArray(), (int) $business->village_id);

            return $record;
        });
    }
}
