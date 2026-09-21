<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uid', 'village_id', 'code', 'name', 'description', 'default_priority', 'verification_sla_hours', 'resolution_sla_hours', 'requires_location', 'requires_resolution_evidence', 'default_target_module', 'is_active', 'created_by', 'updated_by'])]
class ComplaintCategory extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['requires_location' => 'boolean', 'requires_resolution_evidence' => 'boolean', 'is_active' => 'boolean'];
    }
}
