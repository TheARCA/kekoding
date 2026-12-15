<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\ChapterResource;
use App\Models\Chapter;
use App\Models\Course;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ChapterController
{
    public function index(Request $request, Course $course): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);

        return ChapterResource::collection($course->chapters()->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request, Course $course): JsonResponse
    {
        $chapter = ContentWrite::transaction(fn () => $course->chapters()->create(
            $this->input($request, new Chapter, $course->id)
        ));

        return (new ChapterResource($chapter))->response()->setStatusCode(201);
    }

    public function show(Chapter $chapter): ChapterResource
    {
        return new ChapterResource($chapter);
    }

    public function update(Request $request, Chapter $chapter): ChapterResource
    {
        $chapter = ContentWrite::transaction(function () use ($request, $chapter) {
            $chapter = Chapter::lockForUpdate()->findOrFail($chapter->id);
            $data = $this->input($request, $chapter, $chapter->course_id);
            ContentWrite::keepSlug($chapter->slug, $data, $chapter->slug_locked_at !== null);
            $chapter->update($data);

            return $chapter;
        });

        return new ChapterResource($chapter);
    }

    public function destroy(Chapter $chapter): Response
    {
        ContentWrite::transaction(fn () => $chapter->delete());

        return response()->noContent();
    }

    private function input(Request $request, Chapter $chapter, int $courseId): array
    {
        return ContentInput::fields($request, $chapter, 'title', ['position' => ContentInput::POSITION], ['course_id' => $courseId]);
    }
}
