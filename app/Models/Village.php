<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
