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
    'dwelling_status', 'floor_material', 'wall_material', 'roof_material',
    'drinking_water_source', 'sanitation', 'electricity_source', 'cooking_fuel',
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
