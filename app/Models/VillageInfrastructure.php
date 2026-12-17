<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid',
    'village_id',
    'category_group',
    'sub_category',
    'name',
    'facility_type',
    'religion_type',
    'good_qty',
    'damaged_qty',
    'unit',
    'availability_status',
    'condition_status',
    'ownership',
    'manager_name',
    'leader_name',
    'leader_role',
    'leader_phone',
    'capacity',
    'hamlet_id',
    'village_land_parcel_id',
    'location_text',
    'latitude',
    'longitude',
    'notes',
    'created_by',
    'updated_by',
])]
class VillageInfrastructure extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'good_qty' => 'decimal:2',
            'damaged_qty' => 'decimal:2',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function landParcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
