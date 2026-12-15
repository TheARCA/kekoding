<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonActivityRelease extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['definition' => 'array', 'retained_step_ids' => 'array'];
    }
}
