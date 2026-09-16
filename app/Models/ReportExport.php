<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'user_id', 'active_role_code', 'access_scope', 'report_type', 'format', 'filters', 'status', 'disk', 'path', 'original_name', 'size_bytes', 'checksum', 'row_count', 'error_message', 'started_at', 'completed_at', 'expires_at'])]
class ReportExport extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['filters' => 'array', 'access_scope' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
