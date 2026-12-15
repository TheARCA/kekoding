<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonActivityProgress extends Model
{
    protected $table = 'lesson_activity_progress';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['completed_steps' => 'array', 'instruction_progress' => 'array'];
    }
}
