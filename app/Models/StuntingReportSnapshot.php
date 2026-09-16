<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;

class StuntingReportSnapshot extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['access_scope' => 'array', 'filters' => 'array', 'payload' => 'encrypted:array', 'revision_reason' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Laporan final hanya dapat direvisi melalui snapshot baru.'));
        static::deleting(fn () => throw new \LogicException('Laporan final tidak dapat dihapus.'));
    }
}
