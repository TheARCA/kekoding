<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningActivity extends Model
{
    protected $fillable = ['lesson_id', 'type', 'occurred_at'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public $timestamps = false;

    public const ENROLLED = 'course_enrolled';

    public const VISITED = 'lesson_visited';

    public const COMPLETED = 'lesson_completed';

    public const REOPENED = 'lesson_reopened';

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
