<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'factor_to_kg', 'is_active'])]
class FisheryUnit extends Model
{
    protected function casts(): array
    {
        return ['factor_to_kg' => 'decimal:6', 'is_active' => 'boolean'];
    }
}
