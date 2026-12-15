<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'village_id', 'asset_category_id', 'asset_location_id', 'responsible_official_assignment_id', 'responsible_user_id',
    'village_finance_transaction_id', 'inventory_number', 'name', 'brand', 'model', 'serial_number',
    'acquired_at', 'acquisition_source', 'acquisition_source_detail', 'acquisition_value', 'useful_life_years', 'residual_value',
    'ownership_status', 'condition', 'status', 'disposed_at', 'disposal_method', 'disposal_notes',
    'specification', 'notes', 'created_by', 'updated_by',
])]
class VillageAsset extends Model
{
    use HasUid;

    public const CONDITIONS = ['GOOD' => 'Baik', 'LIGHT_DAMAGE' => 'Rusak Ringan', 'HEAVY_DAMAGE' => 'Rusak Berat'];

    public const STATUSES = [
        'ACTIVE' => 'Aktif',
        'TRANSFERRED' => 'Dihibahkan / Dipindahtangankan',
        'WRITTEN_OFF' => 'Dihapuskan / Lelang',
    ];

    public const DISPOSAL_METHODS = [
        'AUCTION' => 'Penjualan / Lelang Desa',
        'GRANT' => 'Hibah / Penyerahan ke Lembaga',
        'WRITE_OFF' => 'Penghapusan Barang Rusak Berat',
    ];

    public const ACQUISITION_SOURCES = ['PURCHASE' => 'Pembelian Desa', 'GOVERNMENT_AID' => 'Bantuan Pemerintah', 'PROVINCE_AID' => 'Bantuan Provinsi', 'REGENCY_AID' => 'Bantuan Kabupaten/Kota', 'GRANT' => 'Hibah', 'DONATION' => 'Sumbangan', 'OTHER' => 'Lainnya'];

    public const OWNERSHIP_STATUSES = ['VILLAGE_OWNED' => 'Milik Desa', 'MANAGED' => 'Dikelola Desa', 'BORROWED' => 'Pinjam Pakai'];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'disposed_at' => 'date',
            'acquisition_value' => 'decimal:2',
            'residual_value' => 'decimal:2',
            'useful_life_years' => 'integer',
        ];
    }

    public function depreciationSummary(?\Carbon\CarbonInterface $asOf = null): array
    {
        $acquisition = (float) $this->acquisition_value;
        $residual = min($acquisition, max(0.0, (float) $this->residual_value));
        $life = (int) ($this->useful_life_years ?? 0);

        if ($life <= 0 || ! $this->acquired_at || $acquisition <= 0) {
            return [
                'has_depreciation' => false,
                'useful_life_years' => $life,
                'elapsed_years' => 0,
                'annual_depreciation' => 0.0,
                'accumulated_depreciation' => 0.0,
                'book_value' => $acquisition,
            ];
        }

        $refDate = $this->disposed_at ?? ($asOf ?? now());
        $elapsedYears = max(0, min($life, (int) $this->acquired_at->diffInYears($refDate)));
        $annual = round(($acquisition - $residual) / $life, 2);
        $accumulated = min($acquisition - $residual, round($annual * $elapsedYears, 2));
        $bookValue = max($residual, round($acquisition - $accumulated, 2));

        return [
            'has_depreciation' => true,
            'useful_life_years' => $life,
            'elapsed_years' => $elapsedYears,
            'annual_depreciation' => $annual,
            'accumulated_depreciation' => $accumulated,
            'book_value' => $bookValue,
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(AssetLocation::class, 'asset_location_id');
    }

    public function responsibleOfficial(): BelongsTo
    {
        return $this->belongsTo(VillageOfficialAssignment::class, 'responsible_official_assignment_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function financeTransaction(): BelongsTo
    {
        return $this->belongsTo(VillageFinanceTransaction::class, 'village_finance_transaction_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssetHistory::class);
    }

    public function fisheryVesselAssignments(): HasMany
    {
        return $this->hasMany(FisheryVesselAssignment::class);
    }

    public function fisheryFacilityAssignments(): HasMany
    {
        return $this->hasMany(FisheryFacilityAssignment::class);
    }

    public function landParcelLinks(): HasMany
    {
        return $this->hasMany(VillageLandAssetLink::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->condition] ?? $this->condition;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function acquisitionSourceLabel(): string
    {
        return self::ACQUISITION_SOURCES[$this->acquisition_source] ?? $this->acquisition_source;
    }

    public function ownershipStatusLabel(): string
    {
        return self::OWNERSHIP_STATUSES[$this->ownership_status] ?? $this->ownership_status;
    }
}
