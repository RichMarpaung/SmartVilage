<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthProgramRegistration extends Model
{
    use HasFactory;
    use HasUid;

    public const STATUSES = [
        'REGISTERED' => 'Terdaftar',
        'ATTENDED' => 'Hadir di Lokasi',
        'SERVED' => 'Selesai Dilayani',
        'NO_SHOW' => 'Tidak Hadir',
        'CANCELLED' => 'Dibatalkan',
    ];

    protected $fillable = [
        'uid',
        'health_program_id',
        'resident_id',
        'registered_by_user_id',
        'queue_number',
        'ticket_code',
        'status',
        'citizen_notes',
        'officer_notes',
        'attended_at',
        'served_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'queue_number' => 'integer',
            'attended_at' => 'datetime',
            'served_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(HealthProgram::class, 'health_program_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
