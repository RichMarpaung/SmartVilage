<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uid', 'village_land_parcel_id', 'village_id', 'type', 'value', 'normalized_hash', 'source', 'current_key', 'valid_from', 'ended_at', 'manual_reason', 'created_by', 'ended_by'])]
class VillageLandParcelIdentifier extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['value' => 'encrypted', 'valid_from' => 'datetime', 'ended_at' => 'datetime'];
    }
}
