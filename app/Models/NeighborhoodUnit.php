<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'hamlet_id', 'rt', 'rw'])]
class NeighborhoodUnit extends Model
{
    use HasFactory;
    use HasUid;

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }
}
