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
        $this->agenda->loadMissing(['village', 'district', 'regency']);

        return ['type' => 'AGENDA_REMINDER', 'agenda_uid' => $this->agenda->uid, 'agenda_type' => $this->agenda->agenda_type, 'title' => $this->agenda->title, 'owner' => $this->agenda->ownerLabel(), 'starts_at' => $this->agenda->starts_at?->toIso8601String(), 'location' => $this->agenda->location, 'message' => $this->agenda->typeLabel().' dari '.$this->agenda->ownerLabel().' akan segera dimulai.'];
    }
}
