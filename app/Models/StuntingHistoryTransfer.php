<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StuntingHistoryTransfer extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['consent_reference' => 'encrypted', 'review_note' => 'encrypted', 'reviewed_at' => 'datetime'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(StuntingEnrollment::class, 'source_enrollment_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(StuntingEnrollment::class, 'destination_enrollment_id');
    }
}
