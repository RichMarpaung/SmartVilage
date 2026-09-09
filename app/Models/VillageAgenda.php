<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'district_id', 'regency_id', 'agenda_type', 'title', 'description', 'location', 'starts_at', 'ends_at', 'responsible_user_id', 'status', 'outcome', 'cancellation_reason', 'created_by', 'completed_by', 'completed_at'])]
class VillageAgenda extends Model
{
    use HasUid;

    public const TYPES = [
        'VILLAGE_DELIBERATION' => 'Musyawarah Desa',
        'MEETING' => 'Rapat',
        'SERVICE_SCHEDULE' => 'Jadwal Pelayanan',
        'VILLAGE_HEAD' => 'Agenda Kepala Desa',
        'DISTRICT_AGENDA' => 'Agenda Kecamatan',
        'REGENCY_AGENDA' => 'Agenda Kabupaten',
        'OTHER' => 'Lainnya',
    ];

    public const VILLAGE_TYPES = ['VILLAGE_DELIBERATION', 'MEETING', 'SERVICE_SCHEDULE', 'VILLAGE_HEAD', 'OTHER'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function regency(): BelongsTo
    {
        return $this->belongsTo(Regency::class);
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(AgendaReminder::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->agenda_type] ?? $this->agenda_type;
    }

    public function ownerLevel(): string
    {
        return match ($this->agenda_type) {
            'DISTRICT_AGENDA' => 'DISTRICT',
            'REGENCY_AGENDA' => 'REGENCY',
            default => 'VILLAGE',
        };
    }

    public function ownerLabel(): string
    {
        return match ($this->ownerLevel()) {
            'DISTRICT' => 'Kecamatan '.($this->district?->name ?? '—'),
            'REGENCY' => (($this->regency?->type ?? 'Kabupaten').' '.($this->regency?->name ?? '—')),
            default => 'Desa '.($this->village?->name ?? '—'),
        };
    }
}
