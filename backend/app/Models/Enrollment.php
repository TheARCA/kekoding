<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    protected $fillable = ['course_id', 'last_lesson_id', 'last_activity_at'];

    protected function casts(): array
    {
        return ['last_activity_at' => 'datetime'];
    }

    public function scopeWithProgress(Builder $query): Builder
    {
        return $query
            ->with('course')
            ->addSelect(['published_lessons_count' => Lesson::published()->whereHas('chapter',
                fn (Builder $chapter) => $chapter->whereColumn('chapters.course_id', 'enrollments.course_id'))
                ->selectRaw('count(*)')])
            ->withCount([
                'completions as completed_lessons_count' => fn (Builder $completions) => $completions
                    ->withPassedQuizzes()
                    ->whereHas('lesson', fn (Builder $lesson) => $lesson->published()->whereHas('chapter',
                        fn (Builder $chapter) => $chapter->whereColumn('chapters.course_id', 'enrollments.course_id'))),
            ]);
    }

    public function scopeLatestLearning(Builder $query): Builder
    {
        return $query->orderByRaw('COALESCE(last_activity_at, created_at) DESC')->orderByDesc('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LearningActivity::class);
    }
}
