<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\LessonResource;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LessonController
{
    public function index(Request $request, Chapter $chapter): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);
        $lessons = $chapter->lessons()->select(['id', 'chapter_id', 'title', 'slug', 'position', 'status', 'published_at']);

        return LessonResource::collection($lessons->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request, Chapter $chapter): JsonResponse
    {
        $lesson = ContentWrite::transaction(fn () => $chapter->lessons()->create(
            $this->input($request, new Lesson, $chapter->id)
        ));

        return $this->show($lesson)->response()->setStatusCode(201);
    }

    public function show(Lesson $lesson): LessonResource
    {
        return new LessonResource($lesson->load(['chapter.course', 'codeExamples.language', 'attachments.media']));
    }

    public function update(Request $request, Lesson $lesson): LessonResource
    {
        $lesson = ContentWrite::transaction(function () use ($request, $lesson) {
            $lesson = Lesson::lockForUpdate()->findOrFail($lesson->id);
            $data = $this->input($request, $lesson, $lesson->chapter_id);
            ContentWrite::keepSlug($lesson->slug, $data, $lesson->published_at !== null);
            $lesson->fill($data);
            if ($lesson->status === 'published') {
                ContentWrite::requireText($lesson);
            }
            $lesson->save();

            return $lesson;
        });

        return $this->show($lesson);
    }

    public function destroy(Lesson $lesson): Response
    {
        ContentWrite::transaction(fn () => $lesson->delete());

        return response()->noContent();
    }

    public function publish(Lesson $lesson): LessonResource
    {
        return $this->setPublication($lesson, true);
    }

    public function unpublish(Lesson $lesson): LessonResource
    {
        return $this->setPublication($lesson, false);
    }

    private function setPublication(Lesson $lesson, bool $published): LessonResource
    {
        $lesson = ContentWrite::transaction(function () use ($lesson, $published) {
            // A chapter URL becomes permanent when its first lesson is published.
            $chapter = Chapter::lockForUpdate()->findOrFail($lesson->chapter_id);
            $lesson = Lesson::lockForUpdate()->findOrFail($lesson->id);
            ContentWrite::publication($lesson, $published);
            if ($published && $chapter->slug_locked_at === null) {
                $chapter->slug_locked_at = $lesson->published_at;
                $chapter->save();
            }

            return $lesson;
        });

        return $this->show($lesson);
    }

    private function input(Request $request, Lesson $lesson, int $chapterId): array
    {
        return ContentInput::fields($request, $lesson, 'title', [
            'content' => ['nullable', 'string', 'max:100000'],
            'position' => ContentInput::POSITION,
        ] + ContentInput::SEO, ['chapter_id' => $chapterId]);
    }
}
