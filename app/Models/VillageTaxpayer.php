<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'village_id', 'type', 'resident_id', 'family_card_id', 'umkm_business_id',
    'bumdes_unit_id', 'external_name', 'tax_identifier', 'tax_identifier_hash',
    'contact_phone_override', 'contact_email_override', 'contact_override_reason',
    'external_identity_reason', 'status', 'verified_by', 'verified_at', 'created_by', 'updated_by',
])]
class VillageTaxpayer extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'tax_identifier' => 'encrypted', 'contact_phone_override' => 'encrypted',
            'contact_email_override' => 'encrypted', 'verified_at' => 'datetime',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function umkmBusiness(): BelongsTo
    {
        return $this->belongsTo(UmkmBusiness::class);
    }

    public function bumdesUnit(): BelongsTo
    {
        return $this->belongsTo(BumdesUnit::class);
    }

    public function ownerships(): HasMany
    {
        return $this->hasMany(VillageTaxObjectOwnership::class, 'taxpayer_id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(VillageRevenueBill::class, 'taxpayer_id');
    }

    public function displayName(): string
    {
        return match ($this->type) {
            'RESIDENT' => $this->resident?->full_name ?? 'Penduduk tidak tersedia',
            'FAMILY' => $this->familyCard?->head?->full_name ?? 'Kartu Keluarga',
            'BUSINESS' => $this->umkmBusiness?->name ?? 'UMKM tidak tersedia',
            'BUMDES_UNIT' => $this->bumdesUnit?->name ?? 'Unit BUMDes tidak tersedia',
            default => $this->external_name ?? 'Pihak eksternal',
        };
    }
}
