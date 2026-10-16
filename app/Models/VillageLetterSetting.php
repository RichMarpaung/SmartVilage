<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['village_id', 'letterhead_path', 'letterhead_height_mm', 'signature_alignment', 'header_template', 'template_logo_path', 'template_right_logo_path', 'letter_templates', 'updated_by'])]
class VillageLetterSetting extends Model
{
    protected function casts(): array
    {
        return ['header_template' => 'array', 'letter_templates' => 'array'];
    }
}
