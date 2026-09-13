<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'village_organization_id', 'name', 'registration_number', 'legal_basis_number', 'established_at', 'address', 'phone', 'email', 'status', 'notes'])]
class Bumdes extends Model
{
    use HasUid;

    protected $table = 'bumdes';

    protected function casts(): array
    {
        return ['established_at' => 'date'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(VillageOrganization::class, 'village_organization_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(BumdesUnit::class);
    }

    public function parties(): HasMany
    {
        return $this->hasMany(BumdesParty::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(BumdesProduct::class);
    }

    public function cashAccounts(): HasMany
    {
        return $this->hasMany(BumdesCashAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BumdesTransaction::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(BumdesAsset::class);
    }
}
