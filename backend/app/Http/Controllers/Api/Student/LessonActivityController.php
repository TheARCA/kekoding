<?php

namespace App\Http\Controllers\Api\Student;

use App\Models\Lesson;
use App\Services\LessonAccess;
use App\Services\LessonActivities;
use App\Services\StudentLearning;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonActivityController
{
    public function show(Request $request, Lesson $lesson, StudentLearning $learning, LessonActivities $activities): JsonResponse
    {
        $lesson = $learning->publishedLesson($lesson);
        app(LessonAccess::class)->assertOpen($request->user(), $lesson);
        return response()->json(['data' => $activities->status($request->user(), $lesson)]);
    }

    public function submit(Request $request, Lesson $lesson, LessonActivities $activities): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'string', 'max:40'], 'step_id' => ['required', 'string', 'max:80'],
            'option_id' => ['nullable', 'string', 'max:80'], 'html' => ['nullable', 'string', 'max:20000'],
            'acknowledged' => ['sometimes', 'boolean'],
        ]);
        return response()->json(['data' => $activities->submit($request->user(), $lesson, $input)]);
    }
}
