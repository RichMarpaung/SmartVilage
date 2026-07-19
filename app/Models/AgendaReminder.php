<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_agenda_id', 'recipient_user_id', 'remind_at', 'channel', 'status', 'sent_at', 'error_message'])]
class AgendaReminder extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['remind_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(VillageAgenda::class, 'village_agenda_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }
}
