<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\CodeExampleResource;
use App\Models\CodeExample;
use App\Models\Lesson;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CodeExampleController
{
    public function index(Request $request, Lesson $lesson): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);
        $examples = $lesson->codeExamples()->with('language')->paginate($filters['per_page'] ?? 15)->withQueryString();

        return CodeExampleResource::collection($examples);
    }

    public function store(Request $request, Lesson $lesson): JsonResponse
    {
        $codeExample = ContentWrite::transaction(fn () => $lesson->codeExamples()->create($this->input($request, false)));

        return $this->show($codeExample)->response()->setStatusCode(201);
    }

    public function show(CodeExample $codeExample): CodeExampleResource
    {
        return new CodeExampleResource($codeExample->load('language'));
    }

    public function update(Request $request, CodeExample $codeExample): CodeExampleResource
    {
        ContentWrite::transaction(fn () => $codeExample->update($this->input($request, true)));

        return $this->show($codeExample->refresh());
    }

    public function destroy(CodeExample $codeExample): Response
    {
        ContentWrite::transaction(fn () => $codeExample->delete());

        return response()->noContent();
    }

    private function input(Request $request, bool $updating): array
    {
        $presence = $updating ? ['sometimes', 'required'] : ['required'];

        return $request->validate([
            'programming_language_id' => [...$presence, 'integer', Rule::exists('programming_languages', 'id')],
            'title' => [...$presence, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'code' => [...$presence, 'string', 'max:100000'],
            'position' => ContentInput::POSITION,
        ]);
    }
}
