<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonCompletion extends Model
{
    protected $fillable = ['lesson_id', 'completed_at'];

    /** Preserve historical rows while excluding completions with unmet current quiz requirements. */
    public function scopeWithPassedQuizzes(Builder $query): Builder
    {
        return $query->whereNotExists(fn ($quizzes) => $quizzes->selectRaw('1')->from('quizzes')
            ->whereColumn('quizzes.lesson_id','lesson_completions.lesson_id')->where('quizzes.status','published')
            ->whereNotExists(fn ($attempts) => $attempts->selectRaw('1')->from('quiz_attempts')
                ->join('enrollments as quiz_enrollments','quiz_enrollments.user_id','=','quiz_attempts.user_id')
                ->whereColumn('quiz_enrollments.id','lesson_completions.enrollment_id')
                ->whereColumn('quiz_attempts.quiz_id','quizzes.id')
                ->whereColumn('quiz_attempts.percentage','>=','quizzes.pass_percentage')));
    }

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
