<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CodingChallenge;
use App\Models\Course;
use App\Models\ProgrammingLanguage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class LearningAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['gemini.api_keys' => ['fake-primary', 'fake-secondary'], 'gemini.model' => 'fake-model',
            'gemini.requests_per_user_per_minute' => 30, 'gemini.requests_per_project_per_minute' => 100]);
        Http::preventStrayRequests();
        Sleep::fake();
    }

    protected function tearDown(): void
    {
        Sleep::fake(false);
        parent::tearDown();
    }

    public function test_admin_can_edit_and_approve_a_valid_draft_without_publishing_it(): void
    {
        $content = ['title' => 'HTML pertama', 'summary' => 'Dasar HTML', 'content' => '# Belajar HTML'];
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiResponse($content)]);
        [$chapter] = $this->content();
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = $this->headers($admin);
        $id = $this->postJson("/api/v1/admin/chapters/{$chapter->id}/ai/lesson-drafts", ['topic' => 'HTML'], $creator)
            ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.content.title', 'HTML pertama')
            ->assertJsonPath('data.target_id', $chapter->id)->json('data.id');
        $path = "/api/v1/admin/ai/drafts/{$id}";
        $this->getJson('/api/v1/admin/ai/drafts?status=pending', $creator)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonMissingPath('data.0.content');
        $this->getJson($path, $this->headers(User::factory()->create()))->assertForbidden();
        Auth::forgetGuards();
        $this->patchJson($path, ['content' => ['title' => 'Tidak lengkap']], $creator)->assertUnprocessable();
        $content['title'] = 'HTML yang sudah ditinjau';
        $this->patchJson($path, ['content' => $content], $creator)->assertOk()->assertJsonPath('data.content.title', $content['title']);
        $reviewer = User::factory()->create(['role' => 'admin']);
        $this->postJson($path.'/review', ['status' => 'approved'], $this->headers($reviewer))->assertOk()
            ->assertJsonPath('data.reviewed_by', $reviewer->id)->assertJsonPath('data.status', 'approved');
        Auth::forgetGuards();
        $this->postJson($path.'/review', ['status' => 'rejected', 'note' => 'Tidak sesuai'], $creator)->assertConflict();
        $this->patchJson($path, ['content' => $content], $creator)->assertConflict();
        $this->assertDatabaseCount('lessons', 1);
        $this->assertDatabaseHas('ai_usage_logs', ['task' => 'lesson', 'outcome' => 'success', 'provider_status' => 200,
            'input_tokens' => 21, 'output_tokens' => 10, 'user_id' => $admin->id]);
        Http::assertSent(fn (Request $request) => $request->hasHeader('x-goog-api-key', 'fake-primary')
            && $request['generationConfig']['responseMimeType'] === 'application/json'
            && isset($request['generationConfig']['responseJsonSchema']['properties']['summary']));
    }

    public function test_each_admin_generation_task_saves_validated_content_and_target(): void
    {
        [, $lesson, $category] = $this->content();
        $language = ProgrammingLanguage::create(['name' => 'JavaScript', 'slug' => 'javascript']);
        $cases = [
            'code-example' => [['lesson_id' => $lesson->id, 'language_id' => $language->id],
                ['title' => 'Contoh', 'description' => 'Penjumlahan', 'code' => '1 + 1'], 'lesson', $lesson->id],
            'quiz' => [['lesson_id' => $lesson->id], ['title' => 'Kuis', 'description' => 'Belajar', 'pass_percentage' => 70,
                'questions' => [['prompt' => 'Hasil 1 + 1?', 'points' => 1, 'explanation' => 'Jumlah dua bilangan',
                    'options' => [['text' => '2', 'is_correct' => true], ['text' => '3', 'is_correct' => false]]]]], 'lesson', $lesson->id],
            'challenge' => [['category_id' => $category->id, 'topic' => 'Penjumlahan'], ['title' => 'Tambah', 'description' => 'Jumlah a dan b',
                'difficulty' => 'beginner', 'starter_code' => 'function solve(a, b) {}', 'test_cases' => [
                    ['label' => 'Contoh', 'arguments_json' => '[2,3]', 'expected_json' => '5', 'is_public' => true],
                    ['label' => 'Privat', 'arguments_json' => '[4,6]', 'expected_json' => '10', 'is_public' => false],
                ]], 'category', $category->id],
            'lesson-summary' => [['lesson_id' => $lesson->id], ['summary' => 'Ringkasan', 'key_points' => ['Poin']], 'lesson', $lesson->id],
            'seo' => [['target_type' => 'course', 'target_id' => $lesson->chapter->course_id],
                ['seo_title' => 'Belajar HTML', 'seo_description' => 'Materi dasar HTML'], 'course', $lesson->chapter->course_id],
        ];
        $sequence = Http::fakeSequence();
        foreach ($cases as [, $output]) {
            $sequence->push($this->geminiBody($output));
        }
        $admin = $this->headers(User::factory()->create(['role' => 'admin']));
        foreach ($cases as $task => [$input, , $type, $target]) {
            $this->postJson('/api/v1/admin/ai/drafts/'.$task, $input, $admin)->assertCreated()
                ->assertJsonPath('data.target_type', $type)->assertJsonPath('data.target_id', $target);
        }
        $this->assertDatabaseCount('ai_drafts', 5);
        $this->assertDatabaseHas('ai_drafts', ['task' => 'code-example', 'language_id' => $language->id]);
    }

    public function test_student_ai_uses_only_published_context_and_omits_private_test_cases(): void
    {
        [, $lesson, $category] = $this->content();
        $student = $this->headers(User::factory()->create());
        $challenge = CodingChallenge::create(['category_id' => $category->id, 'title' => 'Tambah', 'slug' => 'tambah',
            'description' => 'Jumlahkan dua bilangan.', 'starter_code' => 'function solve(a,b){}']);
        $challenge->testCases()->create(['label' => 'secret_marker', 'arguments' => [12, 20], 'expected' => 32]);
        $this->postJson('/api/v1/me/ai/lesson-summary', ['lesson_id' => $lesson->id], $student)->assertNotFound();
        $this->postJson('/api/v1/me/ai/challenge-hint', ['challenge_id' => $challenge->id], $student)->assertNotFound();
        Http::assertNothingSent();
        Course::findOrFail($lesson->chapter->course_id)->forceFill(['status' => 'published'])->save();
        $lesson->forceFill(['status' => 'published'])->save();
        $challenge->forceFill(['status' => 'published'])->save();

        Http::fakeSequence()->push($this->geminiBody(['summary' => 'Ringkasan', 'key_points' => ['Pokok']]))
            ->push($this->geminiBody(['hint' => 'Ingat operasi penjumlahan', 'next_step' => 'Periksa tipe nilai']))
            ->push($this->geminiBody(['summary' => 'Kode menghitung jumlah', 'steps' => ['Ambil dua bilangan']]))
            ->push($this->geminiBody(['explanation' => 'Nama tidak ada', 'possible_causes' => ['Typo'], 'next_steps' => ['Periksa nama']]))
            ->push($this->geminiBody(['summary' => 'Kode sederhana', 'findings' => [['issue' => 'Nama singkat', 'suggestion' => 'Gunakan nama deskriptif']]]));
        $this->postJson('/api/v1/me/ai/lesson-summary', ['lesson_id' => $lesson->id], $student)->assertOk();
        $this->postJson('/api/v1/me/ai/challenge-hint', ['challenge_id' => $challenge->id], $student)
            ->assertOk()->assertJsonPath('data.hint', 'Ingat operasi penjumlahan');
        $this->postJson('/api/v1/me/ai/explain-code', ['code' => '1 + 1'], $student)->assertOk();
        $this->postJson('/api/v1/me/ai/explain-error', ['error' => 'ReferenceError: x'], $student)->assertOk();
        $this->postJson('/api/v1/me/ai/code-review', ['code' => 'let n = 1;'], $student)->assertOk();
        $this->postJson('/api/v1/me/ai/quiz', [], $student)->assertNotFound();
        Http::assertNotSent(fn (Request $request) => str_contains($request->body(), 'secret_marker'));
        $this->assertDatabaseCount('ai_drafts', 0);
    }

    public function test_invalid_output_and_provider_quota_are_logged_without_retrying_other_keys(): void
    {
        Http::fakeSequence()->push($this->geminiBody(['summary' => 'Tampak valid', 'unexpected' => 'extra']))
            ->push([], 429, ['Retry-After' => '120']);
        $student = $this->headers(User::factory()->create());
        $path = '/api/v1/me/ai/explain-code';
        $this->postJson($path, ['code' => '1 + 1'], $student)->assertStatus(502);
        $this->postJson($path, ['code' => '1 + 1'], $student)->assertTooManyRequests()->assertHeader('Retry-After', '120');
        $this->postJson($path, ['code' => '1 + 1'], $student)->assertTooManyRequests();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('ai_usage_logs', ['outcome' => 'invalid_response', 'provider_status' => 200]);
        $this->assertDatabaseHas('ai_usage_logs', ['outcome' => 'provider_rate_limited', 'provider_status' => 429]);
    }

    public function test_explain_code_recovers_from_temporary_unavailability_with_the_same_key(): void
    {
        Http::fakeSequence()->push([], 503)->push([], 503)
            ->push($this->geminiBody(['summary' => 'Judul halaman.', 'steps' => ['h1 menampilkan judul.']]));
        $student = $this->headers(User::factory()->create());
        $this->postJson('/api/v1/me/ai/explain-code', ['code' => '<h1>Hello World!</h1>'], $student)
            ->assertOk()->assertJsonPath('data.summary', 'Judul halaman.');
        Http::assertSentCount(3);
        Http::assertNotSent(fn (Request $request) => !$request->hasHeader('x-goog-api-key', 'fake-primary'));
        Sleep::assertSleptTimes(2);
        $this->assertDatabaseCount('ai_usage_logs', 1);
        $this->assertDatabaseHas('ai_usage_logs', ['task' => 'explain-code', 'outcome' => 'success', 'provider_status' => 200]);
    }

    public function test_persistent_unavailability_stops_after_three_attempts_and_logs_failure(): void
    {
        Http::fakeSequence()->push([], 503)->push([], 503)->push([], 503);
        $student = $this->headers(User::factory()->create());
        $this->postJson('/api/v1/me/ai/explain-code', ['code' => '1 + 1'], $student)->assertStatus(503);
        Http::assertSentCount(3);
        Sleep::assertSleptTimes(2);
        $this->assertDatabaseCount('ai_usage_logs', 1);
        $this->assertDatabaseHas('ai_usage_logs', ['outcome' => 'provider_error', 'provider_status' => 503]);
    }

    public function test_provider_client_errors_are_not_retried(): void
    {
        Http::fakeSequence()->push([], 400)->push([], 403)->push([], 404);
        $student = $this->headers(User::factory()->create());
        foreach ([400, 403, 404] as $status) {
            $this->postJson('/api/v1/me/ai/explain-code', ['code' => '1 + 1'], $student)->assertStatus(503);
            $this->assertDatabaseHas('ai_usage_logs', ['outcome' => 'provider_error', 'provider_status' => $status]);
        }
        Http::assertSentCount(3);
        Sleep::assertNeverSlept();
    }

    public function test_retry_after_longer_than_request_budget_does_not_trigger_an_early_retry(): void
    {
        Http::fakeSequence()->push([], 503, ['Retry-After' => '120']);
        $student = $this->headers(User::factory()->create());
        $this->postJson('/api/v1/me/ai/explain-code', ['code' => '1 + 1'], $student)->assertStatus(503);
        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
        $this->assertDatabaseHas('ai_usage_logs', ['outcome' => 'provider_error', 'provider_status' => 503]);
    }

    public function test_authorization_does_not_consume_the_shared_ai_limit(): void
    {
        config(['gemini.requests_per_user_per_minute' => 1, 'gemini.requests_per_project_per_minute' => 2]);
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiResponse(['summary' => 'Kode', 'steps' => ['Poin']])]);
        $student = $this->headers(User::factory()->create());
        $second = $this->headers(User::factory()->create());
        $third = $this->headers(User::factory()->create());
        $this->postJson('/api/v1/admin/ai/drafts/quiz', [], $student)->assertForbidden();
        $this->postJson('/api/v1/admin/ai/drafts/quiz', [], $student)->assertForbidden();
        $path = '/api/v1/me/ai/explain-code';
        $this->postJson($path, ['code' => '1 + 1'], $student)->assertOk();
        $this->postJson($path, ['code' => '1 + 1'], $student)->assertTooManyRequests();
        Auth::forgetGuards();
        $this->postJson($path, ['code' => '1 + 1'], $second)->assertOk();
        Auth::forgetGuards();
        $this->postJson($path, ['code' => '1 + 1'], $third)->assertTooManyRequests();
        Http::assertSentCount(2);
    }

    public function test_review_requires_a_rejection_reason_and_rejects_invalid_quiz_questions(): void
    {
        [, $lesson] = $this->content();
        $question = ['prompt' => 'Berapa hasil 1 + 1?', 'points' => 1, 'explanation' => 'Penjumlahan',
            'options' => [['text' => '2', 'is_correct' => true], ['text' => '3', 'is_correct' => true]]];
        $quiz = ['title' => 'Kuis', 'description' => 'Belajar', 'pass_percentage' => 70, 'questions' => [$question]];
        Http::fakeSequence()->push($this->geminiBody($quiz))
            ->push($this->geminiBody(['summary' => 'Ringkasan', 'key_points' => ['Poin']]));
        $admin = $this->headers(User::factory()->create(['role' => 'admin']));
        $this->postJson('/api/v1/admin/ai/drafts/quiz', ['lesson_id' => $lesson->id], $admin)->assertStatus(502);
        $this->assertDatabaseCount('ai_drafts', 0);
        $id = $this->postJson('/api/v1/admin/ai/drafts/lesson-summary', ['lesson_id' => $lesson->id], $admin)
            ->assertCreated()->json('data.id');
        $review = "/api/v1/admin/ai/drafts/{$id}/review";
        $this->postJson($review, ['status' => 'rejected'], $admin)->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->postJson($review, ['status' => 'rejected', 'note' => 'Ringkasan perlu lebih spesifik.'], $admin)->assertOk()
            ->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.review_note', 'Ringkasan perlu lebih spesifik.');
    }

    private function content(): array
    {
        $category = Category::create(['name' => 'Web', 'slug' => 'web']);
        $course = $category->courses()->create(['title' => 'Web', 'slug' => 'web', 'description' => 'Belajar web']);
        $chapter = $course->chapters()->create(['title' => 'Mulai', 'slug' => 'mulai']);
        $lesson = $chapter->lessons()->create(['title' => 'Dasar HTML', 'slug' => 'dasar-html', 'content' => 'Konten dasar']);

        return [$chapter, $lesson, $category];
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('ai-test')->plainTextToken];
    }

    private function geminiResponse(array $output): mixed
    {
        return Http::response($this->geminiBody($output));
    }

    private function geminiBody(array $output): array
    {
        return ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($output)]]]]],
            'usageMetadata' => ['promptTokenCount' => 21, 'candidatesTokenCount' => 10]];
    }
}
