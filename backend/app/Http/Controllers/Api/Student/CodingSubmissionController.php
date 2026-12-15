<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Resources\CodingSubmissionResource;
use App\Models\CodingChallenge;
use App\Services\ChallengeRunner;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CodingSubmissionController
{
    public function store(Request $request, CodingChallenge $challenge, ChallengeRunner $runner): JsonResponse
    {
        $input = $request->validate(['code' => ['required', 'string', 'max:16000']]);
        $challenge = ContentWrite::transaction(fn () => CodingChallenge::where('status', 'published')
            ->sharedLock()->with('testCases')->findOrFail($challenge->id));
        abort_if($challenge->testCases->isEmpty(), 409, 'Challenge belum memiliki kasus uji.');

        $results = $runner->grade($input['code'], $challenge->testCases->map(fn ($case) => [
            'arguments' => $case->arguments, 'expected' => $case->expected,
        ])->all());
        $publicResults = [];
        foreach ($challenge->testCases as $index => $case) {
            if ($case->is_public) {
                $publicResults[] = ['label' => $case->label, 'result' => $results[$index]];
            }
        }
        $passed = count(array_keys($results, 'passed', true));
        $result = match (true) {
            $passed === count($results) => 'passed',
            in_array('time_limit', $results, true) => 'time_limit',
            in_array('runtime_error', $results, true) => 'runtime_error',
            default => 'failed',
        };
        $submission = $request->user()->codingSubmissions()->create([
            'challenge_id' => $challenge->id, 'code' => $input['code'], 'result' => $result,
            'passed_cases' => $passed, 'total_cases' => count($results), 'public_results' => $publicResults,
        ]);

        return (new CodingSubmissionResource($submission))->response()->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['challenge_id' => ['nullable', 'integer', 'min:1']]);
        $submissions = $request->user()->codingSubmissions()->summary()->orderByDesc('id');
        if (isset($filters['challenge_id'])) {
            $submissions->where('challenge_id', $filters['challenge_id']);
        }

        return CodingSubmissionResource::collection($submissions->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(Request $request, string $submission): CodingSubmissionResource
    {
        return new CodingSubmissionResource($request->user()->codingSubmissions()->findOrFail($submission));
    }
}
