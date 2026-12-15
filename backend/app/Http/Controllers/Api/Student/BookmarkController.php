<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Resources\BookmarkResource;
use App\Models\Bookmark;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Services\StudentLearning;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class BookmarkController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'type' => ['nullable', Rule::in(['course', 'lesson'])],
            'course_id' => ['nullable', 'integer', 'min:1'],
            'lesson_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $bookmarks = $request->user()->bookmarks()->with(['course', 'lesson.chapter.course'])->latest()->orderByDesc('id');
        if (isset($filters['type'])) {
            $bookmarks->whereNotNull($filters['type'] === 'course' ? 'course_id' : 'lesson_id');
        }
        foreach (['course_id', 'lesson_id'] as $field) {
            if (isset($filters[$field])) {
                $bookmarks->where($field, $filters[$field]);
            }
        }

        return BookmarkResource::collection($bookmarks->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function storeCourse(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        $bookmark = ContentWrite::transaction(function () use ($user, $course) {
            User::lockForUpdate()->findOrFail($user->id);
            Course::published()->sharedLock()->findOrFail($course->id);

            return $user->bookmarks()->firstOrCreate(['course_id' => $course->id]);
        });

        return $this->created($bookmark);
    }

    public function storeLesson(Request $request, Lesson $lesson, StudentLearning $learning): JsonResponse
    {
        $user = $request->user();
        $bookmark = ContentWrite::transaction(function () use ($user, $lesson, $learning) {
            User::lockForUpdate()->findOrFail($user->id);
            $learning->publishedLesson($lesson);

            return $user->bookmarks()->firstOrCreate(['lesson_id' => $lesson->id]);
        });

        return $this->created($bookmark);
    }

    public function destroy(Request $request, string $bookmark): Response
    {
        $request->user()->bookmarks()->findOrFail($bookmark)->delete();

        return response()->noContent();
    }

    private function created(Bookmark $bookmark): JsonResponse
    {
        $status = $bookmark->wasRecentlyCreated ? 201 : 200;

        return (new BookmarkResource($bookmark->load(['course', 'lesson.chapter.course'])))->response()->setStatusCode($status);
    }
}
