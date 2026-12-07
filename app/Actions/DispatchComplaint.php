<?php

namespace App\Actions;

use App\Models\Complaint;
use App\Models\ComplaintRoutingRule;
use App\Models\User;
use App\Notifications\ComplaintRoutedNotification;
use App\Support\ComplaintScope;
use Illuminate\Validation\ValidationException;

class DispatchComplaint
{
    // Called while the complaint is locked by its submission or review transaction.
    public function handle(User $actor, Complaint $record): Complaint
    {
        abort_unless(app(ComplaintScope::class)->allows($actor, $record), 403);
        abort_unless(($record->urgency === 'EMERGENCY' && $record->status === 'SUBMITTED') || ($record->urgency === 'NORMAL' && $record->status === 'VERIFIED'), 409);
        $rule = ComplaintRoutingRule::query()->lockForUpdate()->with(['recipients.user', 'recipients.institution'])
            ->where('village_id', $record->village_id)->where('complaint_category_id', $record->complaint_category_id)
            ->where('urgency', $record->urgency)->where('is_active', true)->first();
        if (! $rule && $record->urgency === 'NORMAL') {
            return $record;
        }
        if (! $rule || $rule->recipients->isEmpty()) {
            throw ValidationException::withMessages(['routing' => 'Tujuan pengaduan darurat belum diatur. Administrator perlu mengatur penerima kategori ini.']);
        }
        foreach ($rule->recipients as $recipient) {
            if (! $recipient->user || ! app(ConfigureComplaintRouting::class)->eligible($recipient->user, (int) $record->village_id, $recipient->institution_id)
                || ($recipient->institution_id && ! $recipient->institution?->is_active)) {
                throw ValidationException::withMessages(['routing' => 'Penerima kategori ini tidak lagi aktif atau berwenang. Perbarui pengaturan tujuan sebelum meneruskan pengaduan.']);
            }
        }
        $record->response_sla_minutes = $rule->response_sla_minutes;
        $record->resolution_sla_minutes = $rule->resolution_sla_minutes;
        $record->response_due_at = $record->submitted_at->copy()->addMinutes($rule->response_sla_minutes);
        $record->resolution_due_at = $record->submitted_at->copy()->addMinutes($rule->resolution_sla_minutes);
        // A revised complaint must not leave earlier recipient tasks active.
        $record->assignments()->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->update(['status' => 'FORWARDED', 'completed_at' => now()]);
        $assignmentIds = [];
        foreach ($rule->recipients as $recipient) {
            $assignment = $record->assignments()->create([
                'from_user_id' => $actor->id, 'to_user_id' => $recipient->user_id,
                'institution_id' => $recipient->institution_id ?: $recipient->user?->institution_id,
                'institution_division_id' => $recipient->user?->institution_division_id,
                'instruction' => 'Tindak lanjuti pengaduan sesuai tupoksi penerima kategori '.$record->category->name.'.',
                'priority' => $record->urgency === 'EMERGENCY' ? 'URGENT' : $record->priority,
                'response_due_at' => $record->response_due_at, 'due_at' => $record->resolution_due_at, 'status' => 'PENDING',
            ]);
            $assignmentIds[] = $assignment->id;
            $recipient->user->notify(new ComplaintRoutedNotification($record, $assignment));
        }
        $from = $record->status;
        $record->current_assignment_id = $assignmentIds[0];
        $record->status = 'ASSIGNED';
        $record->save();
        $record->events()->create([
            'actor_id' => $actor->id, 'from_status' => $from, 'to_status' => 'ASSIGNED', 'action' => 'AUTO_DISPATCHED',
            'metadata' => ['routing_rule_id' => $rule->id, 'assignment_ids' => $assignmentIds, 'urgency' => $record->urgency], 'occurred_at' => now(),
        ]);
        app(RecordUserActivity::class)->handle($actor, 'COMPLAINT_AUTO_DISPATCHED', 'Pengaduan diteruskan ke penerima sesuai kategori.', $record, null, ['assignment_ids' => $assignmentIds], $record->village_id);

        return $record->fresh(['category', 'assignments.assignee', 'assignments.institution', 'currentAssignment.assignee']);
    }
}
