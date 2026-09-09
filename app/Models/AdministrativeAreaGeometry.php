<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'hamlet_id', 'community_unit_id', 'neighborhood_unit_id', 'administrative_address_area_id', 'area_level', 'geojson', 'center_latitude', 'center_longitude', 'bounds', 'version', 'is_current', 'source', 'outside_parent_reason', 'notes', 'created_by'])]
class AdministrativeAreaGeometry extends Model
{
    use HasUid;

    public const LEVELS = ['VILLAGE' => 'Desa', 'HAMLET' => 'Dusun', 'COMMUNITY' => 'RW', 'NEIGHBORHOOD' => 'RT', 'ADDRESS_AREA' => 'Area Alamat'];

    protected function casts(): array
    {
        return ['geojson' => 'array', 'bounds' => 'array', 'center_latitude' => 'decimal:7', 'center_longitude' => 'decimal:7', 'is_current' => 'boolean'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function neighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class);
    }

    public function communityUnit(): BelongsTo
    {
        return $this->belongsTo(CommunityUnit::class);
    }

    public function administrativeAddressArea(): BelongsTo
    {
        return $this->belongsTo(AdministrativeAddressArea::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function areaLabel(): string
    {
        return match ($this->area_level) {
            'VILLAGE' => 'Desa '.$this->village?->name,
            'HAMLET' => str_starts_with(mb_strtolower((string) $this->hamlet?->name), 'dusun ') ? $this->hamlet?->name : 'Dusun '.$this->hamlet?->name,
            'COMMUNITY' => 'RW '.$this->communityUnit?->number.' · '.$this->communityUnit?->hamlet?->name,
            'NEIGHBORHOOD' => 'RT '.$this->neighborhoodUnit?->rt.' / RW '.($this->neighborhoodUnit?->communityUnit?->number ?? $this->neighborhoodUnit?->rw).' · '.$this->neighborhoodUnit?->hamlet?->name,
            'ADDRESS_AREA' => (self::LEVELS['ADDRESS_AREA']).' '.$this->administrativeAddressArea?->name,
            default => 'Wilayah',
        };
    }
}
