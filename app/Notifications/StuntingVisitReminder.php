<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class StuntingVisitReminder extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'STUNTING_REMINDER', 'title' => 'Pengingat pelayanan', 'message' => 'Periksa jadwal pelayanan Anda di modul Stunting.'];
    }
}
