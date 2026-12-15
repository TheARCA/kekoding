<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Resources\CodingSubmissionResource;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\LearningActivityResource;
use App\Http\Resources\QuizAttemptResource;
use App\Models\LearningActivity;
use App\Services\StudentLearning;
use App\Support\ContentInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class LearningDashboardController
{
    public function history(Request $request, StudentLearning $learning): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['type' => ['nullable', Rule::in([
            LearningActivity::ENROLLED, LearningActivity::VISITED, LearningActivity::COMPLETED, LearningActivity::REOPENED,
        ])]]);
        $history = $learning->history($request->user());
        if (isset($filters['type'])) {
            $history->where('type', $filters['type']);
        }

        return LearningActivityResource::collection($history->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function resume(Request $request, StudentLearning $learning): JsonResponse
    {
        return response()->json(['data' => $learning->continueLearning($request->user())]);
    }

    public function statistics(Request $request, StudentLearning $learning): JsonResponse
    {
        return response()->json(['data' => $learning->statistics($request->user())]);
    }

    public function dashboard(Request $request, StudentLearning $learning): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'statistics' => $learning->statistics($user),
            'continue_learning' => $learning->continueLearning($user),
            'recent_activity' => LearningActivityResource::collection($learning->history($user)->limit(5)->get()),
            'recent_enrollments' => EnrollmentResource::collection($learning->enrollments($user)->limit(5)->get()),
            'recent_quiz_attempts' => QuizAttemptResource::collection($user->quizAttempts()->summary()->orderByDesc('id')->limit(5)->get()),
            'recent_coding_submissions' => CodingSubmissionResource::collection($user->codingSubmissions()->summary()->orderByDesc('id')->limit(5)->get()),
        ]]);
    }
}
