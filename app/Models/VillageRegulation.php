<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'village_id', 'regulation_type', 'regulation_number', 'stipulated_at',
    'title', 'summary', 'agreement_at', 'reported_number', 'reported_at',
    'village_gazette_number', 'village_gazette_promulgated_at',
    'village_news_number', 'village_news_promulgated_at', 'notes',
    'created_by', 'updated_by',
])]
class VillageRegulation extends Model
{
    use HasUid;

    public const TYPES = [
        'VILLAGE_REGULATION' => 'Peraturan Desa',
        'JOINT_HEAD_REGULATION' => 'Peraturan Bersama Kepala Desa',
        'HEAD_REGULATION' => 'Peraturan Kepala Desa',
    ];

    protected function casts(): array
    {
        return [
            'stipulated_at' => 'date',
            'agreement_at' => 'date',
            'reported_at' => 'date',
            'village_gazette_promulgated_at' => 'date',
            'village_news_promulgated_at' => 'date',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function promulgationRegisterEntries(): HasMany
    {
        return $this->hasMany(PromulgationRegisterEntry::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->regulation_type] ?? $this->regulation_type;
    }
}
