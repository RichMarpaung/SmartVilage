<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StuntingSession extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['service_date' => 'date'];
    }

    public function posyandu(): BelongsTo
    {
        return $this->belongsTo(VillageOrganization::class, 'posyandu_id');
    }
}
