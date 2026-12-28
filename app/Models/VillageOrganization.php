<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'uid',
    'village_id',
    'type',
    'name',
    'logo_path',
    'logo_mime',
    'legal_basis_number',
    'established_at',
    'is_active',
    'notes',
    'deed_document_path',
    'deed_document_name',
    'deed_document_mime',
    'deed_document_size',
    'office_address',
    'latitude',
    'longitude',
    'village_land_parcel_id',
])]
class VillageOrganization extends Model
{
    use HasUid;

    public const TYPES = [
        'LPM' => 'LPM',
        'PKK' => 'PKK',
        'YOUTH' => 'Karang Taruna',
        'LINMAS' => 'Linmas',
        'POSYANDU' => 'Posyandu',
        'BUMDES' => 'BUMDes',
        'FARMER_GROUP' => 'Kelompok Tani',
        'FISHER_GROUP' => 'Kelompok Nelayan',
        'AQUACULTURE_GROUP' => 'Pokdakan',
        'ADAT' => 'Lembaga Adat',
    ];

    protected function casts(): array
    {
        return [
            'established_at' => 'date',
            'is_active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'deed_document_size' => 'integer',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VillageOfficialAssignment::class);
    }

    public function fisheryGroup(): HasOne
    {
        return $this->hasOne(FisheryGroup::class);
    }

    public function landParcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }

    public function defaultLogoAsset(): string
    {
        return match ($this->type) {
            'LPM' => 'images/organizations/lpm.svg',
            'PKK' => 'images/organizations/pkk.svg',
            'YOUTH' => 'images/organizations/karang-taruna.svg',
            'LINMAS' => 'images/organizations/linmas.svg',
            'POSYANDU' => 'images/organizations/posyandu.svg',
            'BUMDES' => 'images/organizations/bumdes.svg',
            'FARMER_GROUP' => 'images/organizations/poktan.svg',
            'FISHER_GROUP' => 'images/organizations/nelayan.svg',
            'AQUACULTURE_GROUP' => 'images/organizations/pokdakan.svg',
            'ADAT' => 'images/organizations/adat.svg',
            default => 'images/organizations/lpm.svg',
        };
    }

    public function logoUrl(): string
    {
        if ($this->logo_path && Storage::disk('local')->exists($this->logo_path)) {
            return route('village-organizations.logo', ['uid' => $this->uid]);
        }

        return asset($this->defaultLogoAsset());
    }

    public function logoDataUri(): ?string
    {
        if ($this->logo_path && Storage::disk('local')->exists($this->logo_path)) {
            $mime = $this->logo_mime ?: 'image/png';
            $bytes = Storage::disk('local')->get($this->logo_path);

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $publicFile = public_path($this->defaultLogoAsset());
        if (is_file($publicFile)) {
            return 'data:image/svg+xml;base64,'.base64_encode((string) file_get_contents($publicFile));
        }

        return null;
    }
}
