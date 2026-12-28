<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'village_id', 'name', 'abbreviation', 'registration_number',
    'chairperson_name', 'secretariat_address', 'status', 'notes',
    'created_by', 'updated_by',
])]
class PoliticalParty extends Model
{
    use HasUid;
    use SoftDeletes;

    public const STATUSES = [
        'ACTIVE' => 'Aktif',
        'INACTIVE' => 'Tidak Aktif',
    ];

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function cadres(): HasMany
    {
        return $this->hasMany(PoliticalPartyCadre::class);
    }
}
