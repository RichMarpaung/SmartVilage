<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['uid', 'actor_id', 'subject_user_id', 'subject_type', 'subject_id', 'village_id', 'district_id', 'regency_id', 'active_role_code', 'correlation_id', 'action', 'description', 'before_payload', 'after_payload', 'ip_address', 'user_agent', 'occurred_at'])]
class UserActivityLog extends Model
{
    use HasUid;

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Audit trail bersifat append-only.'));
        static::deleting(fn () => throw new \LogicException('Audit trail tidak dapat dihapus melalui aplikasi.'));
    }

    protected function casts(): array
    {
        return ['before_payload' => 'array', 'after_payload' => 'array', 'occurred_at' => 'datetime'];
    }

    protected function beforePayload(): Attribute
    {
        return $this->safePayload();
    }

    protected function afterPayload(): Attribute
    {
        return $this->safePayload();
    }

    private function safePayload(): Attribute
    {
        return Attribute::make(
            get: function ($value): ?array {
                $payload = is_string($value) ? json_decode($value, true) : $value;
                if (! is_array($payload)) {
                    return null;
                }
                if ($this->subject_type === FamilySocioeconomicProfile::class && array_key_exists('notes', $payload)) {
                    $payload['notes'] = '[REDACTED]';
                }

                return SensitiveData::sanitizePayload($payload);
            },
        );
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function subjectUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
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
}
