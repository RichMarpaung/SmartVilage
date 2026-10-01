<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uid', 'village_id', 'ticket_number', 'reporter_user_id', 'reporter_resident_id', 'registered_by', 'submission_channel', 'type', 'urgency', 'response_sla_minutes', 'resolution_sla_minutes', 'response_due_at', 'complaint_category_id', 'priority', 'confidentiality', 'title', 'description', 'hamlet_id', 'neighborhood_unit_id', 'location_text', 'latitude', 'longitude', 'verification_sla_hours', 'resolution_sla_hours', 'received_at', 'submitted_at', 'verification_due_at', 'verified_at', 'resolution_due_at', 'first_response_at', 'resolved_at', 'closed_at', 'sla_paused_at', 'sla_paused_seconds', 'sla_breach_reason', 'status', 'current_assignment_id', 'public_resolution_summary', 'created_by', 'updated_by'])]
class Complaint extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'description' => 'encrypted', 'location_text' => 'encrypted', 'sla_breach_reason' => 'encrypted',
            'response_due_at' => 'datetime', 'received_at' => 'datetime', 'submitted_at' => 'datetime', 'verification_due_at' => 'datetime',
            'verified_at' => 'datetime', 'resolution_due_at' => 'datetime', 'first_response_at' => 'datetime',
            'resolved_at' => 'datetime', 'closed_at' => 'datetime', 'sla_paused_at' => 'datetime',
        ];
    }

    public function responseIsOverdue(): bool
    {
        if ($this->sla_paused_at || in_array($this->status, ['DRAFT', 'REVISION_REQUIRED', 'RESOLVED', 'CLOSED', 'REJECTED', 'CANCELLED'], true)) {
            return false;
        }
        $active = $this->assignments->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS']);
        if ($active->isNotEmpty()) {
            return $active->contains(fn ($assignment) => ! $assignment->started_at && $assignment->response_due_at?->isPast());
        }

        return $this->response_due_at && ! $this->first_response_at && $this->response_due_at->isPast();
    }

    public function resolutionIsOverdue(): bool
    {
        return $this->resolution_due_at && ! $this->resolved_at && ! $this->sla_paused_at
            && ! in_array($this->status, ['DRAFT', 'REVISION_REQUIRED', 'CLOSED', 'REJECTED', 'CANCELLED'], true)
            && $this->resolution_due_at->isPast();
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'complaint_category_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function reporterResident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'reporter_resident_id');
    }

    public function currentAssignment(): BelongsTo
    {
        return $this->belongsTo(ComplaintAssignment::class, 'current_assignment_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ComplaintAssignment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ComplaintEvent::class)->orderBy('occurred_at');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(ComplaintFollowUp::class)->orderBy('occurred_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class)->whereNull('inactive_at');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(ComplaintReferral::class);
    }

    public function rating(): HasOne
    {
        return $this->hasOne(ComplaintRating::class);
    }
}
