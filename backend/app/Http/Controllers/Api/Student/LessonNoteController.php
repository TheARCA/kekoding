<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Resources\LessonNoteResource;
use App\Models\Lesson;
use App\Services\StudentLearning;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LessonNoteController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['lesson_id' => ['nullable', 'integer', 'min:1']]);
        $notes = $request->user()->lessonNotes()->with('lesson.chapter.course')->orderByDesc('updated_at')->orderByDesc('id');
        if (isset($filters['lesson_id'])) {
            $notes->where('lesson_id', $filters['lesson_id']);
        }

        return LessonNoteResource::collection($notes->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request, Lesson $lesson, StudentLearning $learning): JsonResponse
    {
        $input = $request->validate([
            'title' => ['nullable', 'string', 'max:255'], 'body' => ['required', 'string', 'max:10000'],
        ]);
        $user = $request->user();
        $note = ContentWrite::transaction(function () use ($user, $lesson, $input, $learning) {
            $courseId = $lesson->chapter()->value('course_id');
            $learning->publishedLesson($lesson, $courseId);
            $user->enrollments()->where('course_id', $courseId)->firstOrFail();

            return $user->lessonNotes()->create(['lesson_id' => $lesson->id] + $input);
        });

        return (new LessonNoteResource($note->load('lesson.chapter.course')))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $note): LessonNoteResource
    {
        return new LessonNoteResource($request->user()->lessonNotes()->with('lesson.chapter.course')->findOrFail($note));
    }

    public function update(Request $request, string $note): LessonNoteResource
    {
        $note = $request->user()->lessonNotes()->with('lesson.chapter.course')->findOrFail($note);
        $note->update($request->validate([
            'title' => ['nullable', 'string', 'max:255'], 'body' => ['sometimes', 'required', 'string', 'max:10000'],
        ]));

        return new LessonNoteResource($note);
    }

    public function destroy(Request $request, string $note): Response
    {
        $request->user()->lessonNotes()->findOrFail($note)->delete();

        return response()->noContent();
    }
}
