<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CodingChallenge;
use App\Models\User;
use App\Services\ChallengeRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class InteractiveLearningTest extends TestCase
{
    use RefreshDatabase;

    public function test_quiz_authoring_and_weighted_scoring_keep_attempt_history_private(): void
    {
        $category = Category::create(['name' => 'Web', 'slug' => 'web']);
        $course = $category->courses()->create(['title' => 'Web', 'slug' => 'web']);
        $course->forceFill(['status' => 'published'])->save();
        $chapter = $course->chapters()->create(['title' => 'Awal', 'slug' => 'awal']);
        $lesson = $chapter->lessons()->create(['title' => 'Materi', 'slug' => 'materi', 'content' => 'Isi']);
        $lesson->forceFill(['status' => 'published'])->save();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $quizId = $this->postJson("/api/v1/admin/lessons/{$lesson->id}/quizzes", ['title' => 'Kuis', 'pass_percentage' => 60],
            $this->headers($admin))->assertCreated()->json('data.id');
        $base = "/api/v1/admin/quizzes/{$quizId}";
        $this->postJson("{$base}/publish", [], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors('questions');
        $this->postJson("{$base}/questions", ['prompt' => 'Salah', 'options' => [
            ['text' => 'A', 'is_correct' => true], ['text' => 'B', 'is_correct' => true],
        ]], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors('options');

        $question = ['prompt' => 'Soal 1', 'points' => 2, 'explanation' => 'Alasan A', 'options' => [
            ['text' => 'A', 'is_correct' => true], ['text' => 'B', 'is_correct' => false],
        ]];
        $first = $this->postJson("{$base}/questions", $question, $this->headers($admin))->assertCreated()->json('data');
        $second = $this->postJson("{$base}/questions", array_replace($question, ['prompt' => 'Soal 2', 'points' => 1]),
            $this->headers($admin))->assertCreated()->json('data');
        $this->postJson("{$base}/publish", [], $this->headers($admin))->assertOk();
        $this->patchJson("/api/v1/admin/quiz-questions/{$first['id']}", ['prompt' => 'Terkunci'], $this->headers($admin))->assertConflict();
        $this->getJson("/api/v1/me/quizzes/{$quizId}", $this->headers($student))->assertNotFound();
        $this->putJson("/api/v1/me/enrollments/{$course->id}", [], $this->headers($student))->assertCreated();
        $this->getJson("/api/v1/me/quizzes/{$quizId}", $this->headers($student))->assertOk()
            ->assertJsonMissingPath('data.questions.0.options.0.is_correct')->assertJsonMissingPath('data.questions.0.explanation');
        $this->getJson('/api/v1/courses/web/chapters/awal/lessons/materi')->assertOk()->assertJsonPath('data.quizzes.0.id', $quizId)
            ->assertJsonMissingPath('data.quizzes.0.questions');
        $attemptPath = "/api/v1/me/quizzes/{$quizId}/attempts";
        $this->postJson($attemptPath, ['answers' => [['question_id' => $first['id'], 'option_id' => $second['options'][0]['id']]]],
            $this->headers($student))->assertUnprocessable()->assertJsonValidationErrors('answers');
        $attempt = $this->postJson($attemptPath, ['answers' => [
            ['question_id' => $first['id'], 'option_id' => $first['options'][0]['id']],
            ['question_id' => $second['id'], 'option_id' => $second['options'][1]['id']],
        ]], $this->headers($student))->assertCreated()->assertJsonPath('data.score', 2)->assertJsonPath('data.max_score', 3)
            ->assertJsonPath('data.percentage', 66)->assertJsonPath('data.passed', true)->json('data.id');

        $this->postJson("{$base}/unpublish", [], $this->headers($admin))->assertOk();
        $this->deleteJson("/api/v1/admin/quiz-questions/{$first['id']}", [], $this->headers($admin))->assertNoContent();
        $this->getJson("/api/v1/me/quiz-attempts?quiz_id={$quizId}", $this->headers($student))->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/me/quiz-attempts/{$attempt}", $this->headers($student))->assertOk()
            ->assertJsonPath('data.review.0.explanation', 'Alasan A')->assertJsonPath('data.review.0.correct_option', 'A');
        $this->getJson('/api/v1/me/dashboard', $this->headers($student))->assertOk()
            ->assertJsonPath('data.recent_quiz_attempts.0.id', $attempt)->assertJsonMissingPath('data.recent_quiz_attempts.0.review');
        $this->getJson("/api/v1/me/quiz-attempts/{$attempt}", $this->headers(User::factory()->create()))->assertNotFound();
    }

    public function test_challenge_admin_publishes_test_cases_and_catalog_hides_private_cases(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Web', 'slug' => 'web']);
        $challenge = $this->postJson('/api/v1/admin/challenges', [
            'category_id' => $category->id, 'title' => 'Objek Dasar', 'description' => 'Kembalikan nilai yang sama.',
        ], $this->headers($admin))->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
        $path = "/api/v1/admin/challenges/{$challenge}";
        $this->getJson('/api/v1/challenges/objek-dasar')->assertNotFound();
        $this->postJson("{$path}/publish", [], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors('test_cases');
        $starter = "  function solve(value) {\n    return value;\n}\n";
        $this->patchJson($path, ['starter_code' => $starter], $this->headers($admin))->assertOk()->assertJsonPath('data.starter_code', $starter);
        $case = $this->postJson("{$path}/test-cases", ['label' => 'Contoh', 'arguments' => [(object) []], 'expected' => (object) [], 'is_public' => true],
            $this->headers($admin))->assertCreated()->json('data.id');
        $this->postJson("{$path}/test-cases", ['label' => 'Privat', 'arguments' => [null], 'expected' => null],
            $this->headers($admin))->assertCreated();
        $this->postJson("{$path}/publish", [], $this->headers($admin))->assertOk()->assertJsonCount(2, 'data.test_cases');
        $this->patchJson("/api/v1/admin/challenge-test-cases/{$case}", ['label' => 'Terkunci'], $this->headers($admin))->assertConflict();
        $this->getJson('/api/v1/challenges?q=objek&category=web')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/challenges/objek-dasar')->assertOk()->assertJsonCount(1, 'data.test_cases')->assertJsonPath('data.test_cases.0.label', 'Contoh');
        $this->postJson("{$path}/unpublish", [], $this->headers($admin))->assertOk();
        $this->deleteJson("/api/v1/admin/challenge-test-cases/{$case}", [], $this->headers($admin))->assertNoContent();
    }

    public function test_real_challenge_runner_grades_submissions_and_keeps_the_private_case_hidden(): void
    {
        $category = Category::create(['name' => 'Web', 'slug' => 'web']);
        $challenge = CodingChallenge::create(['category_id' => $category->id, 'title' => 'Ganda', 'slug' => 'ganda',
            'description' => 'Gandakan bilangan.', 'starter_code' => 'function solve(n) {}']);
        $challenge->testCases()->create(['label' => 'Contoh', 'arguments' => [2], 'expected' => 4, 'is_public' => true]);
        $challenge->testCases()->create(['label' => 'Privat', 'arguments' => [-5], 'expected' => -10]);
        $challenge->forceFill(['status' => 'published'])->save();
        $student = User::factory()->create();
        $path = "/api/v1/me/challenges/{$challenge->id}/submissions";
        $this->postJson($path, ['code' => 'function solve(n) { return 4; }'], $this->headers($student))->assertCreated()
            ->assertJsonPath('data.result', 'failed')->assertJsonPath('data.passed_cases', 1);
        $submission = $this->postJson($path, ['code' => 'function solve(n) { return n * 2; }'], $this->headers($student))
            ->assertCreated()->assertJsonPath('data.result', 'passed')->assertJsonPath('data.passed_cases', 2)
            ->assertJsonCount(1, 'data.public_results')->assertJsonPath('data.public_results.0.label', 'Contoh')->json('data.id');
        $this->getJson('/api/v1/me/coding-submissions', $this->headers($student))->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/me/dashboard', $this->headers($student))->assertOk()
            ->assertJsonPath('data.recent_coding_submissions.0.id', $submission)->assertJsonMissingPath('data.recent_coding_submissions.0.code');
        $this->getJson("/api/v1/me/coding-submissions/{$submission}", $this->headers(User::factory()->create()))->assertNotFound();
    }

    public function test_runner_has_fresh_contexts_and_enforces_host_access_and_time_limits(): void
    {
        $runner = app(ChallengeRunner::class);
        $this->assertSame(['passed', 'passed'], $runner->grade('let n = 0; function solve() { return ++n; }', [
            ['arguments' => [], 'expected' => 1], ['arguments' => [], 'expected' => 1],
        ]));
        $this->assertSame(['passed'], $runner->grade('function solve() { return [typeof process, typeof require, typeof fetch, typeof std]; }', [
            ['arguments' => [], 'expected' => ['undefined', 'undefined', 'undefined', 'undefined']],
        ]));
        $this->assertSame(['time_limit'], $runner->grade('function solve() { while (true) {} }', [
            ['arguments' => [], 'expected' => null],
        ]));
        $this->assertSame(['runtime_error'], $runner->grade('function solve() { throw new Error("demo"); }', [
            ['arguments' => [], 'expected' => null],
        ]));
        $this->assertSame(['runtime_error', 'runtime_error'], $runner->grade('function solve(size) { return size > 5000 ? new ArrayBuffer(size) : "x".repeat(size); }', [
            ['arguments' => [32 * 1024 * 1024], 'expected' => null], ['arguments' => [4097], 'expected' => null],
        ]));
    }

    public function test_playground_preserves_source_and_allows_only_its_owner_to_manage_it(): void
    {
        $student = User::factory()->create();
        $outsider = User::factory()->create();
        $source = "  <p>Belajar</p>\n";
        $id = $this->postJson('/api/v1/me/playgrounds', ['title' => 'Dasar HTML', 'html' => $source], $this->headers($student))
            ->assertCreated()->assertJsonPath('data.html', $source)->json('data.id');
        $path = "/api/v1/me/playgrounds/{$id}";
        $this->getJson($path, $this->headers($outsider))->assertNotFound();
        $this->patchJson($path, ['css' => 'p {}'], $this->headers($outsider))->assertNotFound();
        $this->deleteJson($path, [], $this->headers($outsider))->assertNotFound();
        $this->patchJson($path, ['javascript' => "\nlet x = 1;\n"], $this->headers($student))->assertOk()->assertJsonPath('data.html', $source);
        $this->getJson('/api/v1/me/playgrounds', $this->headers($student))->assertOk()->assertJsonMissingPath('data.0.html');
        $this->getJson($path, $this->headers($student))->assertOk()->assertJsonPath('data.javascript', "\nlet x = 1;\n");
        $this->deleteJson($path, [], $this->headers($student))->assertNoContent();
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('interactive-test')->plainTextToken];
    }
}
