<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrationSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_accounts_and_keeps_learning_history_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $password = 'Demo-admin-created-password';
        $fields = ['name' => 'Akun Demo', 'email' => 'Demo@EXAMPLE.test', 'password' => $password,
            'password_confirmation' => $password, 'role' => 'admin'];

        $this->postJson('/api/v1/admin/users', $fields, $this->headers($student))->assertForbidden();
        $headers = $this->headers($admin);
        $id = $this->postJson('/api/v1/admin/users', $fields, $headers)->assertCreated()
            ->assertJsonPath('data.role', 'student')->assertJsonPath('data.email', 'demo@example.test')->json('data.id');
        $this->assertTrue(Hash::check($password, User::findOrFail($id)->password));
        $this->getJson('/api/v1/admin/users?q=DEMO&role=student&status=active', $headers)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
        $this->getJson("/api/v1/admin/users/{$id}", $headers)->assertOk()->assertJsonMissingPath('data.password');
        $this->patchJson("/api/v1/admin/users/{$id}", ['name' => 'Nama Baru'], $headers)->assertOk()->assertJsonPath('data.name', 'Nama Baru');
        $this->deleteJson("/api/v1/admin/users/{$id}", [], $headers)->assertConflict();
        $this->patchJson("/api/v1/admin/users/{$id}/status", ['status' => 'suspended'], $headers)->assertOk();
        $this->deleteJson("/api/v1/admin/users/{$id}", [], $headers)->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $id]);

        [$course] = $this->learningContent();
        $student->enrollments()->create(['course_id' => $course->id]);
        $this->patchJson("/api/v1/admin/users/{$student->id}/status", ['status' => 'suspended'], $headers)->assertOk();
        $this->deleteJson("/api/v1/admin/users/{$student->id}", [], $headers)->assertConflict();
        $this->assertDatabaseHas('enrollments', ['user_id' => $student->id]);
    }

    public function test_admin_dashboard_and_activity_log_expose_counts_and_nonsensitive_successful_writes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/activity-logs', $this->headers($student))->assertForbidden();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Gagal'], $this->headers($student))->assertForbidden();
        [$course, , $lesson] = $this->learningContent();
        $student->enrollments()->create(['course_id' => $course->id]);
        $headers = $this->headers($admin);
        $this->postJson('/api/v1/admin/categories', [], $headers)->assertUnprocessable();
        $id = $this->postJson('/api/v1/admin/categories', ['name' => 'Audit', 'password' => 'Jangan simpan data ini'], $headers)
            ->assertCreated()->json('data.id');
        $this->postJson("/api/v1/admin/lessons/{$lesson->id}/unpublish", [], $headers)->assertOk();

        $log = $this->getJson('/api/v1/admin/activity-logs?action=categories.store&actor_id='.$admin->id, $headers)
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.actor.id', $admin->id)
            ->assertJsonPath('data.0.targets.created_id', (string) $id)->assertJsonMissingPath('data.0.actor.email');
        $this->assertStringNotContainsString('Jangan simpan data ini', $log->getContent());
        $this->assertDatabaseCount('admin_activity_logs', 2);
        $this->getJson('/api/v1/admin/dashboard', $headers)->assertOk()->assertJsonPath('data.users.total', 2)
            ->assertJsonPath('data.content.course.published', 1)->assertJsonPath('data.content.lesson.draft', 1)
            ->assertJsonPath('data.learning.enrollments', 1)->assertJsonPath('data.recent_activity.0.action', 'lessons.unpublish');
    }

    public function test_canonical_and_open_graph_follow_site_settings_and_preserve_published_slugs(): void
    {
        [$course, , $lesson] = $this->learningContent();
        $admin = $this->headers(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/v1/site-settings')->assertOk()->assertJsonPath('data.site_name', 'Kekoding');
        $this->patchJson('/api/v1/admin/site-settings', ['canonical_base_url' => 'https://kekoding.example/path'], $admin)
            ->assertUnprocessable()->assertJsonValidationErrors('canonical_base_url');
        $this->patchJson('/api/v1/admin/site-settings', [
            'site_name' => 'Kekoding Studio', 'canonical_base_url' => 'https://kekoding.example/',
            'default_og_image_url' => 'https://assets.example/default.png',
        ], $admin)->assertOk()->assertJsonPath('data.canonical_base_url', 'https://kekoding.example');
        $this->patchJson("/api/v1/admin/lessons/{$lesson->id}", [
            'seo_title' => 'Fundamental HTML', 'og_title' => 'Belajar HTML dari awal', 'og_image_url' => 'https://assets.example/lesson.png',
            'seo_noindex' => true,
        ], $admin)->assertOk();
        $this->getJson('/api/v1/courses/web/chapters/mulai/lessons/dasar', ['Host' => 'other.example'])->assertOk()
            ->assertJsonPath('data.seo.title', 'Fundamental HTML')->assertJsonPath('data.seo.robots', 'noindex,follow')
            ->assertJsonPath('data.seo.canonical_url', 'https://kekoding.example/courses/web/chapters/mulai/lessons/dasar')
            ->assertJsonPath('data.seo.open_graph.title', 'Belajar HTML dari awal')->assertJsonPath('data.seo.open_graph.site_name', 'Kekoding Studio')
            ->assertJsonPath('data.seo.open_graph.image', 'https://assets.example/lesson.png');
        $this->getJson('/api/v1/courses/web')->assertOk()->assertJsonPath('data.seo.robots', 'index,follow')
            ->assertJsonPath('data.seo.open_graph.image', 'https://assets.example/default.png');

        $id = $this->postJson('/api/v1/admin/courses', ['category_id' => $course->category_id, 'title' => 'Draft URL', 'description' => 'Isi'], $admin)
            ->assertCreated()->assertJsonPath('data.slug', 'draft-url')->json('data.id');
        $this->patchJson("/api/v1/admin/courses/{$id}", ['slug' => 'slug-pilihan'], $admin)->assertOk();
        $this->postJson("/api/v1/admin/courses/{$id}/publish", [], $admin)->assertOk();
        $this->patchJson("/api/v1/admin/courses/{$id}", ['slug' => 'slug-baru'], $admin)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->getJson('/api/v1/courses/slug-pilihan')->assertOk()
            ->assertJsonPath('data.seo.open_graph.url', 'https://kekoding.example/courses/slug-pilihan');
    }

    public function test_sitemap_tracks_publication_parent_visibility_and_indexing_settings(): void
    {
        [$course, , $lesson] = $this->learningContent();
        $headers = $this->headers(User::factory()->create(['role' => 'admin']));
        $this->patchJson('/api/v1/admin/site-settings', ['canonical_base_url' => 'https://kekoding.example'], $headers)->assertOk();
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->getDocNamespaces()['']);
        $this->assertCount(3, $xml->url);
        $this->assertStringContainsString('https://kekoding.example/courses/web</loc>', $response->getContent());
        $this->assertStringNotContainsString('/lessons/', $response->getContent());
        $this->patchJson("/api/v1/admin/lessons/{$lesson->id}", ['seo_noindex' => true], $headers)->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/lessons/dasar');
        $this->patchJson("/api/v1/admin/lessons/{$lesson->id}", ['seo_noindex' => false], $headers)->assertOk();
        $this->postJson("/api/v1/admin/courses/{$course->id}/unpublish", [], $headers)->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/courses/web');
        $this->getJson('/api/v1/admin/publications?type=lesson&status=published&q=dasar', $headers)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.is_visible', false);
        $this->postJson("/api/v1/admin/courses/{$course->id}/publish", [], $headers)->assertOk();
        $this->patchJson('/api/v1/admin/site-settings', ['indexing_enabled' => false], $headers)->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>', false);
        $this->get('/sitemap-2.xml')->assertNotFound();
        $this->getJson('/api/v1/courses/web')->assertOk()->assertJsonPath('data.seo.robots', 'noindex,follow');
    }

    private function learningContent(): array
    {
        $category = Category::create(['name' => 'Web', 'slug' => 'web']);
        $course = $category->courses()->create(['title' => 'Web', 'slug' => 'web', 'description' => 'Belajar web']);
        $course->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $chapter = $course->chapters()->create(['title' => 'Mulai', 'slug' => 'mulai']);
        $lesson = $chapter->lessons()->create(['title' => 'Dasar HTML', 'slug' => 'dasar', 'content' => '# Belajar HTML']);
        $lesson->forceFill(['status' => 'published', 'published_at' => now()])->save();

        return [$course, $chapter, $lesson];
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('admin-seo-test')->plainTextToken];
    }
}
