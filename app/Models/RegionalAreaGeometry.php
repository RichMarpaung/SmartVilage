<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'area_level', 'province_id', 'regency_id', 'district_id', 'geojson', 'bounds', 'version', 'is_current', 'source_name', 'source_url', 'source_version', 'boundary_status', 'created_by'])]
class RegionalAreaGeometry extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['geojson' => 'array', 'bounds' => 'array', 'is_current' => 'boolean'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
