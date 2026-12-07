<?php

namespace App\Actions;

use App\Models\Complaint;
use App\Models\ComplaintAssignment;
use App\Models\ComplaintCategory;
use App\Models\ComplaintRating;
use App\Models\ComplaintRoutingRule;
use App\Models\Resident;
use App\Models\User;
use App\Support\ComplaintScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageComplaint
{
    private const TYPES = ['COMPLAINT', 'ASPIRATION', 'SUGGESTION', 'CRITICISM', 'INFORMATION_REQUEST'];

    public function __construct(private readonly ComplaintScope $scope, private readonly RecordUserActivity $activity) {}

    public function saveDraft(User $actor, array $payload, ?Complaint $complaint = null): Complaint
    {
        abort_unless($actor->hasPermission($actor->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'), 403);
        foreach (['reporter_user_id', 'reporter_resident_id', 'hamlet_id', 'neighborhood_unit_id', 'latitude', 'longitude', 'location_text'] as $field) {
            if (array_key_exists($field, $payload) && $payload[$field] === '') {
                $payload[$field] = null;
            }
        }
        $data = validator($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'reporter_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reporter_resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'submission_channel' => ['required', Rule::in(['PORTAL', 'COUNTER', 'PHONE', 'LETTER', 'OTHER'])],
            'type' => ['required', Rule::in(self::TYPES)],
            'urgency' => ['sometimes', 'required', Rule::in(['NORMAL', 'EMERGENCY'])],
            'complaint_category_id' => ['required', 'integer', 'exists:complaint_categories,id'],
            'confidentiality' => ['required', Rule::in(['NORMAL', 'CONFIDENTIAL'])],
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
            'hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'neighborhood_unit_id' => ['nullable', 'integer', 'exists:neighborhood_units,id'],
            'location_text' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ])->validate();

        abort_unless($this->scope->villages($actor)->whereKey($data['village_id'])->exists(), 403);
        $category = ComplaintCategory::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('village_id')->orWhere('village_id', $data['village_id']))
            ->findOrFail($data['complaint_category_id']);
        $data['urgency'] ??= 'NORMAL';
        if ($category->default_priority === 'URGENT') {
            $data['urgency'] = 'EMERGENCY';
        }
        $data['priority'] = $data['urgency'] === 'EMERGENCY' ? 'URGENT' : $category->default_priority;
        if ($category->requires_location && blank($data['location_text'] ?? null) && (! isset($data['latitude']) || ! isset($data['longitude']))) {
            throw ValidationException::withMessages(['location_text' => 'Lokasi wajib diisi untuk kategori ini.']);
        }

        if ($actor->isCitizen()) {
            $data['reporter_user_id'] = $actor->id;
            $data['reporter_resident_id'] = $actor->resident_id;
            $data['submission_channel'] = 'PORTAL';
            abort_unless($actor->resident_id && Resident::query()->whereKey($actor->resident_id)->where('village_id', $data['village_id'])->exists(), 403);
        } else {
            $data['registered_by'] = $actor->id;
            if (! empty($data['reporter_resident_id'])) {
                abort_unless(Resident::query()->whereKey($data['reporter_resident_id'])->where('village_id', $data['village_id'])->exists(), 422);
            }
        }

        $saved = DB::transaction(function () use ($actor, $complaint, $data, $category): Complaint {
            $record = $complaint ? Complaint::query()->lockForUpdate()->findOrFail($complaint->id) : new Complaint;
            if ($record->exists) {
                abort_unless($this->scope->allows($actor, $record), 403);
                abort_unless(in_array($record->status, ['DRAFT', 'REVISION_REQUIRED'], true), 409);
                if ($actor->isCitizen()) {
                    abort_unless((int) $record->reporter_user_id === (int) $actor->id, 403);
                }
            }
            $from = $record->status ?: null;
            $record->fill($data);
            $record->verification_sla_hours = $category->verification_sla_hours;
            $record->resolution_sla_hours = $category->resolution_sla_hours;
            $record->response_sla_minutes = $category->verification_sla_hours * 60;
            $record->resolution_sla_minutes = $category->resolution_sla_hours * 60;
            $record->status = $record->exists ? $record->status : 'DRAFT';
            $record->created_by ??= $actor->id;
            $record->updated_by = $actor->id;
            $record->save();
            $this->event($record, $actor, $from, $record->status, $from ? 'DRAFT_UPDATED' : 'DRAFT_CREATED');

            return $record->fresh(['category', 'reporterResident']);
        });
        $this->activity->handle($actor, 'COMPLAINT_SAVED', 'Draf pengaduan disimpan.', $saved, null, ['status' => $saved->status], $saved->village_id);

        return $saved;
    }

    public function submit(User $actor, Complaint $complaint): Complaint
    {
        abort_unless($actor->hasPermission($actor->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'), 403);

        return DB::transaction(function () use ($actor, $complaint): Complaint {
            $record = $this->transitionLocked($actor, $complaint, ['DRAFT', 'REVISION_REQUIRED'], 'SUBMITTED', 'SUBMITTED', function (Complaint $record) use ($actor): void {
                if ($actor->isCitizen()) {
                    abort_unless((int) $record->reporter_user_id === (int) $actor->id, 403);
                }
                $rule = ComplaintRoutingRule::query()->where('village_id', $record->village_id)
                    ->where('complaint_category_id', $record->complaint_category_id)->where('urgency', $record->urgency)->where('is_active', true)->first();
                if ($rule) {
                    $record->response_sla_minutes = $rule->response_sla_minutes;
                    $record->resolution_sla_minutes = $rule->resolution_sla_minutes;
                }
                $now = now();
                $record->ticket_number ??= $this->nextTicketNumber((int) $record->village_id);
                $record->received_at ??= $now;
                $record->submitted_at = $now;
                $record->verification_due_at = $now->copy()->addHours($record->verification_sla_hours);
                $record->response_due_at = $now->copy()->addMinutes($record->response_sla_minutes ?? $record->verification_sla_hours * 60);
                $record->resolution_due_at = $now->copy()->addMinutes($record->resolution_sla_minutes ?? $record->resolution_sla_hours * 60);
                if ($record->sla_paused_at) {
                    $record->sla_paused_seconds += $record->sla_paused_at->diffInSeconds($now);
                }
                $record->sla_paused_at = null;
            });

            return $record->urgency === 'EMERGENCY' ? app(DispatchComplaint::class)->handle($actor, $record) : $record;
        });
    }

    public function review(User $actor, Complaint $complaint, string $target, ?string $notes): Complaint
    {
        abort_unless($actor->hasPermission('pengaduan.verify'), 403);
        abort_unless(in_array($target, ['VERIFIED', 'REVISION_REQUIRED', 'REJECTED'], true), 422);
        if (in_array($target, ['REVISION_REQUIRED', 'REJECTED'], true) && blank($notes)) {
            throw ValidationException::withMessages(['notes' => 'Alasan wajib diisi.']);
        }

        $from = match ($target) {
            'VERIFIED', 'REVISION_REQUIRED' => ['SUBMITTED'],
            'REJECTED' => ['SUBMITTED', 'VERIFIED'],
        };

        return DB::transaction(function () use ($actor, $complaint, $from, $target, $notes): Complaint {
            $record = $this->transitionLocked($actor, $complaint, $from, $target, $target, function (Complaint $record) use ($target): void {
                if ($target === 'VERIFIED') {
                    $record->verified_at = now();
                    $record->resolution_due_at ??= now()->addMinutes($record->resolution_sla_minutes ?? $record->resolution_sla_hours * 60);
                } elseif ($target === 'REVISION_REQUIRED') {
                    $record->sla_paused_at = now();
                }
            }, $notes);

            return $target === 'VERIFIED' ? app(DispatchComplaint::class)->handle($actor, $record) : $record;
        });
    }

    public function assign(User $actor, Complaint $complaint, int $toUserId, string $instruction, ?string $dueAt = null): Complaint
    {
        abort_unless($actor->hasPermission('pengaduan.assign'), 403);
        validator(compact('toUserId', 'instruction', 'dueAt'), ['toUserId' => ['required', 'integer'], 'instruction' => ['required', 'string', 'max:5000'], 'dueAt' => ['nullable', 'date', 'after:now']])->validate();

        return DB::transaction(function () use ($actor, $complaint, $toUserId, $instruction, $dueAt): Complaint {
            $record = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($this->scope->allows($actor, $record), 403);
            abort_unless(in_array($record->status, ['VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'REOPENED'], true), 409);
            $assignee = User::query()->where('is_active', true)->findOrFail($toUserId);
            abort_unless(app(ConfigureComplaintRouting::class)->eligible($assignee, (int) $record->village_id), 422);
            if ($actor->hasActiveRole('operator_dinas')) {
                abort_unless($actor->institution_id && (int) $assignee->institution_id === (int) $actor->institution_id, 403);
            }
            if ($record->assignments()->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->where('to_user_id', $assignee->id)
                ->when($record->current_assignment_id, fn ($q) => $q->whereKeyNot($record->current_assignment_id))->exists()) {
                throw ValidationException::withMessages(['toUserId' => 'Petugas ini sudah menjadi penerima aktif pengaduan.']);
            }
            $previousAssignment = $actor->hasActiveRole('operator_dinas')
                ? ($record->assignments()->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])
                    ->where(fn ($q) => $q->where('to_user_id', $actor->id)->orWhere('institution_id', $actor->institution_id))
                    ->orderByRaw('CASE WHEN to_user_id = ? THEN 0 ELSE 1 END', [$actor->id])
                    ->first() ?: $record->currentAssignment)
                : $record->currentAssignment;

            if ($previousAssignment) {
                $previousAssignment->update(['status' => 'FORWARDED', 'completed_at' => now()]);
            }
            $assignment = ComplaintAssignment::query()->create([
                'complaint_id' => $record->id, 'parent_id' => $previousAssignment?->id,
                'from_user_id' => $actor->id, 'to_user_id' => $assignee->id, 'institution_id' => $assignee->institution_id,
                'institution_division_id' => $assignee->institution_division_id, 'instruction' => $instruction,
                'response_due_at' => $record->response_due_at, 'priority' => $record->priority, 'due_at' => $dueAt ?: $record->resolution_due_at ?: now()->addDays(5), 'status' => 'PENDING',
            ]);
            $from = $record->status;
            $record->update(['status' => 'ASSIGNED', 'current_assignment_id' => $assignment->id, 'updated_by' => $actor->id]);
            $this->event($record, $actor, $from, 'ASSIGNED', $actor->hasActiveRole('operator_dinas') ? 'DISPOSED_TO_DIVISION' : 'ASSIGNED', null, [
                'assignee_id' => $assignee->id,
                'institution_id' => $assignee->institution_id,
                'institution_division_id' => $assignee->institution_division_id,
            ]);

            return $record->fresh(['currentAssignment.assignee', 'currentAssignment.division']);
        });
    }

    public function followUp(User $actor, Complaint $complaint, array $payload): Complaint
    {
        abort_unless($actor->hasPermission('pengaduan.follow_up'), 403);
        $data = validator($payload, [
            'complaint_assignment_id' => ['nullable', 'integer'],
            'action_type' => ['required', Rule::in(['FIELD_CHECK', 'COORDINATION', 'SERVICE', 'REPAIR', 'CLARIFICATION', 'REFERRAL', 'OTHER'])],
            'public_summary' => ['required', 'string', 'max:5000'], 'internal_notes' => ['nullable', 'string', 'max:10000'],
            'result_status' => ['required', Rule::in(['IN_PROGRESS', 'WAITING', 'COMPLETED'])],
        ])->validate();

        return DB::transaction(function () use ($actor, $complaint, $data): Complaint {
            $record = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($this->scope->allows($actor, $record), 403);
            abort_unless(in_array($record->status, ['ASSIGNED', 'IN_PROGRESS', 'REOPENED'], true), 409);
            $assignment = $this->actingAssignment($actor, $record, isset($data['complaint_assignment_id']) ? (int) $data['complaint_assignment_id'] : null);
            abort_unless($assignment, 403);
            $record->followUps()->create($data + ['complaint_assignment_id' => $assignment->id, 'occurred_at' => now(), 'recorded_by' => $actor->id]);
            $from = $record->status;
            $record->update(['status' => 'IN_PROGRESS', 'first_response_at' => $record->first_response_at ?: now(), 'updated_by' => $actor->id]);
            $assignment->update(['status' => 'IN_PROGRESS', 'read_at' => $assignment->read_at ?: now(), 'started_at' => $assignment->started_at ?: now()]);
            $this->event($record, $actor, $from, 'IN_PROGRESS', 'FOLLOW_UP_RECORDED');

            return $record->fresh('followUps');
        });
    }

    public function resolve(User $actor, Complaint $complaint, string $summary, ?int $assignmentId = null): Complaint
    {
        abort_unless($actor->hasPermission('pengaduan.resolve'), 403);
        validator(compact('summary'), ['summary' => ['required', 'string', 'min:10', 'max:5000']])->validate();

        return DB::transaction(function () use ($actor, $complaint, $summary, $assignmentId): Complaint {
            $record = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($this->scope->allows($actor, $record), 403);
            abort_unless(in_array($record->status, ['IN_PROGRESS', 'REOPENED'], true), 409);
            $assignment = $this->actingAssignment($actor, $record, $assignmentId);
            abort_unless($assignment, 403);
            if ($record->category()->value('requires_resolution_evidence') && ! $record->attachments()->where('kind', 'RESOLUTION')->exists()) {
                throw ValidationException::withMessages(['attachment' => 'Bukti penyelesaian wajib diunggah untuk kategori ini.']);
            }
            $assignment->update(['status' => 'COMPLETED', 'completed_at' => now(), 'completion_note' => $summary]);
            $from = $record->status;
            $pending = $record->assignments()->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->exists();
            $record->status = $pending ? 'IN_PROGRESS' : 'RESOLVED';
            $record->updated_by = $actor->id;
            if (! $pending) {
                $record->public_resolution_summary = $summary;
                $record->resolved_at = now();
            }
            $record->save();
            $this->event($record, $actor, $from, $record->status, $pending ? 'RECIPIENT_COMPLETED' : 'RESOLVED', $summary, ['assignment_id' => $assignment->id]);
            $this->activity->handle($actor, 'COMPLAINT_RECIPIENT_COMPLETED', 'Penerima menyelesaikan tugas pengaduan.', $record, null, ['assignment_id' => $assignment->id, 'status' => $record->status], $record->village_id);

            return $record->fresh('assignments.assignee');
        });
    }

    public function close(User $actor, Complaint $complaint): Complaint
    {
        abort_unless($actor->hasPermission('pengaduan.close'), 403);

        return $this->transitionLocked($actor, $complaint, ['RESOLVED'], 'CLOSED', 'CLOSED', fn (Complaint $record) => $record->closed_at = now());
    }

    public function cancel(User $actor, Complaint $complaint, string $reason): Complaint
    {
        abort_unless($actor->hasPermission($actor->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'), 403);
        validator(compact('reason'), ['reason' => ['required', 'string', 'min:10', 'max:5000']])->validate();

        return $this->transitionLocked($actor, $complaint, ['DRAFT', 'SUBMITTED', 'REVISION_REQUIRED'], 'CANCELLED', 'CANCELLED', function (Complaint $record) use ($actor): void {
            if ($actor->isCitizen()) {
                abort_unless((int) $record->reporter_user_id === (int) $actor->id, 403);
            }
        }, $reason);
    }

    public function reopen(User $actor, Complaint $complaint, string $reason): Complaint
    {
        abort_unless($actor->hasPermission('pengaduan.close'), 403);
        validator(compact('reason'), ['reason' => ['required', 'string', 'min:10', 'max:5000']])->validate();

        return $this->transitionLocked($actor, $complaint, ['RESOLVED', 'CLOSED'], 'REOPENED', 'REOPENED', function (Complaint $record): void {
            $record->closed_at = null;
            $record->resolved_at = null;
            $record->public_resolution_summary = null;
            $record->first_response_at = null;
            $record->response_due_at = now()->addMinutes($record->response_sla_minutes ?? $record->verification_sla_hours * 60);
            $record->resolution_due_at = now()->addMinutes($record->resolution_sla_minutes ?? $record->resolution_sla_hours * 60);
            $record->assignments()->where('status', 'COMPLETED')->update(['status' => 'PENDING', 'completed_at' => null, 'completion_note' => null, 'started_at' => null, 'response_due_at' => $record->response_due_at, 'due_at' => $record->resolution_due_at]);
        }, $reason);
    }

    public function rate(User $actor, Complaint $complaint, array $payload): ComplaintRating
    {
        abort_unless($actor->hasPermission('pengaduan.rate') && (int) $complaint->reporter_user_id === (int) $actor->id, 403);
        abort_unless($this->scope->allows($actor, $complaint) && in_array($complaint->status, ['RESOLVED', 'CLOSED'], true), 409);
        $data = validator($payload, ['rating' => ['required', 'integer', 'between:1,5'], 'review' => ['nullable', 'string', 'max:3000'], 'improvement_suggestion' => ['nullable', 'string', 'max:3000']])->validate();
        $rating = ComplaintRating::query()->create($data + ['complaint_id' => $complaint->id, 'reporter_user_id' => $actor->id, 'submitted_at' => now()]);
        $this->activity->handle($actor, 'COMPLAINT_RATED', 'Pengaduan diberi penilaian.', $complaint, null, ['rating' => $rating->rating], $complaint->village_id);

        return $rating;
    }

    private function actingAssignment(User $actor, Complaint $record, ?int $assignmentId = null): ?ComplaintAssignment
    {
        $query = $record->assignments()->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS']);
        if ($actor->hasActiveRole('operator_dinas')) {
            $query->where(function ($scoped) use ($actor): void {
                $scoped->where('to_user_id', $actor->id);
                if ($actor->institution_id) {
                    $scoped->orWhere('institution_id', $actor->institution_id);
                }
            });
        }
        if ($assignmentId !== null) {
            if (! $actor->hasPermission('pengaduan.assign')) {
                $query->where('to_user_id', $actor->id);
            }

            return $query->whereKey($assignmentId)->first();
        }
        $own = (clone $query)->where('to_user_id', $actor->id)->first();
        if ($own || ! $actor->hasPermission('pengaduan.assign')) {
            return $own;
        }

        return (clone $query)->whereKey($record->current_assignment_id)->first() ?: $query->first();
    }

    private function transitionLocked(User $actor, Complaint $complaint, array $fromStatuses, string $target, string $action, callable $mutate, ?string $notes = null): Complaint
    {
        $updated = DB::transaction(function () use ($actor, $complaint, $fromStatuses, $target, $action, $mutate, $notes): Complaint {
            $record = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            abort_unless($this->scope->allows($actor, $record), 403);
            abort_unless(in_array($record->status, $fromStatuses, true), 409);
            $from = $record->status;
            $mutate($record);
            $record->status = $target;
            $record->updated_by = $actor->id;
            $record->save();
            $this->event($record, $actor, $from, $target, $action, $notes);

            return $record->fresh(['category', 'reporterResident', 'currentAssignment.assignee']);
        });
        $this->activity->handle($actor, 'COMPLAINT_'.$action, 'Status pengaduan diperbarui menjadi '.$target.'.', $updated, null, ['from' => $complaint->status, 'to' => $target], $updated->village_id);

        return $updated;
    }

    private function nextTicketNumber(int $villageId): string
    {
        $year = (int) now()->year;
        DB::table('complaint_number_sequences')->insertOrIgnore(['village_id' => $villageId, 'year' => $year, 'current_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $sequence = DB::table('complaint_number_sequences')->where('village_id', $villageId)->where('year', $year)->lockForUpdate()->first();
        $next = ((int) $sequence->current_number) + 1;
        DB::table('complaint_number_sequences')->where('id', $sequence->id)->update(['current_number' => $next, 'updated_at' => now()]);
        $code = DB::table('villages')->where('id', $villageId)->value('code');

        return sprintf('PGD/%s/%d/%06d', $code, $year, $next);
    }

    private function event(Complaint $complaint, User $actor, ?string $from, string $to, string $action, ?string $notes = null, ?array $metadata = null): void
    {
        $complaint->events()->create(['actor_id' => $actor->id, 'from_status' => $from, 'to_status' => $to, 'action' => $action, 'notes' => $notes, 'metadata' => $metadata, 'occurred_at' => now()]);
    }
}
