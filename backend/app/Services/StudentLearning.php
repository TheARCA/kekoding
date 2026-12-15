<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LearningActivity;
use App\Models\Lesson;
use App\Models\User;
use App\Support\ContentWrite;
use App\Support\LearningReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class StudentLearning
{
    public function enroll(User $user, Course $course): Enrollment
    {
        return ContentWrite::transaction(function () use ($user, $course) {
            User::lockForUpdate()->findOrFail($user->id);
            Course::published()->sharedLock()->findOrFail($course->id);
            $enrollment = $user->enrollments()->firstOrCreate(
                ['course_id' => $course->id], ['last_activity_at' => now()]
            );

            if ($enrollment->wasRecentlyCreated) {
                $enrollment->activities()->create([
                    'type' => LearningActivity::ENROLLED, 'occurred_at' => $enrollment->last_activity_at,
                ]);
            }

            return $enrollment;
        });
    }

    public function publishedLesson(Lesson $lesson, ?int $courseId = null): Lesson
    {
        $courseId ??= $lesson->chapter()->value('course_id');
        Course::published()->sharedLock()->findOrFail($courseId);

        return Lesson::published()->whereHas('chapter', fn (Builder $chapter) => $chapter->where('course_id', $courseId))
            ->sharedLock()->findOrFail($lesson->id);
    }

    public function visit(User $user, Course $course, Lesson $lesson): LearningActivity
    {
        return ContentWrite::transaction(function () use ($user, $course, $lesson) {
            $lesson = $this->publishedLesson($lesson, $course->id);
            $enrollment = $user->enrollments()->where('course_id', $course->id)->lockForUpdate()->firstOrFail();
            app(LessonAccess::class)->assertOpen($user, $lesson);

            return $this->record($enrollment, $lesson, LearningActivity::VISITED);
        });
    }

    public function setCompletion(User $user, Course $course, Lesson $lesson, bool $completed): Enrollment
    {
        return ContentWrite::transaction(function () use ($user, $course, $lesson, $completed) {
            $lesson = $this->publishedLesson($lesson, $course->id);
            $enrollment = $user->enrollments()->where('course_id', $course->id)->lockForUpdate()->firstOrFail();
            app(LessonAccess::class)->assertOpen($user, $lesson);

            if ($completed) {
                if ($lesson->activity && !app(LessonActivities::class)->status($user, $lesson)['all_passed']) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['activity' => ['Selesaikan semua aktivitas lesson terlebih dahulu.']]);
                }
                app(LessonQuizRequirements::class)->assertPassed($user,$lesson);
                $completion = $enrollment->completions()->firstOrCreate(['lesson_id' => $lesson->id], ['completed_at' => now()]);
                if ($completion->wasRecentlyCreated) {
                    $this->record($enrollment, $lesson, LearningActivity::COMPLETED);
                }
            } elseif ($enrollment->completions()->where('lesson_id', $lesson->id)->delete() > 0) {
                $this->record($enrollment, $lesson, LearningActivity::REOPENED);
            }

            return $enrollment;
        });
    }

    public static function progress(Enrollment $enrollment): array
    {
        $available = $enrollment->course->status === 'published';
        $total = $available ? (int) $enrollment->published_lessons_count : 0;
        $completed = $available ? (int) $enrollment->completed_lessons_count : 0;

        return [
            'total_lessons' => $total,
            'completed_lessons' => $completed,
            'percentage' => $total > 0 ? intdiv($completed * 100, $total) : 0,
            'is_completed' => $total > 0 && $completed === $total,
        ];
    }

    public function publishedCompletions(Enrollment $enrollment): array
    {
        if ($enrollment->course->status !== 'published') {
            return [];
        }

        return $enrollment->completions()->withPassedQuizzes()->whereHas('lesson', fn (Builder $lesson) => $lesson->published()
            ->whereHas('chapter', fn (Builder $chapter) => $chapter->where('course_id', $enrollment->course_id)))
            ->orderBy('lesson_id')->pluck('lesson_id')->map(fn ($id) => (int) $id)->all();
    }

    public function history(User $user): HasManyThrough
    {
        return $user->learningActivities()->with(['enrollment.course', 'lesson.chapter.course'])
            ->orderByDesc('occurred_at')->orderByDesc('learning_activities.id');
    }

    public function enrollments(User $user): HasMany
    {
        return $user->enrollments()->withProgress()->latestLearning();
    }

    public function continueLearning(User $user): ?array
    {
        $enrollments = $this->enrollments($user)->whereHas('course', fn (Builder $course) => $course->published());

        foreach ($enrollments->lazy(50) as $enrollment) {
            $progress = self::progress($enrollment);
            if ($progress['total_lessons'] === 0 || $progress['is_completed']) {
                continue;
            }

            $lesson = $enrollment->course->lessons()->published()->with('chapter.course')
                ->whereNotIn('lessons.id', $enrollment->completions()->withPassedQuizzes()->select('lesson_id'))
                ->orderByRaw('CASE WHEN lessons.id = ? THEN 0 ELSE 1 END', [$enrollment->course->sequential_learning ? 0 : ($enrollment->last_lesson_id ?? 0)])
                ->orderBy('chapters.position')->orderBy('chapters.id')->orderBy('lessons.position')->orderBy('lessons.id')
                ->first();

            if ($lesson) {
                return [
                    'enrollment_id' => $enrollment->id,
                    'course' => LearningReference::course($enrollment->course),
                    'lesson' => LearningReference::lesson($lesson),
                    'progress' => $progress,
                ];
            }
        }

        return null;
    }

    public function statistics(User $user): array
    {
        $stats = [
            'enrolled_courses' => 0, 'available_courses' => 0, 'completed_courses' => 0,
            'total_lessons' => 0, 'completed_lessons' => 0,
        ];

        foreach ($user->enrollments()->withProgress()->lazyById() as $enrollment) {
            $progress = self::progress($enrollment);
            $stats['enrolled_courses']++;
            $stats['available_courses'] += (int) ($enrollment->course->status === 'published');
            $stats['completed_courses'] += (int) $progress['is_completed'];
            $stats['total_lessons'] += $progress['total_lessons'];
            $stats['completed_lessons'] += $progress['completed_lessons'];
        }

        return $stats + ['bookmarks' => $user->bookmarks()->count(), 'notes' => $user->lessonNotes()->count()];
    }

    private function record(Enrollment $enrollment, Lesson $lesson, string $type): LearningActivity
    {
        $now = now();
        $enrollment->update(['last_lesson_id' => $lesson->id, 'last_activity_at' => $now]);

        return $enrollment->activities()->create(['lesson_id' => $lesson->id, 'type' => $type, 'occurred_at' => $now]);
    }
}
