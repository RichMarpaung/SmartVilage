<?php

namespace App\Notifications;

use App\Models\Complaint;
use App\Models\ComplaintAssignment;
use Illuminate\Notifications\Notification;

class ComplaintRoutedNotification extends Notification
{
    public function __construct(private readonly Complaint $complaint, private readonly ComplaintAssignment $assignment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'COMPLAINT_ROUTED', 'complaint_uid' => $this->complaint->uid,
            'assignment_uid' => $this->assignment->uid, 'ticket_number' => $this->complaint->ticket_number,
            'urgency' => $this->complaint->urgency,
            'response_due_at' => $this->assignment->response_due_at?->toIso8601String(),
            'resolution_due_at' => $this->assignment->due_at?->toIso8601String(),
        ];
    }
}
