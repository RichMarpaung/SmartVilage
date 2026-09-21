<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['village_id', 'letterhead_path', 'letterhead_height_mm', 'signature_alignment', 'updated_by'])]
class VillageLetterSetting extends Model {}
