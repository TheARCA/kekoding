<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourseController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['status' => ['sometimes', Rule::in(['draft', 'published'])]]);
        $query = Course::with(['category', 'languages'])->orderByDesc('id');
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return CourseResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $course = ContentWrite::transaction(function () use ($request) {
            $data = $this->input($request, new Course);
            $course = Course::create(Arr::except($data, ['language_ids']));
            $course->languages()->sync($data['language_ids'] ?? []);

            return $course;
        });

        return $this->show($course)->response()->setStatusCode(201);
    }

    public function show(Course $course): CourseResource
    {
        return new CourseResource($course->load(['category', 'languages', 'prerequisites']));
    }

    public function update(Request $request, Course $course): CourseResource
    {
        $course = ContentWrite::transaction(function () use ($request, $course) {
            $course = Course::lockForUpdate()->findOrFail($course->id);
            $data = $this->input($request, $course);
            ContentWrite::keepSlug($course->slug, $data, $course->published_at !== null);
            $course->fill(Arr::except($data, ['language_ids']));
            if ($course->status === 'published') {
                ContentWrite::requireText($course);
            }
            $course->save();

            if (array_key_exists('language_ids', $data)) {
                $course->languages()->sync($data['language_ids']);
            }

            return $course;
        });

        return $this->show($course);
    }

    public function destroy(Course $course): Response
    {
        ContentWrite::transaction(fn () => $course->delete());

        return response()->noContent();
    }

    public function publish(Course $course): CourseResource
    {
        return $this->setPublication($course, true);
    }

    public function unpublish(Course $course): CourseResource
    {
        return $this->setPublication($course, false);
    }

    public function updatePrerequisites(Request $request, Course $course): CourseResource
    {
        $data = $request->validate([
            'prerequisite_ids' => ['present', 'array', 'list', 'max:100'],
            'prerequisite_ids.*' => ['required', 'integer', 'distinct', Rule::exists('courses', 'id')],
        ]);
        $ids = array_map('intval', $data['prerequisite_ids']);

        ContentWrite::transaction(function () use ($course, $ids) {
            // Serialize graph changes so concurrent edits cannot create a cycle together.
            $courses = Course::orderBy('id')->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id);
            abort_unless($courses->containsStrict($course->id), 404);
            if (array_diff($ids, $courses->all()) !== []) {
                throw ValidationException::withMessages(['prerequisite_ids' => ['Course prasyarat sudah tidak tersedia.']]);
            }

            $edges = DB::table('course_prerequisites')->lockForUpdate()->get()->groupBy('course_id');
            $pending = $ids;
            $visited = [];
            while ($pending !== []) {
                $id = array_pop($pending);
                if ($id === $course->id) {
                    throw ValidationException::withMessages(['prerequisite_ids' => ['Prasyarat tidak boleh merujuk kembali ke course ini.']]);
                }
                if (isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;
                foreach ($edges->get($id, []) as $edge) {
                    $pending[] = (int) $edge->prerequisite_id;
                }
            }

            $course->prerequisites()->sync($ids);
        });

        return $this->show($course);
    }

    private function setPublication(Course $course, bool $published): CourseResource
    {
        $course = ContentWrite::transaction(function () use ($course, $published) {
            $course = Course::lockForUpdate()->findOrFail($course->id);
            ContentWrite::publication($course, $published);

            return $course;
        });

        return $this->show($course);
    }

    private function input(Request $request, Course $course): array
    {
        $categoryPresence = $course->exists ? ['sometimes', 'required'] : ['required'];

        return ContentInput::fields($request, $course, 'title', [
            'category_id' => [...$categoryPresence, 'integer', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:10000'],
            'thumbnail_url' => ['nullable', 'string', 'max:2048', function ($attribute, $value, $fail) {
                // Local public assets remain portable between development and hosting.
                if (!preg_match('~^/(?!/)[a-zA-Z0-9/_\-.]+$~D', $value)
                    && !(filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true))) {
                    $fail('Gunakan URL gambar HTTP/HTTPS atau path aset lokal yang diawali /.');
                }
            }],
            'thumbnail_alt' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['sometimes', 'required', Rule::in(ContentInput::DIFFICULTIES)],
            'sequential_learning' => ['sometimes', 'required', 'boolean'],
            'language_ids' => ['sometimes', 'array', 'list', 'max:100'],
            'language_ids.*' => ['required', 'integer', 'distinct', Rule::exists('programming_languages', 'id')],
        ] + ContentInput::SEO);
    }
}
