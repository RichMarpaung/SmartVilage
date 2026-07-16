<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uid', 'key', 'value', 'description', 'is_active'])]
class SystemReference extends Model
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
