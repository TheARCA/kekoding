<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\HtmlChapterQuizSeeder;
use Database\Seeders\HtmlFoundationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LessonMentorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['gemini.api_keys' => ['mentor-test-key'], 'gemini.model' => 'test-model',
            'gemini.requests_per_user_per_minute' => 30, 'gemini.requests_per_project_per_minute' => 100]);
        Http::preventStrayRequests();
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('mentor-test')->plainTextToken];
    }

    private function lesson(): \App\Models\Lesson
    {
        $this->seed([HtmlFoundationsSeeder::class, HtmlChapterQuizSeeder::class]);

        return Course::where('slug', 'belajar-html-dari-nol')->firstOrFail()->lessons()->where('lessons.slug', 'struktur-dokumen')->firstOrFail();
    }

    private function body(array $value): array
    {
        return ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($value)]]]]]];
    }

    public function test_lesson_questions_and_hints_use_server_context_without_quiz_answer_keys(): void
    {
        $lesson = $this->lesson();
        $lesson->quizzes->first()->questions->first()->update(['explanation' => 'SECRET_QUIZ_MARKER']);
        Http::fakeSequence()->push($this->body(['explanation' => 'Head memuat metadata.', 'steps' => ['Temukan elemen head.'], 'check_question' => 'Di mana paragraf berada?']))
            ->push($this->body(['hint' => 'Periksa pasangan tag.', 'next_step' => 'Baca tag dari dalam ke luar.']));
        $headers = $this->headers(User::factory()->create());
        $this->postJson('/api/v1/me/ai/lesson-question', ['lesson_id' => $lesson->id, 'question' => 'Apa beda head dan body?', 'content' => 'FAKE_CONTEXT'], $headers)
            ->assertOk()->assertJsonPath('data.explanation', 'Head memuat metadata.');
        $attempt = "\n  <p><strong>Belajar</p></strong>\n";
        $this->postJson('/api/v1/me/ai/lesson-hint', ['lesson_id' => $lesson->id, 'difficulty' => 'Tag saya tertukar.', 'attempt' => $attempt, 'language' => 'HTML'], $headers)
            ->assertOk()->assertJsonPath('data.hint', 'Periksa pasangan tag.');
        Http::assertSent(fn ($request) => ($request['contents'][0]['parts'][0]['text'] ?? null) && (json_decode($request['contents'][0]['parts'][0]['text'], true)['attempt'] ?? null) === $attempt);
        Http::assertSent(fn ($request) => str_contains($request->body(), 'Struktur dokumen dan Hello World!') && str_contains($request->body(), 'Apa beda head dan body?'));
        Http::assertNotSent(fn ($request) => str_contains($request->body(), 'SECRET_QUIZ_MARKER') || str_contains($request->body(), 'FAKE_CONTEXT'));
        $this->assertDatabaseHas('ai_usage_logs', ['task' => 'lesson-question', 'outcome' => 'success']);
        $this->assertDatabaseHas('ai_usage_logs', ['task' => 'lesson-hint', 'outcome' => 'success']);
        $this->assertDatabaseCount('ai_drafts', 0);
    }

    public function test_mentor_validates_length_visibility_authentication_and_lesson_scoped_code(): void
    {
        $lesson = $this->lesson();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->body(['summary' => 'Judul halaman.', 'steps' => ['Baca h1.']]))]);
        $path = '/api/v1/me/ai/lesson-question';
        $this->postJson($path, ['lesson_id' => $lesson->id, 'question' => 'Halo'])->assertUnauthorized();
        $student = User::factory()->create();
        $headers = $this->headers($student);
        $this->postJson($path, ['lesson_id' => $lesson->id, 'question' => str_repeat('a', 1501)], $headers)->assertUnprocessable()->assertJsonValidationErrors('question');
        $this->postJson('/api/v1/me/ai/lesson-hint', ['lesson_id' => $lesson->id, 'difficulty' => 'Bingung', 'attempt' => str_repeat('a', 12001)], $headers)->assertUnprocessable()->assertJsonValidationErrors('attempt');
        $lesson->forceFill(['status' => 'draft'])->save();
        $this->postJson($path, ['lesson_id' => $lesson->id, 'question' => 'Halo'], $headers)->assertNotFound();
        $this->postJson('/api/v1/me/ai/explain-code', ['lesson_id' => $lesson->id, 'code' => '<h1>Halo</h1>'], $headers)->assertNotFound();
        Http::assertNothingSent();
        $lesson->forceFill(['status' => 'published'])->save();
        $this->postJson('/api/v1/me/ai/explain-code', ['lesson_id' => $lesson->id, 'code' => '<h1>Halo</h1>', 'language' => 'HTML', 'question' => 'Apa fungsi h1?'], $headers)->assertOk();
        Http::assertSent(fn ($request) => str_contains($request->body(), 'Apa fungsi h1?') && str_contains($request->body(), 'Struktur dokumen dan Hello World!'));
        $this->postJson($path, ['lesson_id' => $lesson->id, 'question' => 'Halo'], $this->headers(User::factory()->unverified()->create()))->assertForbidden();
    }

    public function test_new_mentor_tasks_share_rate_limits_and_reject_invalid_provider_output(): void
    {
        $lesson = $this->lesson();
        config(['gemini.requests_per_user_per_minute' => 2]);
        Http::fakeSequence()->push($this->body(['unexpected' => 'not a mentor response']))->push([], 429, ['Retry-After' => '70']);
        $headers = $this->headers(User::factory()->create());
        $body = ['lesson_id' => $lesson->id, 'question' => 'Apa fungsi head?'];
        $this->postJson('/api/v1/me/ai/lesson-question', $body, $headers)->assertStatus(502);
        $this->postJson('/api/v1/me/ai/lesson-hint', ['lesson_id' => $lesson->id, 'difficulty' => 'Bingung'], $headers)->assertTooManyRequests()->assertHeader('Retry-After', '70');
        $this->postJson('/api/v1/me/ai/lesson-question', $body, $headers)->assertTooManyRequests()->assertHeader('Retry-After');
        Http::assertSentCount(2);
        $this->assertDatabaseHas('ai_usage_logs', ['task' => 'lesson-question', 'outcome' => 'invalid_response']);
    }
}
