<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Lesson;
use App\Services\ActivityAuthoring;
use App\Services\ActivitySchema;
use App\Services\LessonActivities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonActivityController
{
    public function show(Lesson $lesson, ActivityAuthoring $authoring): JsonResponse
    {
        return response()->json(['data' => $authoring->document($lesson)]);
    }

    public function save(Request $request, Lesson $lesson, ActivityAuthoring $authoring): JsonResponse
    {
        $input = $request->validate(['revision' => ['required', 'integer', 'min:0'], 'activity' => ['required', 'array']]);

        return $this->show($authoring->save($lesson, $input['revision'], $input['activity']), $authoring);
    }

    public function publish(Request $request, Lesson $lesson, ActivityAuthoring $authoring): JsonResponse
    {
        $input = $request->validate(['revision' => ['required', 'integer', 'min:0']]);

        return $this->show($authoring->publish($lesson, $input['revision']), $authoring);
    }

    public function discard(Request $request, Lesson $lesson, ActivityAuthoring $authoring): JsonResponse
    {
        $input = $request->validate(['revision' => ['required', 'integer', 'min:0']]);

        return $this->show($authoring->discard($lesson, $input['revision']), $authoring);
    }

    public function preview(Request $request, Lesson $lesson, ActivitySchema $schema, LessonActivities $activities): JsonResponse
    {
        $input = $request->validate(['activity' => ['required', 'array'], 'step_id' => ['required', 'string', 'max:80'],
            'option_id' => ['nullable', 'string', 'max:80'], 'html' => ['nullable', 'string', 'max:20000'], 'acknowledged'=>['sometimes','boolean'],
            'completed_instruction_ids' => ['sometimes','array','list','max:10'], 'completed_instruction_ids.*' => ['integer','min:0','max:9']]);
        $definition = $schema->validate($input['activity'], publish: true);
        $step = collect($definition['steps'])->firstWhere('id', $input['step_id']);
        abort_unless($step, 422, 'Pilih langkah yang ada pada draft ini.');

        return response()->json(['data' => $activities->evaluate($step, $input, $input['completed_instruction_ids'] ?? [])]);
    }
}
