<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\ChallengeTestCaseResource;
use App\Http\Resources\CodingChallengeResource;
use App\Models\ChallengeTestCase;
use App\Models\CodingChallenge;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;

class CodingChallengeController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);

        return CodingChallengeResource::collection(CodingChallenge::with('category')->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $challenge = ContentWrite::transaction(fn () => CodingChallenge::create($this->input($request, new CodingChallenge)));

        return $this->show($challenge)->response()->setStatusCode(201);
    }

    public function show(CodingChallenge $challenge): CodingChallengeResource
    {
        return new CodingChallengeResource($challenge->load(['category', 'testCases']));
    }

    public function update(Request $request, CodingChallenge $challenge): CodingChallengeResource
    {
        $challenge = $this->editDraft($challenge->id, function (CodingChallenge $locked) use ($request) {
            $input = $this->input($request, $locked);
            ContentWrite::keepSlug($locked->slug, $input, $locked->published_at !== null);
            $locked->update($input);

            return $locked;
        });

        return $this->show($challenge);
    }

    public function destroy(CodingChallenge $challenge): Response
    {
        $this->editDraft($challenge->id, fn (CodingChallenge $locked) => $locked->delete());

        return response()->noContent();
    }

    public function publish(CodingChallenge $challenge): CodingChallengeResource
    {
        return $this->publication($challenge, true);
    }

    public function unpublish(CodingChallenge $challenge): CodingChallengeResource
    {
        return $this->publication($challenge, false);
    }

    public function storeTestCase(Request $request, CodingChallenge $challenge): JsonResponse
    {
        $input = $this->caseInput($request, true);
        $case = $this->editDraft($challenge->id, function (CodingChallenge $locked) use ($input) {
            abort_if($locked->testCases()->count() >= 20, 409, 'Challenge dapat memiliki maksimal 20 kasus uji.');

            return $locked->testCases()->create($input);
        });

        return (new ChallengeTestCaseResource($case))->response()->setStatusCode(201);
    }

    public function updateTestCase(Request $request, ChallengeTestCase $testCase): ChallengeTestCaseResource
    {
        $input = $this->caseInput($request, false);
        $case = $this->editDraft($testCase->challenge_id, function (CodingChallenge $locked) use ($testCase, $input) {
            $case = $locked->testCases()->findOrFail($testCase->id);
            $case->update($input);

            return $case;
        });

        return new ChallengeTestCaseResource($case);
    }

    public function destroyTestCase(ChallengeTestCase $testCase): Response
    {
        $this->editDraft($testCase->challenge_id, fn (CodingChallenge $locked) => $locked->testCases()->findOrFail($testCase->id)->delete());

        return response()->noContent();
    }

    private function editDraft(int $id, callable $edit): mixed
    {
        return ContentWrite::transaction(function () use ($id, $edit) {
            $challenge = CodingChallenge::lockForUpdate()->findOrFail($id);
            abort_unless($challenge->status === 'draft', 409, 'Tarik publikasi challenge sebelum mengubahnya.');

            return $edit($challenge);
        });
    }

    private function publication(CodingChallenge $challenge, bool $publish): CodingChallengeResource
    {
        $challenge = ContentWrite::transaction(function () use ($challenge, $publish) {
            $challenge = CodingChallenge::lockForUpdate()->findOrFail($challenge->id);
            if ($publish && !$challenge->testCases()->exists()) {
                throw ValidationException::withMessages(['test_cases' => ['Tambahkan setidaknya satu kasus uji.']]);
            }
            $challenge->status = $publish ? 'published' : 'draft';
            if ($publish) {
                $challenge->published_at ??= now();
            }
            $challenge->save();

            return $challenge;
        });

        return $this->show($challenge);
    }

    private function input(Request $request, CodingChallenge $challenge): array
    {
        $presence = $challenge->exists ? ['sometimes', 'required'] : ['required'];
        $data = ContentInput::fields($request, $challenge, 'title', [
            'category_id' => [...$presence, 'integer', Rule::exists('categories', 'id')],
            'description' => [...$presence, 'string', 'max:10000'],
            'starter_code' => ['sometimes', 'required', 'string', 'max:16000'],
            'difficulty' => ['sometimes', 'required', Rule::in(ContentInput::DIFFICULTIES)],
        ] + ContentInput::SEO);

        return $challenge->exists ? $data : $data + ['starter_code' => "function solve(...args) {\n    // Tulis solusi di sini.\n}\n"];
    }

    private function caseInput(Request $request, bool $creating): array
    {
        $presence = $creating ? ['required'] : ['sometimes', 'required'];
        $data = $request->validate([
            'label' => [...$presence, 'string', 'max:255'],
            'arguments' => $creating ? ['present', 'array', 'list'] : ['sometimes', 'array', 'list'],
            'expected' => $creating ? ['present', 'nullable'] : ['sometimes', 'nullable'],
            'is_public' => ['sometimes', 'required', 'boolean'],
            'position' => ContentInput::POSITION,
        ]);

        // Keep JSON objects, arrays and whitespace as authored for comparison inside the runner.
        $raw = json_decode($request->getContent());
        foreach (['arguments', 'expected'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $value = $raw->{$field} ?? null;
            if (!is_object($raw) || !property_exists($raw, $field) || ($field === 'arguments' && !is_array($value))) {
                throw ValidationException::withMessages([$field => ['Kirim nilai kasus uji sebagai JSON yang valid.']]);
            }
            try {
                $json = json_encode($value, JSON_THROW_ON_ERROR, 32);
            } catch (JsonException) {
                throw ValidationException::withMessages([$field => ['Struktur JSON kasus uji terlalu dalam atau tidak valid.']]);
            }
            if (strlen($json) > 4096) {
                throw ValidationException::withMessages([$field => ['Nilai JSON maksimal 4096 byte.']]);
            }
            $data[$field] = $value;
        }

        return $data;
    }
}
