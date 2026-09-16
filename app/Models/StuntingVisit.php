<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StuntingVisit extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'remind_at' => 'datetime', 'reminded_at' => 'datetime', 'notes' => 'encrypted'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StuntingEnrollment::class, 'enrollment_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(VillageAgenda::class, 'agenda_id');
    }
}
