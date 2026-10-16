<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'code', 'name', 'logo_path'])]
class Province extends Model
{
    use HasFactory;
    use HasUid;

    public function regencies(): HasMany
    {
        return $this->hasMany(Regency::class);
    }
}
