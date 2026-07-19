<?php

namespace App\Notifications;

use App\Models\VillageAgenda;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AgendaReminderNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly VillageAgenda $agenda) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'AGENDA_REMINDER', 'agenda_uid' => $this->agenda->uid, 'title' => $this->agenda->title, 'starts_at' => $this->agenda->starts_at?->toIso8601String(), 'location' => $this->agenda->location, 'message' => 'Agenda desa akan segera dimulai.'];
    }
}
