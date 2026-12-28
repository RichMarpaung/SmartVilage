<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid',
    'village_id',
    'document_type',
    'title',
    'regulation_number',
    'year',
    'main_entry_heading',
    'subject',
    'stipulated_place',
    'stipulated_at',
    'promulgated_at',
    'effective_at',
    'source',
    'language',
    'legal_field',
    'location',
    'status',
    'abstract',
    'document_path',
    'document_name',
    'document_mime',
    'document_size',
    'created_by',
    'updated_by',
])]
class JdihDocument extends Model
{
    use HasUid;

    public const DOCUMENT_TYPES = [
        'PERATURAN_DESA' => 'Peraturan Desa',
        'PERATURAN_KEPALA_DESA' => 'Peraturan Kepala Desa',
        'PERATURAN_BERSAMA_KADES' => 'Peraturan Bersama Kepala Desa',
        'KEPUTUSAN_KEPALA_DESA' => 'Keputusan Kepala Desa',
        'SURAT_EDARAN' => 'Surat Edaran',
        'PERATURAN_DAERAH' => 'Peraturan Daerah',
        'PERATURAN_BUPATI' => 'Peraturan Bupati',
        'PERATURAN_MENTERI' => 'Peraturan Menteri',
        'KAJIAN_PENELITIAN_HUKUM' => 'Kajian atau Penelitian Hukum',
        'LAINNYA' => 'Lainnya',
    ];

    public const STATUSES = [
        'BERLAKU' => 'Berlaku',
        'TIDAK_BERLAKU' => 'Tidak Berlaku',
        'DICABUT' => 'Dicabut',
        'DIUBAH' => 'Diubah',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'stipulated_at' => 'date',
            'promulgated_at' => 'date',
            'effective_at' => 'date',
            'document_size' => 'integer',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function documentTypeLabel(): string
    {
        return self::DOCUMENT_TYPES[$this->document_type] ?? $this->document_type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
