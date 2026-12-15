<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('enrollments')->whereNotNull('created_at')->whereNotExists(function ($activity) {
                $activity->selectRaw('1')->from('learning_activities')->where('type', 'course_enrolled')
                    ->whereColumn('learning_activities.enrollment_id', 'enrollments.id');
            })->chunkById(500, function ($enrollments) {
                DB::table('learning_activities')->insert($enrollments->map(fn ($enrollment) => [
                    'enrollment_id' => $enrollment->id,
                    'type' => 'course_enrolled',
                    'occurred_at' => $enrollment->created_at,
                ])->all());
            });

            DB::table('lesson_completions')->join('enrollments', 'enrollments.id', '=', 'lesson_completions.enrollment_id')
                ->join('lessons', 'lessons.id', '=', 'lesson_completions.lesson_id')
                ->join('chapters', 'chapters.id', '=', 'lessons.chapter_id')
                ->whereColumn('chapters.course_id', 'enrollments.course_id')->whereNotExists(function ($activity) {
                    $activity->selectRaw('1')->from('learning_activities')->where('type', 'lesson_completed')
                        ->whereColumn('learning_activities.enrollment_id', 'lesson_completions.enrollment_id')
                        ->whereColumn('learning_activities.lesson_id', 'lesson_completions.lesson_id')
                        ->whereColumn('learning_activities.occurred_at', 'lesson_completions.completed_at');
                })
                ->select(['lesson_completions.id', 'lesson_completions.enrollment_id', 'lesson_completions.lesson_id', 'lesson_completions.completed_at'])
                ->chunkById(500, function ($completions) {
                    DB::table('learning_activities')->insert($completions->map(fn ($completion) => [
                        'enrollment_id' => $completion->enrollment_id,
                        'lesson_id' => $completion->lesson_id,
                        'type' => 'lesson_completed',
                        'occurred_at' => $completion->completed_at,
                    ])->all());

                    foreach ($completions as $completion) {
                        DB::table('enrollments')->where('id', $completion->enrollment_id)
                            ->where(fn ($query) => $query->whereNull('last_activity_at')
                                ->orWhere('last_activity_at', '<=', $completion->completed_at))
                            ->update(['last_lesson_id' => $completion->lesson_id, 'last_activity_at' => $completion->completed_at]);
                    }
                }, 'lesson_completions.id', 'id');
        });
    }

    public function down(): void
    {
        // The table migration owns history removal when Phase 5 is rolled back.
    }
};
