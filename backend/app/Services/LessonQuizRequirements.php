<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LessonQuizRequirements
{
    public function status(User $user, Lesson $lesson): array
    {
        $quizzes = $lesson->quizzes()->where('status','published')->get(['id','title','pass_percentage']);
        $best = $user->quizAttempts()->whereIn('quiz_id',$quizzes->modelKeys())
            ->selectRaw('quiz_id, MAX(percentage) as best_percentage')->groupBy('quiz_id')->pluck('best_percentage','quiz_id');
        $requirements = $quizzes->map(fn ($quiz)=>[
            'id'=>$quiz->id, 'title'=>$quiz->title, 'pass_percentage'=>$quiz->pass_percentage,
            'best_percentage'=>isset($best[$quiz->id]) ? (int) $best[$quiz->id] : null,
            'passed'=>isset($best[$quiz->id]) && (int) $best[$quiz->id] >= $quiz->pass_percentage,
        ])->all();
        return ['lesson_id'=>$lesson->id,'quizzes'=>$requirements,'all_quizzes_passed'=>!in_array(false,array_column($requirements,'passed'),true)];
    }

    public function assertPassed(User $user, Lesson $lesson): void
    {
        foreach ($this->status($user,$lesson)['quizzes'] as $quiz) {
            if (!$quiz['passed']) throw ValidationException::withMessages(['quiz_required'=>['Luluskan '.$quiz['title'].' dengan nilai minimal '.$quiz['pass_percentage'].'% sebelum melanjutkan.']]);
        }
    }
}
