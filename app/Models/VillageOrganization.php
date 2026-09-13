<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'type', 'name', 'legal_basis_number', 'established_at', 'is_active', 'notes'])]
class VillageOrganization extends Model
{
    use HasUid;

    public const TYPES = ['LPM' => 'LPM', 'PKK' => 'PKK', 'YOUTH' => 'Karang Taruna', 'LINMAS' => 'Linmas', 'POSYANDU' => 'Posyandu', 'BUMDES' => 'BUMDes', 'FARMER_GROUP' => 'Kelompok Tani'];

    protected function casts(): array
    {
        return ['established_at' => 'date', 'is_active' => 'boolean'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VillageOfficialAssignment::class);
    }
}
