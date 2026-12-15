<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivitySchema
{
    public const TAGS = ['html', 'head', 'body', 'title', 'meta', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span', 'br', 'ul', 'ol', 'li', 'strong', 'em', 'a', 'img', 'header', 'nav', 'main', 'section', 'footer', 'table', 'caption', 'thead', 'tbody', 'tr', 'th', 'td', 'form', 'label', 'input', 'button', 'textarea'];

    public const ATTRIBUTES = ['href', 'src', 'alt', 'id', 'class', 'width', 'height', 'target', 'rel', 'for', 'type', 'name', 'value', 'scope', 'lang', 'charset', 'content', 'placeholder', 'min', 'max', 'step', 'required', 'checked', 'multiple', 'disabled', 'tabindex'];

    public function validate(array $activity, bool $publish = false): array
    {
        if (strlen(json_encode($activity)) > 300000) {
            throw ValidationException::withMessages(['activity' => 'Total isi aktivitas melebihi batas 300 KB.']);
        }
        $text = fn (int $max, bool $required = false) => [$required && $publish ? 'required' : 'nullable', 'string', 'max:'.$max];
        $id = ['required', 'string', 'max:80', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/'];
        $validator = Validator::make(['activity' => $activity], [
            'activity' => ['required', 'array:starter_html,summary,introduction,editor_files,steps'],
            'activity.editor_files' => ['sometimes', 'array', 'list', 'min:1', 'max:2'],
            'activity.editor_files.*' => ['required', 'distinct', Rule::in(['html', 'css'])],
            'activity.introduction' => ['sometimes', 'array:title,body'],
            'activity.introduction.title' => $text(150),
            'activity.introduction.body' => $text(6000),
            'activity.starter_html' => $text(20000), 'activity.summary' => $text(1500),
            'activity.steps' => ['present', 'array', 'list', 'max:20', ...($publish ? ['min:1'] : [])],
            'activity.steps.*' => ['required', 'array:id,type,title,explanation,example,instructions,hint,success,retry,question,options,correct_option,rules,visual,starter_html,instruction_checks,instruction_hints'],
            'activity.steps.*.instruction_hints' => ['sometimes', 'array', 'list', 'max:10'],
            'activity.steps.*.instruction_hints.*' => ['required', 'array:text,code'],
            'activity.steps.*.instruction_hints.*.text' => $text(1500),
            'activity.steps.*.instruction_hints.*.code' => $text(20000),
            'activity.steps.*.instruction_checks' => ['sometimes', 'array', 'list', 'max:10'],
            'activity.steps.*.instruction_checks.*' => ['required', 'array', 'list', 'max:20'],
            'activity.steps.*.instruction_checks.*.*' => $id,
            'activity.steps.*.starter_html' => $text(20000),
            'activity.steps.*.id' => $id, 'activity.steps.*.type' => ['required', Rule::in(['choice', 'html', 'reading'])],
            'activity.steps.*.visual' => ['sometimes', 'array:type,tag,content'],
            'activity.steps.*.visual.type' => ['sometimes', Rule::in(['html-element'])],
            'activity.steps.*.visual.tag' => ['nullable', Rule::in(array_values(array_diff(self::TAGS, ['meta','img','input','br'])))],
            'activity.steps.*.visual.content' => $text(120),
            'activity.steps.*.title' => $text(150, true), 'activity.steps.*.explanation' => $text(6000, true),
            'activity.steps.*.example' => $text(20000), 'activity.steps.*.hint' => $text(1500),
            'activity.steps.*.success' => $text(1500, true), 'activity.steps.*.retry' => $text(1500, true),
            'activity.steps.*.question' => $text(1500), 'activity.steps.*.correct_option' => $text(80),
            'activity.steps.*.options' => ['sometimes', 'array', 'list', 'max:6'],
            'activity.steps.*.options.*' => ['required', 'array:id,text'],
            'activity.steps.*.options.*.id' => $id, 'activity.steps.*.options.*.text' => $text(1000),
            'activity.steps.*.instructions' => ['sometimes', 'array', 'list', 'max:10'],
            'activity.steps.*.instructions.*' => $text(1500),
            'activity.steps.*.rules' => ['sometimes', 'array', 'list', 'max:20'],
            'activity.steps.*.rules.*' => ['required', 'array:id,kind,tag,label,parent,text,contains,min_length,min_count,attributes,nonempty_attributes'],
            'activity.steps.*.rules.*.id' => $id,
            'activity.steps.*.rules.*.kind' => ['sometimes', Rule::in(['element', 'doctype'])],
            'activity.steps.*.rules.*.tag' => ['nullable', Rule::in(self::TAGS)],
            'activity.steps.*.rules.*.parent' => ['nullable', Rule::in(self::TAGS)],
            'activity.steps.*.rules.*.label' => $text(300),
            'activity.steps.*.rules.*.text' => $text(1500), 'activity.steps.*.rules.*.contains' => $text(1500),
            'activity.steps.*.rules.*.min_length' => ['sometimes', 'integer', 'min:1', 'max:20000'],
            'activity.steps.*.rules.*.min_count' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'activity.steps.*.rules.*.attributes' => ['sometimes', 'array:'.implode(',', self::ATTRIBUTES), 'max:20'],
            'activity.steps.*.rules.*.attributes.*' => $text(1500),
            'activity.steps.*.rules.*.nonempty_attributes' => ['sometimes', 'array', 'list', 'max:20'],
            'activity.steps.*.rules.*.nonempty_attributes.*' => ['required', Rule::in(self::ATTRIBUTES)],
        ], [
            'required' => 'Isi :attribute terlebih dahulu.', 'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.', 'max.array' => ':attribute maksimal :max item.',
            'min.array' => ':attribute memerlukan sedikitnya :min item.', 'in' => 'Pilih nilai yang tersedia untuk :attribute.',
            'array' => 'Format :attribute belum sesuai.', 'regex' => 'Identitas :attribute belum sesuai.',
        ], ['activity.steps' => 'langkah aktivitas']);
        $labels = [];
        foreach (is_array($activity['steps'] ?? null) ? $activity['steps'] : [] as $index => $step) {
            foreach (['title' => 'judul', 'explanation' => 'penjelasan', 'question' => 'pertanyaan', 'success' => 'pesan berhasil', 'retry' => 'pesan percobaan ulang', 'options' => 'pilihan jawaban', 'correct_option' => 'jawaban benar', 'instructions' => 'instruksi', 'rules' => 'pemeriksaan'] as $key => $label) {
                $labels['activity.steps.'.$index.'.'.$key] = $label.' langkah '.($index + 1);
            }
        }
        $validator->setAttributeNames($labels);
        $validator->validate();
        $errors = [];
        if (isset($activity['editor_files']) && !in_array('html', $activity['editor_files'], true)) {
            $errors['activity.editor_files'] = 'Sertakan file HTML sebagai halaman pratinjau.';
        }
        if ($publish && isset($activity['introduction']) && (filled($activity['introduction']['title'] ?? null) || filled($activity['introduction']['body'] ?? null))) {
            foreach (['title' => 'judul', 'body' => 'isi'] as $key => $label) {
                if (blank($activity['introduction'][$key] ?? null)) {
                    $errors['activity.introduction.'.$key] = 'Lengkapi '.$label.' pengantar lesson.';
                }
            }
        }
        $stepIds = [];
        foreach ($activity['steps'] as $index => &$step) {
            $field = 'activity.steps.'.$index;
            if (in_array($step['id'], $stepIds, true)) {
                $errors[$field.'.id'] = 'ID langkah harus berbeda.';
            }
            $stepIds[] = $step['id'];
            foreach (['title', 'explanation', 'example', 'hint', 'success', 'retry'] as $key) {
                $step[$key] = $step[$key] ?? '';
            }
            if (array_key_exists('starter_html', $step)) {
                if ($step['type'] !== 'html') $errors[$field.'.starter_html'] = 'Kode awal per langkah hanya digunakan pada latihan HTML.';
                $step['starter_html'] ??= '';
            }
            if ($step['type'] !== 'html' && isset($step['instruction_checks'])) $errors[$field.'.instruction_checks'] = 'Pemeriksaan per instruksi hanya tersedia untuk latihan HTML.';
            if (isset($step['instruction_hints'])) {
                if ($step['type'] !== 'html') $errors[$field.'.instruction_hints'] = 'Petunjuk per instruksi hanya tersedia untuk latihan HTML.';
                if ($publish && count($step['instruction_hints']) !== count($step['instructions'] ?? [])) $errors[$field.'.instruction_hints'] = 'Sediakan satu pengaturan petunjuk untuk setiap instruksi; boleh dikosongkan.';
                foreach ($step['instruction_hints'] as &$hint) $hint = ['text'=>$hint['text'] ?? '', 'code'=>$hint['code'] ?? ''];
                unset($hint);
            }
            if ($step['type'] !== 'reading' && isset($step['visual'])) $errors[$field.'.visual'] = 'Diagram hanya digunakan pada penjelasan visual.';
            if ($step['type'] === 'reading') {
                if (isset($step['rules']) || isset($step['options']) || isset($step['question']) || isset($step['correct_option'])) $errors[$field] = 'Penjelasan visual memakai konfirmasi baca, bukan jawaban atau pemeriksaan HTML.';
                $step['instructions'] ??= [];
                if ($publish) {
                    foreach (['type','tag','content'] as $key) {
                        if (blank($step['visual'][$key] ?? null)) $errors[$field.'.visual.'.$key] = 'Lengkapi diagram penjelasan visual.';
                    }
                    if (!$step['instructions'] || in_array('', array_map(fn($line)=>trim((string)$line), $step['instructions']), true)) $errors[$field.'.instructions'] = 'Isi instruksi membaca diagram.';
                }
            } elseif ($step['type'] === 'choice') {
                if (isset($step['rules']) || isset($step['instructions'])) {
                    $errors[$field] = 'Pilihan ganda tidak memakai pemeriksaan HTML.';
                }
                $step['question'] ??= '';
                $step['options'] ??= [];
                $step['correct_option'] ??= '';
                $optionIds = array_column($step['options'], 'id');
                if (count($optionIds) !== count(array_unique($optionIds))) {
                    $errors[$field.'.options'] = 'ID pilihan jawaban harus berbeda dalam satu langkah.';
                }
                foreach ($step['options'] as &$option) {
                    $option['text'] ??= '';
                }
                unset($option);
                if ($publish) {
                    if (blank($step['question'])) {
                        $errors[$field.'.question'] = 'Isi pertanyaan pada langkah '.($index + 1).'.';
                    }
                    if (count($optionIds) < 2) {
                        $errors[$field.'.options'] = 'Tambahkan sedikitnya dua pilihan jawaban.';
                    }
                    if (! in_array($step['correct_option'], $optionIds, true)) {
                        $errors[$field.'.correct_option'] = 'Pilih satu jawaban benar dari pilihan yang tersedia.';
                    }
                    $texts = array_map(fn ($option) => mb_strtolower(trim($option['text'])), $step['options']);
                    if (in_array('', $texts, true) || count($texts) !== count(array_unique($texts))) {
                        $errors[$field.'.options'] = 'Isi setiap pilihan dengan teks yang berbeda.';
                    }
                }
            } else {
                if (isset($step['options']) || isset($step['question']) || isset($step['correct_option'])) {
                    $errors[$field] = 'Latihan HTML tidak memakai pilihan jawaban.';
                }
                $step['instructions'] ??= [];
                $step['rules'] ??= [];
                $ruleIds = array_column($step['rules'], 'id');
                if ($publish && isset($step['instruction_checks'])) {
                    $groups = $step['instruction_checks'];
                    $assigned = array_merge([], ...$groups);
                    if (count($groups) !== count($step['instructions']) || in_array([], $groups, true) || array_diff($assigned, $ruleIds) || array_diff($ruleIds, $assigned)) {
                        $errors[$field.'.instruction_checks'] = 'Pilih pemeriksaan untuk setiap instruksi dan gunakan semua pemeriksaan yang tersedia.';
                    }
                }
                if (count($ruleIds) !== count(array_unique($ruleIds))) {
                    $errors[$field.'.rules'] = 'ID pemeriksaan harus berbeda dalam satu langkah.';
                }
                if ($publish && (count($step['instructions']) < 1 || count(array_filter($step['instructions'], fn ($line) => filled($line))) !== count($step['instructions']))) {
                    $errors[$field.'.instructions'] = 'Isi sedikitnya satu instruksi latihan.';
                }
                if ($publish && count($ruleIds) < 1) {
                    $errors[$field.'.rules'] = 'Tambahkan sedikitnya satu pemeriksaan untuk latihan HTML.';
                }
                foreach ($step['rules'] as $ruleIndex => &$rule) {
                    $rule['kind'] ??= 'element';
                    $rule['label'] ??= '';
                    if ($rule['kind'] === 'doctype') {
                        $rule = array_intersect_key($rule, array_flip(['id', 'kind', 'label']));
                    } else {
                        if ($publish && blank($rule['tag'] ?? null)) {
                            $errors[$field.'.rules.'.$ruleIndex.'.tag'] = 'Pilih elemen HTML yang diperiksa.';
                        }
                        foreach ($rule['attributes'] ?? [] as $key => $value) {
                            $rule['attributes'][$key] = $value ?? '';
                        }
                        if (blank($rule['parent'] ?? null)) {
                            unset($rule['parent']);
                        }
                        foreach (['text', 'contains'] as $key) {
                            if (array_key_exists($key, $rule)) {
                                $rule[$key] ??= '';
                                if ($publish && blank($rule[$key])) {
                                    $errors[$field.'.rules.'.$ruleIndex.'.'.$key] = 'Isi target teks untuk pemeriksaan ini.';
                                }
                            }
                        }
                        if (count(array_intersect(['text', 'contains', 'min_length'], array_keys($rule))) > 1) {
                            $errors[$field.'.rules.'.$ruleIndex] = 'Pilih satu syarat isi teks pada setiap pemeriksaan.';
                        }
                    }
                    if ($publish && blank($rule['label'])) {
                        $errors[$field.'.rules.'.$ruleIndex.'.label'] = 'Isi keterangan checklist agar pelajar memahami targetnya.';
                    }
                }
                unset($rule);
            }
        }
        unset($step);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $result = ['starter_html' => $activity['starter_html'] ?? '', 'summary' => $activity['summary'] ?? '', 'steps' => $activity['steps']];
        if (isset($activity['editor_files'])) $result['editor_files'] = $activity['editor_files'];
        if (isset($activity['introduction']) && (filled($activity['introduction']['title'] ?? null) || filled($activity['introduction']['body'] ?? null))) {
            $result['introduction'] = ['title' => $activity['introduction']['title'] ?? '', 'body' => $activity['introduction']['body'] ?? ''];
        }

        return $result;
    }

    public function editable(?array $activity): ?array
    {
        if (! $activity) {
            return null;
        }
        unset($activity['version']);

        return $this->validate($activity);
    }

    public function retained(?array $previous, array $next): array
    {
        $old = collect($previous['steps'] ?? [])->keyBy('id');

        return array_values(array_map(fn ($step) => $step['id'], array_filter($next['steps'], fn ($step) => $old->has($step['id']) && $this->signature($old[$step['id']]) === $this->signature($step))));
    }

    private function signature(array $step): string
    {
        if ($step['type'] === 'reading') {
            $visual = $step['visual'] ?? [];

            return json_encode([
                'type' => 'reading',
                'explanation' => $step['explanation'] ?? '',
                'instructions' => $step['instructions'] ?? [],
                'visual' => ['type' => $visual['type'] ?? null, 'tag' => $visual['tag'] ?? null, 'content' => $visual['content'] ?? null],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $value = $step['type'] === 'choice' ? array_intersect_key($step, array_flip(['type', 'question', 'options', 'correct_option']))
            : ['type' => 'html', 'rules' => array_map(function ($rule) {
                unset($rule['id'], $rule['label']);
                $rule['kind'] ??= 'element';
                if (isset($rule['attributes'])) {
                    ksort($rule['attributes']);
                }
                ksort($rule);

                return $rule;
            }, $step['rules'])];
        if ($step['type'] === 'html' && isset($step['instruction_checks'])) {
            // Compare rule meaning, not editor-generated IDs, when retaining progress.
            $positions = array_flip(array_column($step['rules'], 'id'));
            $value['instruction_checks'] = array_map(function ($ids) use ($positions) {
                $indexes = array_map(fn ($id) => $positions[$id] ?? -1, $ids);
                sort($indexes);
                return array_values(array_unique($indexes));
            }, $step['instruction_checks']);
        }
        ksort($value);

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
