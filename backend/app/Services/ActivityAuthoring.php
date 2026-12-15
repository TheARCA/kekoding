<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\LessonActivityRelease;
use App\Support\ContentWrite;
use Illuminate\Support\Str;

class ActivityAuthoring
{
    public function __construct(private ActivitySchema $schema) {}

    public function document(Lesson $lesson): array
    {
        return ['revision' => $lesson->activity_revision, 'published' => $lesson->activity, 'draft' => $lesson->activity_draft,
            'history' => LessonActivityRelease::where('lesson_id', $lesson->id)->latest('id')->limit(10)
                ->get(['version', 'created_at'])->toArray(), 'catalog' => ['tags' => ActivitySchema::TAGS, 'attributes' => ActivitySchema::ATTRIBUTES]];
    }

    public function save(Lesson $lesson, int $revision, array $activity): Lesson
    {
        $draft = $this->schema->validate($activity);

        return ContentWrite::transaction(function () use ($lesson, $revision, $draft) {
            $lesson = $this->locked($lesson, $revision);
            $lesson->forceFill(['activity_draft' => $draft, 'activity_revision' => $revision + 1])->save();

            return $lesson;
        });
    }

    public function publish(Lesson $lesson, int $revision): Lesson
    {
        return ContentWrite::transaction(function () use ($lesson, $revision) {
            $lesson = $this->locked($lesson, $revision);
            abort_unless($lesson->activity_draft !== null, 422, 'Simpan draft aktivitas sebelum menerbitkan.');
            $draft = $this->schema->validate($lesson->activity_draft, publish: true);
            $previous = $lesson->activity;
            $previousEditable = $this->schema->editable($previous);
            if ($draft !== $previousEditable) {
                $retained = $this->schema->retained($previousEditable, $draft);
                if ($previous) {
                    LessonActivityRelease::firstOrCreate(['lesson_id' => $lesson->id, 'version' => $previous['version']], [
                        'previous_version' => null, 'definition' => $previous, 'retained_step_ids' => [],
                    ]);
                }
                $definition = ['version' => 'activity-'.Str::ulid(), ...$draft];
                LessonActivityRelease::create(['lesson_id' => $lesson->id, 'version' => $definition['version'],
                    'previous_version' => $previous['version'] ?? null, 'definition' => $definition, 'retained_step_ids' => $retained]);
                $lesson->forceFill(['activity' => $definition]);
            }
            $lesson->forceFill(['activity_draft' => null, 'activity_revision' => $revision + 1])->save();

            return $lesson;
        });
    }

    public function discard(Lesson $lesson, int $revision): Lesson
    {
        return ContentWrite::transaction(function () use ($lesson, $revision) {
            $lesson = $this->locked($lesson, $revision);
            $lesson->forceFill(['activity_draft' => null, 'activity_revision' => $revision + 1])->save();

            return $lesson;
        });
    }

    private function locked(Lesson $lesson, int $revision): Lesson
    {
        $lesson = Lesson::lockForUpdate()->findOrFail($lesson->id);
        abort_unless($lesson->activity_revision === $revision, 409, 'Aktivitas sudah diubah dari tab atau oleh admin lain. Muat data server sebelum menyimpan lagi.');

        return $lesson;
    }
}
