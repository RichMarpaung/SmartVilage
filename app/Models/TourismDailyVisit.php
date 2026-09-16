<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'tourism_destination_id', 'visit_date', 'domestic_count', 'international_count', 'unclassified_count', 'status', 'source_type', 'source_note', 'notes', 'recorded_by', 'updated_by', 'lock_version', 'cancellation_reason', 'cancelled_by', 'cancelled_at'])]
class TourismDailyVisit extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['visit_date' => 'date', 'domestic_count' => 'integer', 'international_count' => 'integer', 'unclassified_count' => 'integer', 'lock_version' => 'integer', 'cancelled_at' => 'datetime'];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(TourismDestination::class, 'tourism_destination_id')->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function total(): int
    {
        return $this->domestic_count + $this->international_count + $this->unclassified_count;
    }
}
