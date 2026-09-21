<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uid', 'village_id', 'parcel_number', 'field_number', 'hamlet_id', 'community_unit_id', 'neighborhood_unit_id', 'location_text', 'owner_type', 'resident_id', 'institution_id', 'owner_name', 'external_owner_reason', 'total_area_sqm', 'status', 'version', 'certification_status', 'issue_status', 'mutation_notes', 'notes', 'created_by', 'updated_by', 'submitted_by', 'submitted_at', 'verified_by', 'verified_at', 'review_notes'])]
class VillageLandParcel extends Model
{
    use HasUid;

    public const OWNER_TYPES = ['INDIVIDUAL' => 'Penduduk', 'LEGAL_ENTITY' => 'Badan Hukum/Lembaga', 'VILLAGE_GOVERNMENT' => 'Pemerintah Desa', 'STATE' => 'Negara', 'EXTERNAL' => 'Pemilik di Luar Data Penduduk'];

    public const RIGHT_TYPES = ['HM' => 'Hak Milik (HM)', 'HGB' => 'Hak Guna Bangunan (HGB)', 'HP' => 'Hak Pakai (HP)', 'HGU' => 'Hak Guna Usaha (HGU)', 'HPL' => 'Hak Pengelolaan (HPL)', 'MA' => 'Hak Milik Adat (MA)', 'VI' => 'Verponding Indonesia (VI)', 'TN' => 'Tanah Negara (TN)'];

    public const USE_TYPES = ['HOUSING' => 'Perumahan', 'TRADE_SERVICES' => 'Perdagangan dan Jasa', 'OFFICE' => 'Perkantoran', 'INDUSTRY' => 'Industri', 'PUBLIC_FACILITY' => 'Fasilitas Umum', 'RICE_FIELD' => 'Sawah', 'DRY_FIELD' => 'Tegalan', 'PLANTATION' => 'Perkebunan', 'LIVESTOCK_FISHERY' => 'Peternakan/Perikanan', 'SHRUB_FOREST' => 'Hutan Belukar', 'DENSE_PROTECTED_FOREST' => 'Hutan Lebat/Lindung', 'VACANT' => 'Tanah Kosong', 'OTHER' => 'Lain-lain'];

    protected function casts(): array
    {
        return ['total_area_sqm' => 'decimal:2', 'version' => 'integer', 'submitted_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function rights(): HasMany
    {
        return $this->hasMany(VillageLandRightAllocation::class)->where('current_key', 'CURRENT');
    }

    public function rightHistory(): HasMany
    {
        return $this->hasMany(VillageLandRightAllocation::class);
    }

    public function uses(): HasMany
    {
        return $this->hasMany(VillageLandUseAllocation::class)->where('current_key', 'CURRENT');
    }

    public function useHistory(): HasMany
    {
        return $this->hasMany(VillageLandUseAllocation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(VillageLandParcelEvent::class);
    }

    public function ownerships(): HasMany
    {
        return $this->hasMany(VillageLandParcelOwnership::class)->where('current_key', 'CURRENT');
    }

    public function ownershipHistory(): HasMany
    {
        return $this->hasMany(VillageLandParcelOwnership::class);
    }

    public function identifiers(): HasMany
    {
        return $this->hasMany(VillageLandParcelIdentifier::class)->where('current_key', 'CURRENT');
    }

    public function identifierHistory(): HasMany
    {
        return $this->hasMany(VillageLandParcelIdentifier::class);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(VillageLandParcelOccupancy::class)->where('current_key', 'CURRENT');
    }

    public function occupancyHistory(): HasMany
    {
        return $this->hasMany(VillageLandParcelOccupancy::class);
    }

    public function geometries(): HasMany
    {
        return $this->hasMany(VillageLandParcelGeometry::class);
    }

    public function surveys(): HasMany
    {
        return $this->hasMany(VillageLandParcelSurvey::class);
    }

    public function legalities(): HasMany
    {
        return $this->hasMany(VillageLandLegality::class)->where('current_key', 'CURRENT');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(VillageLandDispute::class);
    }

    public function assetLinks(): HasMany
    {
        return $this->hasMany(VillageLandAssetLink::class)->where('current_key', 'CURRENT');
    }

    public function cashLand(): HasOne
    {
        return $this->hasOne(VillageCashLand::class);
    }

    public function fisheryFacilities(): HasMany
    {
        return $this->hasMany(FisheryFacility::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function ownerTypeLabel(): string
    {
        return self::OWNER_TYPES[$this->owner_type] ?? $this->owner_type;
    }
}
