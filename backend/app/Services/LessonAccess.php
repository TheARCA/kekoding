<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LessonAccess
{
    public function assertOpen(User $user, Lesson $lesson): void
    {
        if ($user->role !== 'student' || !$lesson->chapter->course->sequential_learning) {
            return;
        }
        $course = $lesson->chapter->course;
        $done = $user->enrollments()->where('course_id', $course->id)->first()?->completions()->withPassedQuizzes()->pluck('lesson_id')->all() ?? [];
        $done = array_map('intval', $done);
        foreach ($course->lessons()->published()->orderBy('chapters.position')->orderBy('chapters.id')
            ->orderBy('lessons.position')->orderBy('lessons.id')->get(['lessons.id', 'lessons.title']) as $entry) {
            if ($entry->id === $lesson->id) {
                return;
            }
            if (!in_array($entry->id, $done, true)) {
                throw ValidationException::withMessages(['lesson_locked' => ['Selesaikan terlebih dahulu: '.$entry->title.'.']]);
            }
        }
    }
}
