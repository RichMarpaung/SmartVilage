<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['uid', 'village_id', 'tourism_category_id', 'code', 'name', 'description', 'address', 'latitude', 'longitude', 'operating_hours', 'facilities', 'operational_status', 'duplicate_reason', 'created_by'])]
class TourismDestination extends Model
{
    use HasUid, SoftDeletes;

    protected function casts(): array
    {
        return ['facilities' => 'array', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TourismCategory::class, 'tourism_category_id');
    }

    public function attractions(): HasMany
    {
        return $this->hasMany(TourismAttraction::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(TourismDestinationMedium::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(TourismDailyVisit::class);
    }
}
