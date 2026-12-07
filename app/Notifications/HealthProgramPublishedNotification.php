<?php

namespace App\Notifications;

use App\Models\HealthProgram;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class HealthProgramPublishedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly HealthProgram $program) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->program->loadMissing(['village', 'hamlet', 'healthFacility']);

        return [
            'type' => 'HEALTH_PROGRAM_PUBLISHED',
            'program_uid' => $this->program->uid,
            'category' => $this->program->category,
            'category_label' => $this->program->categoryLabel(),
            'target_group_label' => $this->program->targetGroupLabel(),
            'title' => $this->program->title,
            'event_date' => $this->program->event_date?->format('Y-m-d'),
            'time_range' => trim($this->program->start_time.'–'.$this->program->end_time),
            'location' => $this->program->location_name,
            'message' => sprintf(
                '%s: %s pada %s (%s–%s) di %s. Silakan daftar melalui menu Kesehatan & Imunisasi.',
                $this->program->categoryLabel(),
                $this->program->title,
                $this->program->event_date?->translatedFormat('d M Y') ?? '-',
                $this->program->start_time,
                $this->program->end_time,
                $this->program->location_name,
            ),
        ];
    }
}
