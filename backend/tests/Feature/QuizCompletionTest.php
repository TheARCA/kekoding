<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class QuizCompletionTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $category=Category::create(['name'=>'HTML','slug'=>'html']);
        $course=$category->courses()->create(['title'=>'HTML','slug'=>'html','sequential_learning'=>true]);
        $course->forceFill(['status'=>'published'])->save();
        $chapter=$course->chapters()->create(['title'=>'Elemen','slug'=>'elemen']);
        $lessons=[];
        foreach(['dasar','dokumen','proyek'] as $position=>$slug){
            $lesson=$chapter->lessons()->create(['title'=>$slug,'slug'=>$slug,'content'=>'Materi','position'=>$position+1]);
            $lesson->forceFill(['status'=>'published'])->save();$lessons[]=$lesson;
        }
        $quiz=$lessons[0]->quizzes()->create(['title'=>'Kuis wajib','pass_percentage'=>75]);
        foreach(range(1,4) as $position){
            $question=$quiz->questions()->create(['prompt'=>'Soal '.$position,'position'=>$position,'explanation'=>'Jawaban benar.']);
            $question->options()->createMany([['text'=>'Benar','is_correct'=>true,'position'=>1],['text'=>'Salah','is_correct'=>false,'position'=>2]]);
        }
        $quiz->forceFill(['status'=>'published'])->save();
        $user=User::factory()->create();Auth::forgetGuards();$headers=['Authorization'=>'Bearer '.$user->createToken('quiz-gate')->plainTextToken];
        $this->putJson('/api/v1/me/enrollments/'.$course->id,[],$headers)->assertCreated();
        return [$course,$lessons,$quiz,$user,$headers];
    }

    private function answer($quiz,array $headers,int $correct=4,?string $submission=null)
    {
        $answers=$quiz->questions()->with('options')->get()->map(fn($q,$i)=>['question_id'=>$q->id,'option_id'=>$q->options->firstWhere('is_correct',$i<$correct)->id])->all();
        return $this->postJson('/api/v1/me/quizzes/'.$quiz->id.'/attempts',['answers'=>$answers,'submission_id'=>$submission],$headers);
    }

    public function test_passing_quiz_completes_lesson_once_and_failed_retake_keeps_best_result(): void
    {
        [$course,$lessons,$quiz,$user,$headers]=$this->fixture();$base='/api/v1/me/enrollments/'.$course->id;
        $this->putJson($base.'/lessons/'.$lessons[0]->id.'/completion',[],$headers)->assertUnprocessable()->assertJsonValidationErrors('quiz_required');
        $this->answer($quiz,$headers,2)->assertCreated()->assertJsonPath('data.percentage',50)->assertJsonPath('data.passed',false);
        $this->getJson($base.'?reader_lesson='.$lessons[0]->id,$headers)->assertOk()->assertJsonPath('data.lesson_requirements.all_quizzes_passed',false)->assertJsonPath('data.lesson_requirements.quizzes.0.best_percentage',50)->assertJsonPath('data.progress.completed_lessons',0);
        $this->getJson('/api/v1/courses/html/chapters/elemen/lessons/dokumen',$headers)->assertUnprocessable();
        $id=(string)\Illuminate\Support\Str::uuid();
        $this->answer($quiz,$headers,3,$id)->assertCreated()->assertJsonPath('data.percentage',75)->assertJsonPath('data.passed',true);
        $this->answer($quiz,$headers,3,$id)->assertOk();
        $this->getJson($base.'?reader_lesson='.$lessons[0]->id,$headers)->assertOk()->assertJsonPath('data.lesson_requirements.all_quizzes_passed',true)->assertJsonPath('data.completed_lesson_ids',[$lessons[0]->id])->assertJsonPath('data.progress.completed_lessons',1);
        $this->getJson('/api/v1/courses/html/chapters/elemen/lessons/dokumen',$headers)->assertOk();
        $this->answer($quiz,$headers,0)->assertCreated()->assertJsonPath('data.passed',false);
        $this->getJson($base.'?reader_lesson='.$lessons[0]->id,$headers)->assertOk()->assertJsonPath('data.lesson_requirements.quizzes.0.best_percentage',75)->assertJsonPath('data.progress.completed_lessons',1);
        $this->assertDatabaseCount('lesson_completions',1);
        $this->assertDatabaseCount('learning_activities',2); // Enrollment + one completion, no duplicate on retry.
    }

    public function test_legacy_completion_cannot_bypass_quiz_or_unlock_already_completed_project(): void
    {
        [$course,$lessons,$quiz,$user,$headers]=$this->fixture();$enrollment=$user->enrollments()->firstOrFail();
        foreach($lessons as $lesson)$enrollment->completions()->create(['lesson_id'=>$lesson->id,'completed_at'=>now()]);
        $base='/api/v1/me/enrollments/'.$course->id;
        $this->getJson($base,$headers)->assertOk()->assertJsonPath('data.progress.completed_lessons',2)->assertJsonPath('data.completed_lesson_ids',[$lessons[1]->id,$lessons[2]->id]);
        $this->getJson('/api/v1/courses/html/chapters/elemen/lessons/proyek',$headers)->assertUnprocessable();
        $this->getJson('/api/v1/me/continue-learning',$headers)->assertOk()->assertJsonPath('data.lesson.id',$lessons[0]->id);
        $other=User::factory()->create();$other->quizAttempts()->create(['quiz_id'=>$quiz->id,'score'=>4,'max_score'=>4,'percentage'=>100,'passed'=>true,'review'=>[]]);
        $this->putJson($base.'/lessons/'.$lessons[0]->id.'/completion',[],$headers)->assertUnprocessable();
        $this->assertDatabaseCount('lesson_completions',3); // Preserve historical records.
        $this->answer($quiz,$headers)->assertCreated();
        $this->getJson('/api/v1/courses/html/chapters/elemen/lessons/proyek',$headers)->assertOk();
    }

    public function test_all_published_quizzes_are_required_and_drafts_do_not_block(): void
    {
        [$course,$lessons,$quiz,$user,$headers]=$this->fixture();
        $second=$lessons[0]->quizzes()->create(['title'=>'Kuis kedua','pass_percentage'=>75,'position'=>2]);
        $question=$second->questions()->create(['prompt'=>'Benar?']);$question->options()->createMany([['text'=>'Ya','is_correct'=>true],['text'=>'Tidak','is_correct'=>false]]);
        $second->forceFill(['status'=>'published'])->save();
        $this->answer($quiz,$headers)->assertCreated();$this->assertDatabaseCount('lesson_completions',0);
        $this->answer($second,$headers,1)->assertCreated();$this->assertDatabaseCount('lesson_completions',1);
        $quiz->update(['pass_percentage'=>100]);
        $this->getJson('/api/v1/me/enrollments/'.$course->id.'?reader_lesson='.$lessons[0]->id,$headers)->assertOk()->assertJsonPath('data.lesson_requirements.all_quizzes_passed',true);
        $second->forceFill(['status'=>'draft'])->save();
        $user->quizAttempts()->where('quiz_id',$second->id)->delete();
        $this->getJson('/api/v1/me/enrollments/'.$course->id.'?reader_lesson='.$lessons[0]->id,$headers)->assertOk()->assertJsonCount(1,'data.lesson_requirements.quizzes')->assertJsonPath('data.lesson_requirements.all_quizzes_passed',true);
    }
}
