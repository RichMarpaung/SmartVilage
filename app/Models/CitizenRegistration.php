<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['resident_id', 'user_id', 'village_id', 'tracking_hash', 'status', 'ktp_path', 'ocr_nik', 'reviewed_by', 'review_note', 'reviewed_at'])]
class CitizenRegistration extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }
}
