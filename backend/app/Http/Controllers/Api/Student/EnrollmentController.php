<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\LearningActivityResource;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\StudentLearning;
use App\Support\ContentInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EnrollmentController
{
    public function index(Request $request, StudentLearning $learning): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);

        return EnrollmentResource::collection($learning->enrollments($request->user())
            ->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(Request $request, Course $course, StudentLearning $learning): EnrollmentResource
    {
        $enrollment = $learning->enrollments($request->user())->where('course_id', $course->id)->firstOrFail();
        $enrollment->setAttribute('completed_lesson_ids', $learning->publishedCompletions($enrollment));
        if ($request->filled('reader_lesson')) {
            $input=$request->validate(['reader_lesson'=>['required','integer','min:1']]);
            $lesson=$course->lessons()->published()->where('lessons.id',$input['reader_lesson'])->firstOrFail();
            $enrollment->setAttribute('lesson_requirements',app(\App\Services\LessonQuizRequirements::class)->status($request->user(),$lesson));
        }

        return new EnrollmentResource($enrollment);
    }

    public function enroll(Request $request, Course $course, StudentLearning $learning): JsonResponse
    {
        $enrollment = $learning->enroll($request->user(), $course);
        $status = $enrollment->wasRecentlyCreated ? 201 : 200;
        $enrollment = $learning->enrollments($request->user())->findOrFail($enrollment->id);

        return (new EnrollmentResource($enrollment))->response()->setStatusCode($status);
    }

    public function visit(Request $request, Course $course, Lesson $lesson, StudentLearning $learning): JsonResponse
    {
        $activity = $learning->visit($request->user(), $course, $lesson);

        return (new LearningActivityResource($activity->load(['enrollment.course', 'lesson.chapter.course'])))
            ->response()->setStatusCode(201);
    }

    public function complete(Request $request, Course $course, Lesson $lesson, StudentLearning $learning): EnrollmentResource
    {
        $learning->setCompletion($request->user(), $course, $lesson, completed: true);

        return $this->show($request, $course, $learning);
    }

    public function reopen(Request $request, Course $course, Lesson $lesson, StudentLearning $learning): Response
    {
        $learning->setCompletion($request->user(), $course, $lesson, completed: false);

        return response()->noContent();
    }
}
