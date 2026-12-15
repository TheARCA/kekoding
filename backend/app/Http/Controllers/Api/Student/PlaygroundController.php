<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Resources\PlaygroundResource;
use App\Models\Lesson;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PlaygroundController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['lesson_id' => ['sometimes', 'required', 'integer', 'min:1']]);
        $playgrounds = $request->user()->playgrounds()->orderByDesc('updated_at')->orderByDesc('id');
        if (isset($filters['lesson_id'])) {
            $playgrounds->where('lesson_id', $filters['lesson_id']);
        } else {
            $playgrounds->select(['id', 'title', 'lesson_id', 'updated_at']);
        }

        return PlaygroundResource::collection($playgrounds->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->input($request, true);
        $playground = ContentWrite::transaction(function () use ($request, $data) {
            $user = $request->user();
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $existing = isset($data['lesson_id']) ? $user->playgrounds()->where('lesson_id', $data['lesson_id'])->first() : null;
            if ($existing) {
                $existing->update($data);
                return $existing;
            }
            return $user->playgrounds()->create($data);
        });

        return (new PlaygroundResource($playground))->response()->setStatusCode($playground->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, string $playground): PlaygroundResource
    {
        return new PlaygroundResource($request->user()->playgrounds()->findOrFail($playground));
    }

    public function update(Request $request, string $playground): PlaygroundResource
    {
        $playground = $request->user()->playgrounds()->findOrFail($playground);
        $playground->update($this->input($request, false));

        return new PlaygroundResource($playground);
    }

    public function destroy(Request $request, string $playground): Response
    {
        $request->user()->playgrounds()->findOrFail($playground)->delete();

        return response()->noContent();
    }

    private function input(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'title' => [...($creating ? [] : ['sometimes']), 'required', 'string', 'max:255'],
            'html' => ['nullable', 'string', 'max:20000'],
            'css' => ['nullable', 'string', 'max:20000'],
            'javascript' => ['nullable', 'string', 'max:20000'],
            'lesson_id' => $creating ? ['nullable', 'integer', 'min:1'] : ['prohibited'],
        ]);

        if (isset($data['lesson_id'])) {
            Lesson::published()->whereHas('chapter.course', fn ($course) => $course->published())->findOrFail($data['lesson_id']);
        }

        foreach ($data as $key => $value) {
            if ($key !== 'lesson_id' && $value === null) {
                $data[$key] = '';
            }
        }
        return $data;
    }
}
