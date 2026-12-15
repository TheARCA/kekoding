<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Resources\QuizAttemptResource;
use App\Http\Resources\QuizResource;
use App\Models\Quiz;
use App\Models\User;
use App\Services\StudentLearning;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class QuizController
{
    public function show(Request $request, Quiz $quiz, StudentLearning $learning): QuizResource
    {
        $quiz = ContentWrite::transaction(fn () => $this->accessibleQuiz($request->user(), $quiz, $learning));

        return new QuizResource($quiz);
    }

    public function submit(Request $request, Quiz $quiz, StudentLearning $learning): JsonResponse
    {
        $input = $request->validate([
            'submission_id' => ['nullable', 'uuid'],
            'answers' => ['present', 'array', 'list', 'max:30'],
            'answers.*' => ['required', 'array:question_id,option_id'],
            'answers.*.question_id' => ['required', 'integer', 'distinct'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);
        $answers = array_column($input['answers'], 'option_id', 'question_id');
        $submissionId = $input['submission_id'] ?? null;
        $attempt = ContentWrite::transaction(function () use ($quiz, $request, $learning, $answers, $submissionId) {
            User::lockForUpdate()->findOrFail($request->user()->id);
            $quiz = $this->accessibleQuiz($request->user(), $quiz, $learning);
            if ($submissionId !== null) {
                $existing = $request->user()->quizAttempts()->where('quiz_id', $quiz->id)->where('submission_id', $submissionId)->first();
                if ($existing) {
                    return $existing;
                }
            }

            foreach ($answers as $questionId => $optionId) {
                $question = $quiz->questions->find($questionId);
                if (!$question || !$question->options->find($optionId)) {
                    throw ValidationException::withMessages(['answers' => ['Soal dan opsi jawaban harus berasal dari kuis ini.']]);
                }
            }

            $review = $quiz->questions->map(function ($question) use ($answers) {
                $correct = $question->options->firstWhere('is_correct', true);
                $chosen = $question->options->find($answers[$question->id] ?? null);

                return [
                    'question_id' => $question->id, 'prompt' => $question->prompt,
                    'selected_option_id' => $chosen?->id, 'selected_option' => $chosen?->text,
                    'correct_option' => $correct->text, 'explanation' => $question->explanation,
                    'points' => $question->points, 'earned' => $chosen?->is_correct ? $question->points : 0,
                ];
            });
            $score = $review->sum('earned');
            $max = $review->sum('points');
            $percentage = intdiv(100 * $score, $max);

            $attempt = $request->user()->quizAttempts()->create([
                'quiz_id' => $quiz->id, 'score' => $score, 'max_score' => $max, 'percentage' => $percentage,
                'passed' => $percentage >= $quiz->pass_percentage, 'review' => $review->all(), 'submission_id' => $submissionId,
            ]);
            if ($attempt->passed && app(\App\Services\LessonQuizRequirements::class)->status($request->user(),$quiz->lesson)['all_quizzes_passed']) {
                $learning->setCompletion($request->user(),$quiz->lesson->chapter->course,$quiz->lesson,completed:true);
            }
            return $attempt;
        });

        return (new QuizAttemptResource($attempt))->response()->setStatusCode($attempt->wasRecentlyCreated ? 201 : 200);
    }

    public function history(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['quiz_id' => ['nullable', 'integer', 'min:1']]);
        $attempts = $request->user()->quizAttempts()->summary()->orderByDesc('id');
        if (isset($filters['quiz_id'])) {
            $attempts->where('quiz_id', $filters['quiz_id']);
        }

        return QuizAttemptResource::collection($attempts->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function attempt(Request $request, string $attempt): QuizAttemptResource
    {
        return new QuizAttemptResource($request->user()->quizAttempts()->findOrFail($attempt));
    }

    private function accessibleQuiz(User $user, Quiz $quiz, StudentLearning $learning): Quiz
    {
        $lesson = $learning->publishedLesson($quiz->lesson);
        app(\App\Services\LessonAccess::class)->assertOpen($user, $lesson);
        $user->enrollments()->where('course_id', $lesson->chapter->course_id)->firstOrFail();
        if ($lesson->activity && !app(\App\Services\LessonActivities::class)->status($user,$lesson)['all_passed']) {
            throw ValidationException::withMessages(['activity'=>['Selesaikan seluruh materi lesson sebelum mengerjakan kuis.']]);
        }

        return Quiz::where('status', 'published')->sharedLock()->with([
            'questions' => fn ($questions) => $questions->sharedLock(),
            'questions.options' => fn ($options) => $options->sharedLock(),
        ])->findOrFail($quiz->id);
    }
}
