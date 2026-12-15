<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CourseResource;
use App\Http\Resources\LessonResource;
use App\Models\Course;
use App\Models\Lesson;
use App\Support\ContentInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class CatalogController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:255'],
            'language' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', Rule::in(ContentInput::DIFFICULTIES)],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'title'])],
        ]);

        $query = Course::published()->with(['category', 'languages']);
        if (isset($filters['q'])) {
            $pattern = ContentInput::searchPattern($filters['q']);
            $query->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
        }
        if (isset($filters['category'])) {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category']));
        }
        if (isset($filters['language'])) {
            $query->whereHas('languages', fn (Builder $language) => $language->where('slug', $filters['language']));
        }
        if (isset($filters['difficulty'])) {
            $query->where('difficulty', $filters['difficulty']);
        }

        match ($filters['sort'] ?? 'newest') {
            'title' => $query->orderBy('title')->orderBy('id'),
            'oldest' => $query->orderBy('published_at')->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        return CourseResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function course(string $courseSlug): CourseResource
    {
        $course = Course::published()->where('slug', $courseSlug)->with([
            'category',
            'languages',
            'prerequisites' => fn ($query) => $query->published(),
            'chapters' => fn ($query) => $query->whereHas('lessons', fn (Builder $lessons) => $lessons->published()),
            'chapters.lessons' => fn ($query) => $query->published()
                ->select(['id', 'chapter_id', 'title', 'slug', 'position', 'status', 'published_at']),
            'chapters.quizzes' => fn ($query) => $query->where('quizzes.status', 'published')
                ->whereHas('lesson', fn ($lesson) => $lesson->published())->withCount('questions'),
        ])->firstOrFail();

        return new CourseResource($course);
    }

    public function lesson(Request $request, string $courseSlug, string $chapterSlug, string $lessonSlug): LessonResource
    {
        $lesson = Lesson::published()->where('slug', $lessonSlug)
            ->whereHas('chapter', fn (Builder $chapter) => $chapter->where('slug', $chapterSlug)
                ->whereHas('course', fn (Builder $course) => $course->published()->where('slug', $courseSlug)))
            ->with(['chapter.course', 'codeExamples.language', 'attachments.media',
                'quizzes' => fn ($quizzes) => $quizzes->where('status', 'published')->withCount('questions')])
            ->firstOrFail();

        app(\App\Services\LessonAccess::class)->assertOpen($request->user(), $lesson);
        return new LessonResource($lesson);
    }
}
