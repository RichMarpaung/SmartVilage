<?php

namespace App\Models;

use App\Casts\LegacyEncryptedText;
use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'family_card_id', 'version', 'assessed_at', 'valid_until', 'source',
    'enumerator_name', 'family_size', 'monthly_income', 'monthly_expense',
    'dwelling_status', 'house_type', 'building_area_sqm', 'land_area_sqm', 'room_count', 'occupant_count',
    'floor_material', 'wall_material', 'roof_material',
    'drinking_water_source', 'sanitation', 'latrine_type', 'electricity_source', 'electricity_power_va', 'has_internet',
    'cooking_fuel', 'waste_disposal_type', 'drainage_condition', 'flood_risk', 'landslide_risk',
    'has_house_asset', 'has_land_asset', 'has_vehicle_asset', 'has_business_asset', 'business_count',
    'has_bank_account', 'has_npwp', 'welfare_category',
    'asset_notes', 'social_assistance_notes', 'health_notes', 'notes', 'created_by',
])]
class FamilySocioeconomicProfile extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'assessed_at' => 'date',
            'valid_until' => 'date',
            'monthly_income' => 'integer',
            'monthly_expense' => 'integer',
            'building_area_sqm' => 'decimal:2',
            'land_area_sqm' => 'decimal:2',
            'room_count' => 'integer',
            'occupant_count' => 'integer',
            'has_internet' => 'boolean',
            'has_house_asset' => 'boolean',
            'has_land_asset' => 'boolean',
            'has_vehicle_asset' => 'boolean',
            'has_business_asset' => 'boolean',
            'business_count' => 'integer',
            'has_bank_account' => 'boolean',
            'has_npwp' => 'boolean',
            'health_notes' => LegacyEncryptedText::class,
            'notes' => LegacyEncryptedText::class,
        ];
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
