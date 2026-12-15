<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\AiTask;
use App\Http\Resources\AiDraftResource;
use App\Models\AiDraft;
use App\Models\Category;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\ProgrammingLanguage;
use App\Services\AiOutput;
use App\Services\LearningAi;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AiDraftController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
        ]);
        $drafts = AiDraft::query()->select([
            'id', 'task', 'target_type', 'target_id', 'language_id', 'status', 'created_by', 'reviewed_by', 'reviewed_at', 'created_at', 'updated_at',
        ])->orderByDesc('id');
        if (isset($filters['status'])) {
            $drafts->where('status', $filters['status']);
        }

        return AiDraftResource::collection($drafts->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(AiDraft $draft): JsonResponse
    {
        return response()->json(['data' => $draft]);
    }

    public function lesson(Request $request, Chapter $chapter, LearningAi $ai): JsonResponse
    {
        return $this->createLesson($request, $chapter, $ai);
    }

    public function generate(Request $request, AiTask $task, LearningAi $ai): JsonResponse
    {
        if ($task === AiTask::Lesson) {
            $data = $request->validate(['chapter_id' => ['required', 'integer']]);

            return $this->createLesson($request, Chapter::findOrFail($data['chapter_id']), $ai);
        }

        if ($task === AiTask::Seo) {
            $target = $request->validate(['target_type' => ['required', Rule::in(['course', 'lesson'])], 'target_id' => ['required', 'integer']]);
            $entry = $target['target_type'] === 'course' ? Course::findOrFail($target['target_id']) : Lesson::findOrFail($target['target_id']);

            return $this->saveDraft($request, $ai, $task, $target['target_type'], $entry->id, [
                'title' => $entry->title, 'content' => Str::limit((string) ($entry->content ?? $entry->description), 12000, ''),
            ]);
        }

        if ($task === AiTask::Challenge) {
            $data = $request->validate([
                'category_id' => ['required', 'integer'], 'topic' => ['required', 'string', 'max:255'],
                'difficulty' => ['nullable', Rule::in(ContentInput::DIFFICULTIES)],
            ]);
            $category = Category::findOrFail($data['category_id']);

            return $this->saveDraft($request, $ai, $task, 'category', $category->id, [
                'topic' => $data['topic'], 'category' => $category->name, 'difficulty' => $data['difficulty'] ?? 'beginner',
            ]);
        }

        $data = $request->validate([
            'lesson_id' => ['required', 'integer'], 'topic' => ['nullable', 'string', 'max:255'],
        ]);
        $lesson = Lesson::findOrFail($data['lesson_id']);
        $input = ['title' => $lesson->title, 'content' => Str::limit((string) $lesson->content, 12000, '')];
        if (isset($data['topic'])) {
            $input['topic'] = $data['topic'];
        }
        if ($task === AiTask::CodeExample) {
            $target = $request->validate(['language_id' => ['required', 'integer']]);
            $language = ProgrammingLanguage::findOrFail($target['language_id']);
            $input['language'] = $language->name;

            return $this->saveDraft($request, $ai, $task, 'lesson', $lesson->id, $input, $language->id);
        }

        return $this->saveDraft($request, $ai, $task, 'lesson', $lesson->id, $input);
    }

    public function update(Request $request, AiDraft $draft, AiOutput $output): JsonResponse
    {
        $body = json_decode($request->getContent());
        $content = $body->content ?? null;
        if (!$output->valid($draft->task, $content)) {
            throw ValidationException::withMessages(['content' => ['Isi draf harus mengikuti format hasil generasi.']]);
        }

        return $this->change($draft, fn (AiDraft $locked) => $locked->content = $content);
    }

    public function review(Request $request, AiDraft $draft): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:status,rejected'],
        ]);

        return $this->change($draft, function (AiDraft $locked) use ($request, $data) {
            $locked->status = $data['status'];
            $locked->review_note = $data['note'] ?? null;
            $locked->reviewed_at = now();
            $locked->reviewed_by = $request->user()->id;
        });
    }

    private function change(AiDraft $draft, callable $action): JsonResponse
    {
        $draft = ContentWrite::transaction(function () use ($draft, $action) {
            $draft = AiDraft::lockForUpdate()->findOrFail($draft->id);
            abort_unless($draft->status === 'pending', 409, 'Draf ini sudah ditinjau.');
            $action($draft);
            $draft->save();

            return $draft;
        });

        return $this->show($draft);
    }

    private function createLesson(Request $request, Chapter $chapter, LearningAi $ai): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'string', 'max:255'],
            'objectives' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->saveDraft($request, $ai, AiTask::Lesson, 'chapter', $chapter->id, $data + [
            'chapter' => $chapter->title, 'course' => $chapter->course->title,
        ]);
    }

    private function saveDraft(Request $request, LearningAi $ai, AiTask $task, string $type, int $id, array $input, ?int $languageId = null): JsonResponse
    {
        $content = $ai->generate($request->user(), $task, $input);
        $draft = AiDraft::create([
            'created_by' => $request->user()->id, 'task' => $task, 'target_type' => $type,
            'target_id' => $id, 'language_id' => $languageId, 'content' => $content,
        ]);

        return response()->json(['data' => $draft], 201);
    }
}
