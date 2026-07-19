<?php

namespace App\Notifications;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class IncomingLetterDispositionNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly IncomingLetter $letter,
        private readonly LetterDisposition $disposition,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'INCOMING_LETTER_DISPOSITION',
            'incoming_letter_uid' => $this->letter->uid,
            'disposition_uid' => $this->disposition->uid,
            'agenda_number' => $this->letter->agenda_number,
            'subject' => $this->letter->subject,
            'instruction' => $this->disposition->instruction,
            'priority' => $this->disposition->priority,
            'due_date' => $this->disposition->due_date?->toDateString(),
        ];
    }
}
