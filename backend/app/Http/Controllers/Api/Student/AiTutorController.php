<?php

namespace App\Http\Controllers\Api\Student;

use App\Enums\AiTask;
use App\Models\CodingChallenge;
use App\Models\Lesson;
use App\Services\LearningAi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiTutorController
{
    public function assist(Request $request, AiTask $task, LearningAi $ai): JsonResponse
    {
        $input = match ($task) {
            AiTask::LessonSummary, AiTask::LessonQuestion, AiTask::LessonHint => $this->lesson($request, $task),
            AiTask::ChallengeHint => $this->challenge($request),
            default => $this->code($request, $task),
        };

        return response()->json(['data' => $ai->generate($request->user(), $task, $input)]);
    }

    private function lesson(Request $request, AiTask $task): array
    {
        $data = $request->validate([
            'lesson_id' => ['required', 'integer', 'min:1'],
            'question' => [$task === AiTask::LessonQuestion ? 'required' : 'prohibited', 'string', 'max:1500'],
            'difficulty' => [$task === AiTask::LessonHint ? 'required' : 'prohibited', 'string', 'max:1000'],
            'attempt' => [$task === AiTask::LessonHint ? 'nullable' : 'prohibited', 'string', 'max:12000'],
            'language' => [$task === AiTask::LessonHint ? 'nullable' : 'prohibited', 'string', 'max:100'],
        ]);
        $context = $this->publishedLesson($data['lesson_id'], $request);
        unset($data['lesson_id']);

        return [...$context, ...$data];
    }

    private function publishedLesson(int $id, Request $request): array
    {
        $lesson = Lesson::published()->whereHas('chapter.course', fn (Builder $course) => $course->published())
            ->findOrFail($id);

        app(\App\Services\LessonAccess::class)->assertOpen($request->user(), $lesson);
        $content = $lesson->content;
        if (blank($content) && $lesson->activity) {
            $content = collect($lesson->activity['steps'])->map(fn ($step) => implode("\n", array_filter([
                $step['title'], $step['explanation'], $step['example'] ?? '', $step['question'] ?? '', ...($step['instructions'] ?? []),
            ])))->implode("\n\n");
        }
        return ['title' => $lesson->title, 'content' => Str::limit((string) $content, 12000, '')];
    }

    private function code(Request $request, AiTask $task): array
    {
        $data = $request->validate([
            'language' => ['nullable', 'string', 'max:100'],
            'code' => [$task === AiTask::ExplainError ? 'nullable' : 'required', 'string', 'max:12000'],
            'error' => [$task === AiTask::ExplainError ? 'required' : 'prohibited', 'string', 'max:4000'],
            'lesson_id' => ['nullable', 'integer', 'min:1'],
            'question' => [$task === AiTask::ExplainCode ? 'nullable' : 'prohibited', 'string', 'max:1500'],
        ]);
        $context = isset($data['lesson_id']) ? ['lesson' => $this->publishedLesson($data['lesson_id'], $request)] : [];
        unset($data['lesson_id']);

        return [...$data, ...$context];
    }

    private function challenge(Request $request): array
    {
        $data = $request->validate(['challenge_id' => ['required', 'integer'], 'attempt' => ['nullable', 'string', 'max:6000']]);
        $challenge = CodingChallenge::where('status', 'published')->findOrFail($data['challenge_id']);

        return ['title' => $challenge->title, 'description' => Str::limit($challenge->description, 6000, ''),
            'student_attempt' => $data['attempt'] ?? null];
    }
}
