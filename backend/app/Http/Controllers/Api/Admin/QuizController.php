<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\QuizQuestionResource;
use App\Http\Resources\QuizResource;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class QuizController
{
    public function index(Request $request, Lesson $lesson): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);

        return QuizResource::collection($lesson->quizzes()->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request, Lesson $lesson): JsonResponse
    {
        $quiz = ContentWrite::transaction(fn () => $lesson->quizzes()->create($this->input($request, true)));

        return (new QuizResource($quiz))->response()->setStatusCode(201);
    }

    public function show(Quiz $quiz): QuizResource
    {
        return new QuizResource($quiz->load('questions.options'), answerKey: true);
    }

    public function update(Request $request, Quiz $quiz): QuizResource
    {
        $quiz = $this->editDraft($quiz->id, function (Quiz $quiz) use ($request) {
            $quiz->update($this->input($request, false));

            return $quiz;
        });

        return $this->show($quiz);
    }

    public function destroy(Quiz $quiz): Response
    {
        $this->editDraft($quiz->id, fn (Quiz $locked) => $locked->delete());

        return response()->noContent();
    }

    public function publish(Quiz $quiz): QuizResource
    {
        return $this->publication($quiz, true);
    }

    public function unpublish(Quiz $quiz): QuizResource
    {
        return $this->publication($quiz, false);
    }

    public function storeQuestion(Request $request, Quiz $quiz): JsonResponse
    {
        $input = $this->questionInput($request, true);
        $question = $this->editDraft($quiz->id, function (Quiz $locked) use ($input) {
            abort_if($locked->questions()->count() >= 30, 409, 'Kuis dapat memiliki maksimal 30 soal.');
            $question = $locked->questions()->create(Arr::except($input, 'options'));
            $this->replaceOptions($question, $input['options']);

            return $question;
        });

        return (new QuizQuestionResource($question->load('options'), answerKey: true))->response()->setStatusCode(201);
    }

    public function updateQuestion(Request $request, QuizQuestion $question): QuizQuestionResource
    {
        $input = $this->questionInput($request, false);
        $question = $this->editDraft($question->quiz_id, function (Quiz $locked) use ($question, $input) {
            $question = $locked->questions()->findOrFail($question->id);
            $question->update(Arr::except($input, 'options'));
            if (array_key_exists('options', $input)) {
                $this->replaceOptions($question, $input['options']);
            }

            return $question;
        });

        return new QuizQuestionResource($question->load('options'), answerKey: true);
    }

    public function destroyQuestion(QuizQuestion $question): Response
    {
        $this->editDraft($question->quiz_id, fn (Quiz $locked) => $locked->questions()->findOrFail($question->id)->delete());

        return response()->noContent();
    }

    private function editDraft(int $quizId, callable $edit): mixed
    {
        return ContentWrite::transaction(function () use ($quizId, $edit) {
            $quiz = Quiz::lockForUpdate()->findOrFail($quizId);
            abort_unless($quiz->status === 'draft', 409, 'Tarik publikasi kuis sebelum mengubahnya.');

            return $edit($quiz);
        });
    }

    private function publication(Quiz $quiz, bool $publish): QuizResource
    {
        $quiz = ContentWrite::transaction(function () use ($quiz, $publish) {
            $quiz = Quiz::lockForUpdate()->findOrFail($quiz->id);
            if ($publish && !$quiz->questions()->exists()) {
                throw ValidationException::withMessages(['questions' => ['Tambahkan setidaknya satu soal untuk menerbitkan kuis.']]);
            }
            $quiz->status = $publish ? 'published' : 'draft';
            $quiz->save();

            return $quiz;
        });

        return $this->show($quiz);
    }

    private function input(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => [...($creating ? [] : ['sometimes']), 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'pass_percentage' => ['sometimes', 'required', 'integer', 'between:1,100'],
            'position' => ContentInput::POSITION,
        ]);
    }

    private function questionInput(Request $request, bool $creating): array
    {
        $presence = $creating ? ['required'] : ['sometimes', 'required'];
        $input = $request->validate([
            'prompt' => [...$presence, 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'points' => ['sometimes', 'required', 'integer', 'between:1,100'],
            'position' => ContentInput::POSITION,
            'options' => [...$presence, 'array', 'list', 'min:2', 'max:6'],
            'options.*' => ['required', 'array:text,is_correct'],
            'options.*.text' => ['required', 'string', 'max:1000'],
            'options.*.is_correct' => ['required', 'boolean'],
        ]);

        if (isset($input['options']) && count(array_filter(array_column($input['options'], 'is_correct'))) !== 1) {
            throw ValidationException::withMessages(['options' => ['Tentukan tepat satu jawaban benar.']]);
        }

        return $input;
    }

    private function replaceOptions(QuizQuestion $question, array $options): void
    {
        $question->options()->delete();
        $question->options()->createMany(array_map(fn ($option, $index) => $option + ['position' => $index + 1], $options, array_keys($options)));
    }
}
