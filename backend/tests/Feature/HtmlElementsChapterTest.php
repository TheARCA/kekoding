<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Services\ActivitySchema;
use App\Services\LessonActivities;
use Database\Seeders\HtmlFoundationsSeeder;
use Database\Seeders\HtmlElementsChapterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class HtmlElementsChapterTest extends TestCase
{
    use RefreshDatabase;

    private function install(): array
    {
        $this->seed(HtmlFoundationsSeeder::class);
        $course = Course::where('slug','belajar-html-dari-nol')->firstOrFail();
        $course->lessons()->update(['lessons.status'=>'draft']);
        $this->seed(HtmlElementsChapterSeeder::class);
        return [$course,$course->chapters()->where('slug','elemen-dan-struktur')->firstOrFail()->lessons()->published()->orderBy('position')->get()];
    }

    public function test_original_chapter_is_complete_editable_and_reruns_preserve_studio_content(): void
    {
        [$course,$lessons] = $this->install();
        $this->assertCount(3,$lessons);
        $this->assertSame([16,12,1],$lessons->map(fn($lesson)=>count($lesson->activity['steps']))->all());
        $this->assertSame(2,$lessons->sum(fn($lesson)=>$lesson->quizzes()->where('status','published')->count()));
        $schema = app(ActivitySchema::class); $grader = app(LessonActivities::class);
        $source = require database_path('content/html-basics/kekoding-original.php');
        foreach ($lessons as $lesson) {
            $definition = $schema->validate($schema->editable($lesson->activity),true);
            foreach ($definition['steps'] as $step) {
                if (!isset($source['solutions'][$step['id']])) continue;
                $completed = [];
                if ($step['type']==='html') $this->assertFalse($grader->evaluate($step,['html'=>''])['instruction_passed'] ?? false,$step['id']);
                foreach (range(1,count($step['instruction_checks'] ?? [1])) as $_) {
                    $result = $grader->evaluate($step,$source['solutions'][$step['id']],$completed);
                    $completed = $result['completed_instruction_ids'] ?? [];
                }
                $this->assertTrue($result['passed'],$step['id'].' correct sample must pass');
            }
            foreach ($grader->definition($lesson)['steps'] as $public) {
                $this->assertArrayNotHasKey('rules',$public);
                $this->assertArrayNotHasKey('correct_option',$public);
                $this->assertArrayNotHasKey('solutions',$public);
            }
        }
        $first=$lessons[0]; $edited=$schema->editable($first->activity); $edited['steps'][4]['explanation']='Suntingan asli dari Studio.';
        $author=app(\App\Services\ActivityAuthoring::class); $saved=$author->save($first,$first->activity_revision,$edited); $author->publish($saved,$saved->activity_revision);
        $this->seed(HtmlElementsChapterSeeder::class);
        $this->assertSame('Suntingan asli dari Studio.',$first->fresh()->activity['steps'][4]['explanation']);
        $this->assertSame(3,$course->lessons()->published()->count());
        $this->assertSame(16,\App\Models\QuizQuestion::whereHas('quiz.lesson.chapter',fn($q)=>$q->where('slug','elemen-dan-struktur'))->count());
    }

    public function test_new_lessons_and_project_require_previous_completion_and_quiz_results_are_saved(): void
    {
        [$course,$lessons]=$this->install(); $user=User::factory()->create();
        Auth::forgetGuards(); $headers=['Authorization'=>'Bearer '.$user->createToken('chapter-test')->plainTextToken];
        $this->putJson('/api/v1/me/enrollments/'.$course->id,[],$headers)->assertCreated();
        $project=$lessons[2];
        $this->postJson('/api/v1/me/lessons/'.$project->id.'/activity/check',['version'=>$project->activity['version'],'step_id'=>'project-learning-journal','html'=>'<body></body>'],$headers)->assertUnprocessable();
        $quiz=$lessons[1]->quizzes()->firstOrFail();
        $this->getJson('/api/v1/me/quizzes/'.$quiz->id,$headers)->assertUnprocessable();
        foreach ([$lessons[0],$lessons[1]] as $lesson) {
            \App\Models\LessonActivityProgress::create(['user_id'=>$user->id,'lesson_id'=>$lesson->id,'version'=>$lesson->activity['version'],'completed_steps'=>array_column($lesson->activity['steps'],'id')]);
            $this->putJson('/api/v1/me/enrollments/'.$course->id.'/lessons/'.$lesson->id.'/completion',[],$headers)->assertUnprocessable()->assertJsonValidationErrors('quiz_required');
            $evaluation=$lesson->quizzes()->firstOrFail();
            $answers=$evaluation->questions()->with('options')->get()->map(fn($q)=>['question_id'=>$q->id,'option_id'=>$q->options->firstWhere('is_correct',true)->id])->all();
            $this->postJson('/api/v1/me/quizzes/'.$evaluation->id.'/attempts',['answers'=>$answers],$headers)->assertCreated()->assertJsonPath('data.passed',true);
            $this->putJson('/api/v1/me/enrollments/'.$course->id.'/lessons/'.$lesson->id.'/completion',[],$headers)->assertOk();
        }
        $this->getJson('/api/v1/me/quizzes/'.$quiz->id,$headers)->assertOk()->assertJsonCount(8,'data.questions')->assertJsonMissingPath('data.questions.0.options.0.is_correct');
        $answers=$quiz->questions()->with('options')->get()->map(fn($q)=>['question_id'=>$q->id,'option_id'=>$q->options->firstWhere('is_correct',true)->id])->all();
        $this->postJson('/api/v1/me/quizzes/'.$quiz->id.'/attempts',['submission_id'=>(string)\Illuminate\Support\Str::uuid(),'answers'=>$answers],$headers)->assertCreated()->assertJsonPath('data.percentage',100)->assertJsonPath('data.passed',true);
        $this->assertDatabaseHas('quiz_attempts',['user_id'=>$user->id,'quiz_id'=>$quiz->id,'percentage'=>100]);
        $this->putJson('/api/v1/me/enrollments/'.$course->id.'/lessons/'.$project->id.'/completion',[],$headers)->assertUnprocessable();
        $source=require database_path('content/html-basics/kekoding-original.php');
        $step=$project->activity['steps'][0]; $grader=app(LessonActivities::class); $solution=$source['solutions'][$step['id']]['html'];
        $this->assertFalse($grader->evaluate($step,['html'=>preg_replace('/<!doctype html>/i','',$solution)],[0,1,2])['passed']);
        $this->assertFalse($grader->evaluate($step,['html'=>str_replace('alt="Ilustrasi laptop di meja belajar"','alt=""',$solution)],[0,1,2])['passed']);
        $this->assertFalse($grader->evaluate($step,['html'=>str_replace('href="#target"','href="#hilang"',$solution)],[0,1,2])['passed']);
    }
}
