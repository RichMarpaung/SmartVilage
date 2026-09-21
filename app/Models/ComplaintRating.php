<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['complaint_id', 'reporter_user_id', 'rating', 'review', 'improvement_suggestion', 'submitted_at'])]
class ComplaintRating extends Model
{
    protected function casts(): array
    {
        return ['review' => 'encrypted', 'improvement_suggestion' => 'encrypted', 'submitted_at' => 'datetime'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
