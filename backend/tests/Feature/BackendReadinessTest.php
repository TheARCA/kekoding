<?php

namespace Tests\Feature;

use App\Models\CodingChallenge;
use App\Models\Course;
use App\Models\LearningReferenceEntry;
use App\Models\Roadmap;
use App\Models\User;
use Database\Seeders\DemoShowcaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class BackendReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_idempotent_and_publishes_connected_catalog_content(): void
    {
        $this->seed(DemoShowcaseSeeder::class);
        $course = Course::where('slug', 'demo-uas-html')->sole();
        $course->update(['description' => 'Deskripsi hasil edit admin.']);
        $this->seed(DemoShowcaseSeeder::class);

        $this->assertDatabaseCount('courses', 1);
        $this->assertDatabaseCount('lessons', 2);
        $this->assertDatabaseCount('quiz_options', 2);
        $this->assertDatabaseCount('challenge_test_cases', 2);
        $this->assertDatabaseCount('roadmap_steps', 2);
        $this->assertSame('Deskripsi hasil edit admin.', $course->fresh()->description);
        $this->assertSame($course->id, $course->category->courses()->sole()->id);
        $chapter = $course->chapters()->sole();
        $lesson = $chapter->lessons()->where('slug', 'struktur-html')->sole();
        $this->assertSame($course->id, $chapter->course->id);
        $this->assertSame($chapter->id, $lesson->chapter->id);
        $this->assertSame($lesson->id, $lesson->codeExamples()->sole()->lesson->id);
        $this->assertSame('html', $course->languages()->sole()->slug);
        $this->assertSame($course->id, Roadmap::sole()->steps()->first()->course->id);
        $this->assertSame(3, LearningReferenceEntry::where('status', 'published')->count());
        $this->assertSame(1, CodingChallenge::sole()->testCases()->where('is_public', true)->count());
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/v1/courses/demo-uas-html/chapters/pengenalan/lessons/struktur-html')
            ->assertOk()->assertJsonCount(1, 'data.quizzes');
    }

    public function test_learning_content_requires_an_active_account_and_never_uses_public_caching(): void
    {
        $this->seed(DemoShowcaseSeeder::class);
        $paths = [
            '/api/v1/courses/demo-uas-html/chapters/pengenalan/lessons/struktur-html',
            '/api/v1/challenges/demo-uas-jumlah',
            '/api/v1/roadmaps/demo-uas-frontend',
            '/api/v1/resources', '/api/v1/resources/demo-uas-html',
            '/api/v1/cheatsheets', '/api/v1/cheatsheets/demo-uas-html',
            '/api/v1/glossary', '/api/v1/glossary/demo-uas-html',
        ];
        $user = User::factory()->create();
        $headers = ['Authorization' => 'Bearer '.$user->createToken('learning-access')->plainTextToken];
        foreach ($paths as $path) {
            Auth::forgetGuards();
            $this->getJson($path)->assertUnauthorized()->assertJsonMissingPath('data');
            Auth::forgetGuards();
            $response = $this->getJson($path, $headers)->assertOk();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $user->forceFill(['status' => 'suspended'])->save();
        foreach ($paths as $path) {
            Auth::forgetGuards();
            $this->getJson($path, $headers)->assertForbidden()->assertJsonMissingPath('data');
        }
        Auth::forgetGuards();
        $this->getJson('/api/v1/attachments/1/download')->assertUnauthorized();
        $this->getJson('/api/v1/attachments/1/preview')->assertUnauthorized();
    }

    public function test_database_blocks_orphaned_lessons_when_a_chapter_is_deleted(): void
    {
        $this->seed(DemoShowcaseSeeder::class);
        $chapter = Course::sole()->chapters()->sole();

        $this->expectException(QueryException::class);
        $chapter->delete();
    }

    public function test_every_admin_and_student_path_declares_authentication_and_authorization(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) =>
            str_starts_with($route->uri(), 'api/v1/admin/') || str_starts_with($route->uri(), 'api/v1/me/'));
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth:sanctum', $middleware, $route->uri());
            $this->assertContains('account.active', $middleware, $route->uri());
            $this->assertTrue(collect($middleware)->contains(fn ($entry) => str_starts_with($entry, 'can:')), $route->uri());
        }
    }

    public function test_invalid_plaintext_token_cannot_read_a_protected_endpoint(): void
    {
        $token = User::factory()->create()->createToken('readiness');
        $stored = $token->accessToken->getKey().'|'.$token->accessToken->token;

        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$stored])
            ->assertUnauthorized()->assertJsonStructure(['message'])->assertJsonMissingPath('trace');
    }
}
