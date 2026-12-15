<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\HtmlChapterQuizSeeder;
use Database\Seeders\HtmlFoundationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChapterQuizTest extends TestCase
{
    use RefreshDatabase;

    private function course(): Course
    {
        $this->seed([HtmlFoundationsSeeder::class, HtmlChapterQuizSeeder::class]);

        return Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('chapter-quiz-test')->plainTextToken];
    }

    public function test_four_chapter_evaluations_have_five_valid_questions_and_preserve_editor_changes(): void
    {
        $course = $this->course();
        $this->assertSame(4, Quiz::count());
        foreach ($course->chapters as $chapter) {
            $quiz = $chapter->quizzes()->firstOrFail();
            $this->assertSame($chapter->lessons->last()->id, $quiz->lesson_id);
            $this->assertSame(80, $quiz->pass_percentage);
            $this->assertSame('published', $quiz->status);
            $this->assertCount(5, $quiz->questions);
            foreach ($quiz->questions as $question) {
                $this->assertCount(4, $question->options);
                $this->assertSame(1, $question->options->where('is_correct', true)->count());
                $this->assertNotEmpty($question->explanation);
            }
        }
        $quiz = Quiz::firstOrFail();
        $quiz->update(['title' => 'Judul editor']);
        $quiz->forceFill(['status' => 'draft'])->save();
        $quiz->questions->first()->update(['prompt' => 'Pertanyaan editor']);
        $this->seed(HtmlChapterQuizSeeder::class);
        $this->assertSame(4, Quiz::count());
        $this->assertSame('Judul editor', $quiz->fresh()->title);
        $this->assertSame('draft', $quiz->fresh()->status);
        $this->assertSame('Pertanyaan editor', $quiz->fresh()->questions->first()->prompt);
    }

    public function test_public_curriculum_lists_only_published_quiz_summaries_without_answers(): void
    {
        $course = $this->course();
        $path = '/api/v1/courses/'.$course->slug;
        $this->getJson($path)->assertOk()->assertJsonCount(1, 'data.chapters.0.quizzes')
            ->assertJsonPath('data.chapters.0.quizzes.0.questions_count', 5)
            ->assertJsonMissingPath('data.chapters.0.quizzes.0.questions');
        $chapter = $course->chapters->first();
        $quiz = $chapter->quizzes->first();
        $lessonPath = $path.'/chapters/'.$chapter->slug.'/lessons/'.$quiz->lesson->slug;
        $this->getJson($lessonPath)->assertUnauthorized();
        $this->getJson($lessonPath, $this->headers(User::factory()->create()))->assertOk()
            ->assertJsonPath('data.quizzes.0.questions_count', 5)->assertJsonMissingPath('data.quizzes.0.questions');
        $quiz->forceFill(['status' => 'draft'])->save();
        Auth::forgetGuards();
        $this->getJson($path)->assertOk()->assertJsonCount(0, 'data.chapters.0.quizzes');
        $quiz->forceFill(['status' => 'published'])->save();
        $quiz->lesson->forceFill(['status' => 'draft'])->save();
        $this->getJson($path)->assertOk()->assertJsonCount(0, 'data.chapters.0.quizzes');
    }

    public function test_server_grades_eighty_percent_and_retry_identity_deduplicates_only_the_same_students_attempt(): void
    {
        $course = $this->course();
        $quiz = $course->chapters->first()->quizzes->first()->load('questions.options');
        $student = User::factory()->create();
        $other = User::factory()->create();
        $path = '/api/v1/me/quizzes/'.$quiz->id;
        $this->getJson($path, $this->headers($student))->assertNotFound();
        $this->postJson($path.'/attempts', ['answers' => []], $this->headers($student))->assertNotFound();
        $this->putJson('/api/v1/me/enrollments/'.$course->id, [], $this->headers($student))->assertCreated();
        $this->getJson($path, $this->headers($student))->assertOk()->assertJsonCount(5, 'data.questions')
            ->assertJsonMissingPath('data.questions.0.explanation')->assertJsonMissingPath('data.questions.0.options.0.is_correct');
        $answers = $quiz->questions->map(fn ($q, $i) => ['question_id' => $q->id, 'option_id' => $q->options->firstWhere('is_correct', $i !== 4)->id])->all();
        $uuid = (string) Str::uuid();
        $body = ['submission_id' => $uuid, 'answers' => $answers];
        $first = $this->postJson($path.'/attempts', $body, $this->headers($student))->assertCreated()
            ->assertJsonPath('data.percentage', 80)->assertJsonPath('data.passed', true)->assertJsonCount(5, 'data.review')->json('data');
        // A client that lost the first response can retrieve the original result safely.
        $this->postJson($path.'/attempts', $body, $this->headers($student))->assertOk()->assertJsonPath('data.id', $first['id']);
        $body['submission_id'] = (string) Str::uuid();
        $body['answers'] = $quiz->questions->map(fn ($q) => ['question_id' => $q->id, 'option_id' => $q->options->firstWhere('is_correct', false)->id])->all();
        $this->postJson($path.'/attempts', $body, $this->headers($student))->assertCreated()->assertJsonPath('data.percentage', 0)->assertJsonPath('data.passed', false);
        $this->getJson('/api/v1/me/quiz-attempts?quiz_id='.$quiz->id, $this->headers($student))->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonMissingPath('data.0.review');
        $this->getJson('/api/v1/me/enrollments/'.$course->id, $this->headers($student))->assertOk()->assertJsonPath('data.progress.completed_lessons', 1);
        $this->getJson('/api/v1/me/quiz-attempts/'.$first['id'], $this->headers($other))->assertNotFound();
        $this->putJson('/api/v1/me/enrollments/'.$course->id, [], $this->headers($other))->assertCreated();
        $otherAttempt = $this->postJson($path.'/attempts', ['submission_id' => $uuid, 'answers' => $answers], $this->headers($other))->assertCreated()->json('data.id');
        $this->assertNotSame($first['id'], $otherAttempt);
        $this->postJson($path.'/attempts', ['submission_id' => 'invalid', 'answers' => $answers], $this->headers($student))->assertUnprocessable()->assertJsonValidationErrors('submission_id');
        $this->postJson($path.'/attempts', ['answers' => $answers], $this->headers($student))->assertCreated();
        $this->postJson($path.'/attempts', ['answers' => $answers], $this->headers($student))->assertCreated();
        $quiz->forceFill(['status' => 'draft'])->save();
        $quiz->questions->first()->update(['explanation' => 'Penjelasan baru']);
        $this->getJson('/api/v1/me/quiz-attempts/'.$first['id'], $this->headers($student))->assertOk()
            ->assertJsonPath('data.review.0.explanation', $first['review'][0]['explanation']);
    }
}
