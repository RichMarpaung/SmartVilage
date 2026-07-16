<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uid', 'code', 'name', 'description', 'is_active'])]
class Position extends Model
{
    use HasFactory;
    use HasUid;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
