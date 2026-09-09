<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uid', 'district_id', 'code', 'name', 'type'])]
class Village extends Model
{
    use HasFactory;
    use HasUid;

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function hamlets(): HasMany
    {
        return $this->hasMany(Hamlet::class);
    }

    public function areaGeometries(): HasMany
    {
        return $this->hasMany(AdministrativeAreaGeometry::class);
    }

    public function profileVersions(): HasMany
    {
        return $this->hasMany(VillageProfileVersion::class);
    }

    public function currentProfile(): HasOne
    {
        return $this->hasOne(VillageProfileVersion::class)->where('is_current', true);
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(VillageOrganization::class);
    }

    public function administrativeAddressAreas(): HasMany
    {
        return $this->hasMany(AdministrativeAddressArea::class);
    }

    public function generalAgendaEntries(): HasMany
    {
        return $this->hasMany(GeneralAgendaEntry::class);
    }

    public function expeditionRegisterEntries(): HasMany
    {
        return $this->hasMany(ExpeditionRegisterEntry::class);
    }

    public function promulgationRegisterEntries(): HasMany
    {
        return $this->hasMany(PromulgationRegisterEntry::class);
    }

    public function agendas(): HasMany
    {
        return $this->hasMany(VillageAgenda::class);
    }

    public function financeFiscalYears(): HasMany
    {
        return $this->hasMany(FinanceFiscalYear::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(VillageBudget::class);
    }

    public function financeTransactions(): HasMany
    {
        return $this->hasMany(VillageFinanceTransaction::class);
    }
}
