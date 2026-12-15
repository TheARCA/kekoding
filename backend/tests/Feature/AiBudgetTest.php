<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AiBudgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['gemini.api_keys' => ['fake-budget-key'], 'gemini.model' => 'test-model',
            'gemini.request_cooldown_seconds' => 0, 'gemini.requests_per_user_per_minute' => 100,
            'gemini.requests_per_project_per_minute' => 100, 'gemini.requests_per_user_per_day' => 20,
            'gemini.requests_per_project_per_day' => 100, 'gemini.max_concurrent_requests' => 2]);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(['summary' => 'Contoh kode.', 'steps' => ['Membuat judul.']])]]]]]])]);
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('ai-budget-test')->plainTextToken];
    }

    private function send(User $user): TestResponse
    {
        return $this->postJson('/api/v1/me/ai/explain-code', ['code' => '<h1>Halo</h1>'], $this->headers($user));
    }

    public function test_daily_account_and_application_budgets_stop_provider_calls(): void
    {
        config(['gemini.requests_per_user_per_day' => 2, 'gemini.requests_per_project_per_day' => 3]);
        $one = User::factory()->create();
        $two = User::factory()->create();
        $this->send($one)->assertOk();
        $this->send($one)->assertOk();
        $this->send($one)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->send($two)->assertOk();
        $this->send($two)->assertTooManyRequests();
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => $request['generationConfig']['maxOutputTokens'] === 2048);
    }

    public function test_account_gap_is_shared_by_tasks_and_expires(): void
    {
        config(['gemini.request_cooldown_seconds' => 15]);
        $user = User::factory()->create();
        $this->send($user)->assertOk()->assertHeader('X-AI-Cooldown', '15');
        $this->postJson('/api/v1/me/ai/code-review', ['code' => '<h1>Halo</h1>'], $this->headers($user))->assertTooManyRequests()->assertHeader('Retry-After', '15');
        Http::assertSentCount(1);
        $this->travel(16)->seconds();
        $this->send($user)->assertOk();
        Http::assertSentCount(2);
    }

    public function test_invalid_input_does_not_consume_the_daily_provider_budget(): void
    {
        config(['gemini.requests_per_project_per_day' => 1]);
        $user = User::factory()->create();
        $this->postJson('/api/v1/me/ai/explain-code', ['code' => ''], $this->headers($user))->assertUnprocessable();
        $this->send($user)->assertOk();
        $this->send($user)->assertTooManyRequests();
        Http::assertSentCount(1);
    }

    public function test_student_and_studio_generation_share_the_same_daily_application_cap(): void
    {
        config(['gemini.requests_per_project_per_day' => 1]);
        $category = Category::create(['name' => 'Web', 'slug' => 'web']);
        $course = Course::create(['title' => 'HTML', 'slug' => 'html', 'category_id' => $category->id, 'difficulty' => 'beginner']);
        $this->send(User::factory()->create())->assertOk();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->postJson('/api/v1/admin/ai/drafts/seo', ['target_type' => 'course', 'target_id' => $course->id], $this->headers($admin))->assertTooManyRequests();
        Http::assertSentCount(1);
    }

    public function test_per_account_and_shared_concurrency_locks_block_without_provider_work(): void
    {
        $user = User::factory()->create();
        $lock = Cache::lock('ai:working:user:'.$user->id, 45);
        $lock->get();
        $this->send($user)->assertTooManyRequests();
        $lock->release();
        $one = Cache::lock('ai:working:slot:0', 45);
        $two = Cache::lock('ai:working:slot:1', 45);
        $one->get();
        $two->get();
        $this->send($user)->assertTooManyRequests();
        Http::assertNothingSent();
        $one->release();
        $two->release();
        $this->send($user)->assertOk();
        Http::assertSentCount(1);
    }

    public function test_failure_releases_slots_and_limit_metadata_contains_no_keys(): void
    {
        $user = User::factory()->create();
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fakeSequence()->push([], 500)->push(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode(['summary' => 'Kode.', 'steps' => ['Judul.']])]]]]]]);
        $this->send($user)->assertStatus(503);
        $this->send($user)->assertOk();
        $response = $this->getJson('/api/v1/me/ai-limits', $this->headers($user))->assertOk()->assertJsonPath('data.per_day', 20);
        $this->assertStringNotContainsString('fake-budget-key', $response->getContent());
        Auth::forgetGuards();
        $this->getJson('/api/v1/me/ai-limits')->assertUnauthorized();
    }
}
