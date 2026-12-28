<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageProdeskelEntry extends Model
{
    use HasUid;

    protected $fillable = [
        'uid',
        'village_id',
        'year',
        'payload',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'payload' => 'array',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
