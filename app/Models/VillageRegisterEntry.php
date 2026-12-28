<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'village_id', 'book_code', 'fiscal_year', 'entry_number', 'entry_date',
    'title', 'subject_name', 'location_text', 'amount', 'status', 'extra', 'notes',
    'created_by', 'updated_by',
])]
class VillageRegisterEntry extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'entry_date' => 'date',
            'amount' => 'decimal:2',
            'extra' => 'array',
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

    public function documentPath(): ?string
    {
        $path = $this->extra['document_path'] ?? null;

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function documentName(): ?string
    {
        $name = $this->extra['document_name'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    public function documentUrl(): ?string
    {
        return $this->documentPath() ? route('village-register-entries.document', ['uid' => $this->uid]) : null;
    }
}
