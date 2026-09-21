<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'tax_object_id', 'assignment_id', 'surveyed_at', 'surveyed_by', 'latitude', 'longitude', 'land_area_sqm', 'building_area_sqm', 'object_condition', 'observations', 'status', 'submitted_at', 'verified_by', 'verified_at', 'revision_reason'])]
class VillageTaxSurvey extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['surveyed_at' => 'datetime', 'submitted_at' => 'datetime', 'verified_at' => 'datetime', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'land_area_sqm' => 'decimal:2', 'building_area_sqm' => 'decimal:2'];
    }

    public function taxObject(): BelongsTo
    {
        return $this->belongsTo(VillageTaxObject::class, 'tax_object_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(VillageTaxStaffAssignment::class);
    }
}
