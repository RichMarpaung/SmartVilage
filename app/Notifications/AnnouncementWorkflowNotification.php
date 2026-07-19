<?php

namespace App\Notifications;

use App\Models\VillageAnnouncement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AnnouncementWorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly VillageAnnouncement $announcement, private readonly string $message) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'ANNOUNCEMENT_WORKFLOW', 'announcement_uid' => $this->announcement->uid, 'title' => $this->announcement->title, 'status' => $this->announcement->status, 'message' => $this->message];
    }
}
