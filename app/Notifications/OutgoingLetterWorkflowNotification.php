<?php

namespace App\Notifications;

use App\Models\OutgoingLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OutgoingLetterWorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly OutgoingLetter $letter,
        private readonly string $event,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'OUTGOING_LETTER_WORKFLOW',
            'event' => $this->event,
            'outgoing_letter_uid' => $this->letter->uid,
            'letter_number' => $this->letter->letter_number,
            'subject' => $this->letter->subject,
            'status' => $this->letter->status,
            'message' => $this->message,
        ];
    }
}
