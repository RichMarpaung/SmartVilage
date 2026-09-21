<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_land_parcel_id', 'village_id', 'actor_id', 'event', 'version', 'before_payload', 'after_payload', 'notes', 'occurred_at'])]
class VillageLandParcelEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['before_payload' => 'array', 'after_payload' => 'array', 'occurred_at' => 'datetime', 'version' => 'integer'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
