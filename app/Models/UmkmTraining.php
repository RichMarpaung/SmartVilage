<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'village_id', 'title', 'category', 'organizer', 'instructor_name', 'location',
    'training_date', 'start_time', 'end_time', 'quota', 'status', 'description', 'notes', 'created_by',
])]
class UmkmTraining extends Model
{
    use HasUid;

    public const CATEGORIES = [
        'DIGITAL_MARKETING' => 'Pemasaran Digital & Media Sosial',
        'PACKAGING' => 'Desain Kemasan & Branding',
        'FINANCE' => 'Pembukuan & Literasi Keuangan',
        'LEGALITY' => 'Pendampingan NIB, Halal & PIRT',
        'PRODUCTION' => 'Peningkatan Mutu Produksi',
        'ACCESS_CAPITAL' => 'Akses Permodalan & KUR',
        'OTHER' => 'Pembinaan Kewirausahaan Lainnya',
    ];

    public const STATUSES = [
        'PLANNED' => 'Direncanakan',
        'OPEN' => 'Pendaftaran Dibuka',
        'ONGOING' => 'Sedang Berlangsung',
        'COMPLETED' => 'Selesai',
        'CANCELLED' => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return [
            'training_date' => 'date',
            'quota' => 'integer',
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

    public function participants(): HasMany
    {
        return $this->hasMany(UmkmTrainingParticipant::class)->orderBy('id');
    }
}
