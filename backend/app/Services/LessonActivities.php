<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\LessonActivityProgress;
use App\Models\LessonActivityRelease;
use App\Models\User;
use App\Support\ContentWrite;
use DOMDocument;
use DOMXPath;
use Illuminate\Validation\ValidationException;

class LessonActivities
{
    public function definition(Lesson $lesson): ?array
    {
        $activity = $lesson->activity;
        if (! $activity) {
            return null;
        }

        // Grading rules and correct choice IDs stay on the server.
        return ['version' => $activity['version'], 'starter_html' => $activity['starter_html'] ?? null, 'summary' => $activity['summary'] ?? null, ...(isset($activity['editor_files']) ? ['editor_files' => $activity['editor_files']] : []), ...(isset($activity['introduction']) ? ['introduction' => $activity['introduction']] : []), 'steps' => array_map(fn ($step) => array_diff_key($step,
            array_flip(['correct_option', 'rules', 'instruction_checks'])) + (isset($step['instruction_checks']) ? ['sequential_instructions' => true] : []), $activity['steps'])];
    }

    public function status(User $user, Lesson $lesson): array
    {
        $definition = $lesson->activity;
        abort_unless($definition, 404);
        $ids = array_column($definition['steps'], 'id');
        $records = LessonActivityProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->get()->keyBy('version');
        $eligible = $ids;
        $version = $definition['version'];
        $visited = [];
        $completed = [];
        $instructions = [];
        $releases = null;
        while ($version && ! in_array($version, $visited, true)) {
            $visited[] = $version;
            if ($records->has($version)) {
                $completed = $records[$version]->completed_steps;
                $instructions = $records[$version]->instruction_progress ?? [];
                break;
            }
            $releases ??= LessonActivityRelease::where('lesson_id', $lesson->id)->get(['version', 'previous_version', 'retained_step_ids'])->keyBy('version');
            $release = $releases->get($version);
            if (! $release) {
                break;
            }
            $eligible = array_values(array_intersect($eligible, $release->retained_step_ids));
            $version = $release->previous_version;
        }
        $done = array_values(array_intersect($eligible, $completed));
        $instructionProgress = [];
        foreach ($definition['steps'] as $entry) {
            if (empty($entry['instruction_checks']) || !in_array($entry['id'], $eligible, true)) continue;
            $count = count($entry['instruction_checks']);
            $prefix = [];
            for ($index = 0; $index < $count; $index++) {
                if (!in_array($entry['id'], $done, true) && !in_array($index, $instructions[$entry['id']] ?? [], true)) break;
                $prefix[] = $index;
            }
            $instructionProgress[$entry['id']] = $prefix;
        }

        return ['version' => $definition['version'], 'completed_step_ids' => $done, 'completed_instructions' => $instructionProgress, 'all_passed' => count($done) === count($ids)];
    }

    public function submit(User $user, Lesson $lesson, array $input): array
    {
        return ContentWrite::transaction(function () use ($user, $lesson, $input) {
            User::lockForUpdate()->findOrFail($user->id);
            $lesson = app(StudentLearning::class)->publishedLesson($lesson);
            $user->enrollments()->where('course_id', $lesson->chapter->course_id)->lockForUpdate()->firstOrFail();
            app(LessonAccess::class)->assertOpen($user, $lesson);
            $activity = $lesson->activity;
            abort_unless($activity, 404);
            if ($activity['version'] !== $input['version']) {
                throw ValidationException::withMessages(['version' => ['Aktivitas sudah diperbarui. Muat ulang lesson sebelum mencoba lagi.']]);
            }
            $state = $this->status($user, $lesson);
            $step = null;
            foreach ($activity['steps'] as $entry) {
                if ($entry['id'] === $input['step_id']) {
                    $step = $entry;
                    break;
                }
                if (! in_array($entry['id'], $state['completed_step_ids'], true)) {
                    throw ValidationException::withMessages(['step_id' => ['Selesaikan langkah sebelumnya terlebih dahulu.']]);
                }
            }
            abort_unless($step, 404);
            $result = $this->evaluate($step, $input, $state['completed_instructions'][$step['id']] ?? []);
            $passed = $result['passed'];
            if ($passed || ($result['instruction_passed'] ?? false)) {
                $done = array_values(array_unique([...$state['completed_step_ids'], ...($passed ? [$step['id']] : [])]));
                $instructionProgress = $state['completed_instructions'];
                if (isset($result['completed_instruction_ids'])) $instructionProgress[$step['id']] = $result['completed_instruction_ids'];
                LessonActivityProgress::updateOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id, 'version' => $activity['version']], ['completed_steps' => $done, 'instruction_progress' => $instructionProgress]);
            }

            return [...$result, 'progress' => $this->status($user, $lesson)];
        });
    }

    public function evaluate(array $step, array $input, array $completedInstructions = []): array
    {
        if ($step['type'] === 'reading') {
            $passed = (bool)($input['acknowledged'] ?? false);
            return ['passed'=>$passed,'checks'=>[['id'=>'reading','label'=>'Penjelasan sudah dibaca','passed'=>$passed]],'feedback'=>$passed ? $step['success'] : $step['retry']];
        }
        if ($step['type'] === 'html' && !empty($step['instruction_checks'])) {
            $groups = $step['instruction_checks'];
            $done = [];
            for ($index = 0; $index < count($groups); $index++) {
                if (!in_array($index, $completedInstructions, true)) break;
                $done[] = $index;
            }
            $current = min(count($done), count($groups) - 1);
            $required = array_unique(array_merge([], ...array_slice($groups, 0, $current + 1)));
            $rules = array_values(array_filter($step['rules'], fn ($rule) => in_array($rule['id'], $required, true)));
            $checks = $this->checkHtml($input['html'] ?? '', $rules);
            $instructionPassed = !in_array(false, array_column($checks, 'passed'), true);
            if ($instructionPassed && !in_array($current, $done, true)) $done[] = $current;
            $passed = $instructionPassed && count($done) === count($groups);
            return ['passed' => $passed, 'checks' => $checks, 'instruction_passed' => $instructionPassed, 'instruction_index' => $current,
                'completed_instruction_ids' => $done, 'feedback' => $passed ? $step['success'] : ($instructionPassed ? 'Instruksi berikutnya sudah terbuka.' : $step['retry'])];
        }
        $checks = $step['type'] === 'choice'
            ? [['id' => 'choice', 'label' => 'Jawaban tentang konsep lesson', 'passed' => ($input['option_id'] ?? '') === $step['correct_option']]]
            : $this->checkHtml($input['html'] ?? '', $step['rules']);
        $passed = ! in_array(false, array_column($checks, 'passed'), true);

        return ['passed' => $passed, 'checks' => $checks, 'feedback' => $passed ? $step['success'] : $step['retry']];
    }

    private function checkHtml(string $html, array $rules): array
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument;
            // No evaluation, entity substitution, DTD loading or network access.
            $document->loadHTML('<?xml encoding="UTF-8">'.($html ?: '<body></body>'), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($document);
            foreach (iterator_to_array($xpath->query('//script | //style | //template | //noscript | //svg | //math')) as $inert) {
                $inert->parentNode?->removeChild($inert);
            }
            $source = preg_replace(['/<!--.*?-->/s', '/<(script|style|template|noscript|svg|math)\b[^>]*>.*?<\/\1\s*>/is'], '', $html);

            return array_map(function ($rule) use ($xpath, $source) {
                if (($rule['kind'] ?? '') === 'doctype') {
                    return ['id' => $rule['id'], 'label' => $rule['label'], 'passed' => (bool) preg_match('/^\s*<!doctype\s+html\s*>/i', $source)];
                }
                // A declarative allowlist, never arbitrary XPath, JavaScript or PHP from content.
                $tags = ActivitySchema::TAGS;
                $tag = in_array($rule['tag'] ?? '', $tags, true) ? $rule['tag'] : 'unsupported';
                $nodes = $xpath->query('//'.$tag);
                $matched = 0;
                foreach ($nodes as $node) {
                    if (in_array($tag, ['html', 'head', 'body'], true) && ! preg_match('/<'.$tag.'(?:\s|>)/i', $source)) {
                        continue;
                    }
                    if (isset($rule['parent']) && $node->parentNode?->nodeName !== $rule['parent']) {
                        continue;
                    }
                    foreach ($rule['attributes'] ?? [] as $attribute => $expected) {
                        if (! $node->hasAttribute($attribute) || $node->getAttribute($attribute) !== $expected) {
                            continue 2;
                        }
                    }
                    foreach ($rule['nonempty_attributes'] ?? [] as $attribute) {
                        if (trim($node->getAttribute($attribute)) === '') {
                            continue 2;
                        }
                    }
                    $text = trim(preg_replace('/\s+/u', ' ', $node->textContent));
                    if (isset($rule['text']) && $text !== $rule['text']) {
                        continue;
                    }
                    if (isset($rule['contains']) && ! str_contains($text, $rule['contains'])) {
                        continue;
                    }
                    if (mb_strlen($text) < ($rule['min_length'] ?? 0)) {
                        continue;
                    }
                    $matched++;
                }

                return ['id' => $rule['id'], 'label' => $rule['label'], 'passed' => $matched >= ($rule['min_count'] ?? 1)];
            }, $rules);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
