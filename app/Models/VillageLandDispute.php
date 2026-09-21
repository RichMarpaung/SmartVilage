<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_land_parcel_id', 'village_id', 'type', 'summary', 'started_on', 'status', 'complaint_referral_id', 'result_summary', 'closed_at', 'created_by', 'closed_by'])]
class VillageLandDispute extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['summary' => 'encrypted', 'result_summary' => 'encrypted', 'started_on' => 'date', 'closed_at' => 'datetime'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
