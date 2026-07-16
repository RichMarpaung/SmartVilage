<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['uid', 'code', 'name', 'module', 'action'])]
class Permission extends Model
{
    use HasFactory;
    use HasUid;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
