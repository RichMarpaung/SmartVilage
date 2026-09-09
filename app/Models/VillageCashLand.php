<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'village_id', 'village_land_parcel_id', 'origin_type', 'origin_detail', 'document_type', 'document_number',
    'area_sqm', 'land_class', 'land_right_type', 'village_purchase_sqm', 'government_aid_sqm',
    'province_aid_sqm', 'regency_aid_sqm', 'other_acquisition_sqm', 'acquired_at',
    'rice_field_sqm', 'dry_field_sqm', 'garden_sqm', 'pond_sqm', 'dry_land_sqm',
    'boundary_marked_sqm', 'boundary_unmarked_sqm', 'name_board_present_sqm',
    'name_board_absent_sqm', 'hamlet_id', 'location_detail', 'land_use',
    'land_use_other', 'mutation_notes', 'notes', 'created_by', 'updated_by',
])]
class VillageCashLand extends Model
{
    use HasUid;

    public const ORIGIN_TYPES = ['ORIGINAL' => 'Asli Milik Desa', 'PURCHASE' => 'Pembelian Desa', 'GOVERNMENT_AID' => 'Bantuan Pemerintah', 'GRANT' => 'Hibah', 'DONATION' => 'Sumbangan', 'OTHER' => 'Lainnya'];

    public const DOCUMENT_TYPES = ['CERTIFICATE' => 'Sertifikat', 'LETTER_C' => 'Buku Letter C', 'PERSIL' => 'Persil', 'OTHER' => 'Dokumen Lainnya'];

    public const LAND_USES = ['OFFICE' => 'Kantor Pemerintah Desa', 'AGRICULTURE' => 'Pertanian', 'PLANTATION' => 'Perkebunan', 'FISHERY' => 'Perikanan', 'MARKET' => 'Pasar Desa', 'PUBLIC_FACILITY' => 'Fasilitas Umum', 'RENTED' => 'Disewakan', 'OTHER' => 'Lainnya'];

    public const AREA_FIELDS = [
        'village_purchase_sqm', 'government_aid_sqm', 'province_aid_sqm', 'regency_aid_sqm', 'other_acquisition_sqm',
        'rice_field_sqm', 'dry_field_sqm', 'garden_sqm', 'pond_sqm', 'dry_land_sqm',
        'boundary_marked_sqm', 'boundary_unmarked_sqm', 'name_board_present_sqm', 'name_board_absent_sqm',
    ];

    protected function casts(): array
    {
        return [
            'area_sqm' => 'decimal:2', 'acquired_at' => 'date',
            ...collect(self::AREA_FIELDS)->mapWithKeys(fn (string $field) => [$field => 'decimal:2'])->all(),
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function landParcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function originLabel(): string
    {
        return self::ORIGIN_TYPES[$this->origin_type] ?? $this->origin_type;
    }

    public function documentTypeLabel(): string
    {
        return self::DOCUMENT_TYPES[$this->document_type] ?? $this->document_type;
    }

    public function landUseLabel(): string
    {
        return $this->land_use === 'OTHER' ? ($this->land_use_other ?: 'Lainnya') : (self::LAND_USES[$this->land_use] ?? $this->land_use);
    }

    public function locationLabel(): string
    {
        return collect([$this->hamlet?->name, $this->location_detail])->filter()->join(', ') ?: '—';
    }
}
