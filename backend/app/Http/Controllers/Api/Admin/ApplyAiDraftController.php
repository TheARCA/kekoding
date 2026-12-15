<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\AiTask;
use App\Models\AiDraft;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ApplyAiDraftController
{
    public function __invoke(AiDraft $draft): JsonResponse
    {
        $draft = ContentWrite::transaction(function () use ($draft) {
            $draft = AiDraft::lockForUpdate()->findOrFail($draft->id);
            abort_unless($draft->status === 'approved', 409, 'Tinjau dan setujui draf terlebih dahulu.');
            if ($draft->applied_at) {
                return $draft;
            }
            $data = (array) $draft->content;
            if ($draft->task === AiTask::Lesson && $draft->target_type === 'chapter') {
                $chapter = Chapter::lockForUpdate()->findOrFail($draft->target_id);
                $entry = $chapter->lessons()->create([
                    'title' => $data['title'], 'content' => $data['content'],
                    'slug' => Str::slug($data['title']).'-ai-'.$draft->id,
                    'position' => ($chapter->lessons()->max('position') ?? 0) + 1,
                ]);
                $type = 'lesson';
            } elseif ($draft->task === AiTask::Quiz && $draft->target_type === 'lesson') {
                $lesson = Lesson::lockForUpdate()->findOrFail($draft->target_id);
                $entry = $lesson->quizzes()->create([
                    'title' => $data['title'], 'description' => $data['description'],
                    'pass_percentage' => $data['pass_percentage'],
                    'position' => ($lesson->quizzes()->max('position') ?? 0) + 1,
                ]);
                foreach ($data['questions'] as $i => $question) {
                    $row = $entry->questions()->create([
                        'prompt' => $question->prompt, 'points' => $question->points,
                        'explanation' => $question->explanation, 'position' => $i + 1,
                    ]);
                    foreach ($question->options as $j => $option) {
                        $row->options()->create((array) $option + ['position' => $j + 1]);
                    }
                }
                $type = 'quiz';
            } else {
                abort(422, 'Penerapan langsung tersedia untuk lesson dan kuis. Salin hasil lainnya ke editor untuk ditinjau.');
            }
            $draft->applied_at = now();
            $draft->applied_type = $type;
            $draft->applied_id = $entry->id;
            $draft->save();
            return $draft;
        });
        return response()->json(['data' => $draft]);
    }
}
