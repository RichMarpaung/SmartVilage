<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'bumdes_id', 'code', 'name', 'business_type', 'manager_resident_id', 'is_active', 'notes'])]
class BumdesUnit extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'manager_resident_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(BumdesProduct::class);
    }
}
