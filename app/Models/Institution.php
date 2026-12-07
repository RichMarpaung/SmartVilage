<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'code', 'name', 'type', 'is_active'])]
class Institution extends Model
{
    use HasFactory;
    use HasUid;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function divisions(): HasMany
    {
        return $this->hasMany(InstitutionDivision::class);
    }
}
