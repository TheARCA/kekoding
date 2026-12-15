<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CodeExample;
use App\Models\Course;
use App\Models\ProgrammingLanguage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LearningContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_crud_requires_the_content_permission(): void
    {
        $this->postJson('/api/v1/admin/categories', ['name' => 'Web'])->assertUnauthorized();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Web'], $this->headers('student'))->assertForbidden();
        $admin = $this->headers();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Web'], $admin)->assertCreated();
        $this->putJson('/api/v1/admin/roles/admin/permissions', ['permissions' => ['ai.generate']], $admin)->assertOk();
        $this->postJson('/api/v1/admin/categories', ['name' => 'Database'], $admin)->assertForbidden();
    }

    public function test_admin_manages_taxonomies_and_course_languages(): void
    {
        $admin = $this->headers();
        $category = $this->postJson('/api/v1/admin/categories', ['name' => 'Pengembangan Web'], $admin)
            ->assertCreated()->assertJsonPath('data.slug', 'pengembangan-web')->json('data.id');
        $this->getJson("/api/v1/admin/categories/{$category}", $admin)->assertOk();
        $this->patchJson("/api/v1/admin/categories/{$category}", ['name' => 'Web'], $admin)
            ->assertOk()->assertJsonPath('data.slug', 'pengembangan-web');
        $language = $this->postJson('/api/v1/admin/programming-languages', ['name' => 'HTML'], $admin)
            ->assertCreated()->assertJsonPath('data.slug', 'html')->json('data.id');
        $this->getJson("/api/v1/admin/programming-languages/{$language}", $admin)->assertOk();
        $this->patchJson("/api/v1/admin/programming-languages/{$language}", ['description' => 'Markup'], $admin)->assertOk();
        $this->getJson('/api/v1/programming-languages')->assertOk()->assertJsonPath('data.0.id', $language);
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('data.0.id', $category);
        $this->postJson('/api/v1/admin/programming-languages', ['name' => 'HTML', 'slug' => 'different'], $admin)
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $course = $this->postJson('/api/v1/admin/courses', [
            'title' => 'Dasar HTML', 'category_id' => $category, 'language_ids' => [$language], 'status' => 'published',
        ], $admin)->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.difficulty', 'beginner')
            ->assertJsonPath('data.languages.0.id', $language)->json('data.id');
        $this->getJson("/api/v1/admin/courses/{$course}", $admin)->assertOk()->assertJsonPath('data.id', $course);
        $this->deleteJson("/api/v1/admin/categories/{$category}", [], $admin)->assertConflict();
        $this->deleteJson("/api/v1/admin/programming-languages/{$language}", [], $admin)->assertConflict();
        $this->patchJson("/api/v1/admin/courses/{$course}", ['language_ids' => [], 'difficulty' => 'advanced'], $admin)
            ->assertOk()->assertJsonPath('data.languages', [])->assertJsonPath('data.difficulty', 'advanced');

        $this->deleteJson("/api/v1/admin/programming-languages/{$language}", [], $admin)->assertNoContent();
        $this->deleteJson("/api/v1/admin/courses/{$course}", [], $admin)->assertNoContent();
        $this->deleteJson("/api/v1/admin/categories/{$category}", [], $admin)->assertNoContent();
    }

    public function test_public_lesson_requires_published_parents_and_keeps_order_and_code_whitespace(): void
    {
        $admin = $this->headers();
        $course = $this->course('Dasar Web');
        $chapterPath = "/api/v1/admin/courses/{$course->id}/chapters";
        $later = $this->postJson($chapterPath, ['title' => 'Penutup', 'position' => 2], $admin)->assertCreated()->json('data.id');
        $chapter = $this->postJson($chapterPath, ['title' => 'Mulai', 'position' => 1], $admin)->assertCreated()->json('data.id');
        $this->getJson($chapterPath, $admin)->assertOk()->assertJsonPath('data.0.id', $chapter);

        $lessonPath = "/api/v1/admin/chapters/{$chapter}/lessons";
        $draft = $this->postJson($lessonPath, ['title' => 'Rahasia'], $admin)->assertCreated()->json('data.id');
        $laterLesson = $this->postJson($lessonPath, ['title' => 'Materi Lanjutan', 'content' => 'Lanjutan', 'position' => 2], $admin)
            ->assertCreated()->json('data.id');
        $lesson = $this->postJson($lessonPath, ['title' => 'Hello', 'content' => 'Belajar **HTML**.', 'position' => 1], $admin)
            ->assertCreated()->json('data.id');
        $language = ProgrammingLanguage::create(['name' => 'HTML', 'slug' => 'html']);
        $examplePath = "/api/v1/admin/lessons/{$lesson}/code-examples";
        $code = "  <p>Hello</p>\n";
        $example = $this->postJson($examplePath, [
            'title' => 'Halo', 'code' => $code, 'programming_language_id' => $language->id, 'position' => 4,
        ], $admin)->assertCreated()->assertJsonPath('data.code', $code)->json('data.id');
        $secondExample = $this->postJson($examplePath, [
            'title' => 'Lebih awal', 'code' => '<em>Hi</em>', 'programming_language_id' => $language->id, 'position' => 2,
        ], $admin)->assertCreated()->json('data.id');
        $this->getJson("/api/v1/admin/code-examples/{$example}", $admin)->assertOk()->assertJsonPath('data.title', 'Halo');
        $this->patchJson("/api/v1/admin/code-examples/{$example}", ['position' => 1], $admin)->assertOk();
        $this->getJson($examplePath, $admin)->assertOk()->assertJsonPath('data.0.id', $example);
        $this->postJson("/api/v1/admin/lessons/{$draft}/publish", [], $admin)->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->postJson("/api/v1/admin/lessons/{$lesson}/publish", [], $admin)->assertOk();
        $this->postJson("/api/v1/admin/lessons/{$laterLesson}/publish", [], $admin)->assertOk();
        $publicPath = '/api/v1/courses/dasar-web/chapters/mulai/lessons/hello';
        $this->getJson($publicPath)->assertNotFound();

        $this->postJson("/api/v1/admin/courses/{$course->id}/publish", [], $admin)->assertOk();
        $this->getJson('/api/v1/courses/dasar-web')->assertOk()
            ->assertJsonCount(1, 'data.chapters')->assertJsonPath('data.chapters.0.id', $chapter)
            ->assertJsonCount(2, 'data.chapters.0.lessons')->assertJsonPath('data.chapters.0.lessons.0.id', $lesson)
            ->assertJsonMissingPath('data.chapters.0.lessons.0.content');
        $this->getJson($publicPath)->assertOk()->assertJsonPath('data.seo.description', 'Belajar HTML.')
            ->assertJsonPath('data.seo.canonical_path', '/courses/dasar-web/chapters/mulai/lessons/hello')
            ->assertJsonPath('data.code_examples.0.code', $code)->assertJsonPath('data.code_examples.1.id', $secondExample);
        $this->getJson('/api/v1/courses/dasar-web/chapters/mulai/lessons/rahasia')->assertNotFound();
        $this->getJson('/api/v1/courses/dasar-web/chapters/penutup/lessons/hello')->assertNotFound();
        $this->deleteJson("/api/v1/admin/programming-languages/{$language->id}", [], $admin)->assertConflict();
        $this->deleteJson("/api/v1/admin/lessons/{$lesson}", [], $admin)->assertConflict();
        $this->deleteJson("/api/v1/admin/code-examples/{$example}", [], $admin)->assertNoContent();
        $this->assertFalse(CodeExample::whereKey($example)->exists());
        $this->deleteJson("/api/v1/admin/chapters/{$later}", [], $admin)->assertNoContent();
        $this->postJson("/api/v1/admin/courses/{$course->id}/unpublish", [], $admin)->assertOk();
        $this->getJson($publicPath)->assertNotFound();
    }

    public function test_publication_keeps_original_date_and_canonical_slugs_after_unpublishing(): void
    {
        $admin = $this->headers();
        $course = $this->course('Dasar Web');
        $chapter = $course->chapters()->create(['title' => 'Bagian Satu', 'slug' => 'bagian-satu']);
        $lesson = $chapter->lessons()->create(['title' => 'Awal', 'slug' => 'awal', 'content' => 'Isi']);
        $coursePath = "/api/v1/admin/courses/{$course->id}";
        $lessonPath = "/api/v1/admin/lessons/{$lesson->id}";

        $this->getJson("/api/v1/admin/chapters/{$chapter->id}", $admin)->assertOk()->assertJsonPath('data.slug_locked', false);

        $this->patchJson($coursePath, ['description' => null], $admin)->assertOk();
        $this->postJson("{$coursePath}/publish", [], $admin)->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->patchJson($coursePath, ['description' => 'Deskripsi baru'], $admin)->assertOk();
        $publishedAt = $this->postJson("{$coursePath}/publish", [], $admin)->assertOk()->json('data.published_at');
        $this->postJson("{$lessonPath}/publish", [], $admin)->assertOk();
        $this->getJson("/api/v1/admin/chapters/{$chapter->id}", $admin)->assertOk()->assertJsonPath('data.slug_locked', true);
        $this->patchJson($lessonPath, ['content' => '  '], $admin)->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->postJson("{$lessonPath}/unpublish", [], $admin)->assertOk();
        $this->patchJson($lessonPath, ['slug' => 'baru'], $admin)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->deleteJson($lessonPath, [], $admin)->assertNoContent();
        $this->patchJson("/api/v1/admin/chapters/{$chapter->id}", ['slug' => 'baru'], $admin)
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->postJson("{$coursePath}/unpublish", [], $admin)->assertOk();
        $this->patchJson($coursePath, ['slug' => 'baru'], $admin)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->travel(1)->day();
        $this->postJson("{$coursePath}/publish", [], $admin)->assertOk()->assertJsonPath('data.published_at', $publishedAt);
    }

    public function test_prerequisites_reject_cycles_and_public_course_omits_unpublished_prerequisites(): void
    {
        $admin = $this->headers();
        $first = $this->course('Pertama');
        $second = $this->course('Kedua');
        $third = $this->course('Ketiga');
        $path = '/api/v1/admin/courses/';
        $this->putJson("{$path}{$first->id}/prerequisites", ['prerequisite_ids' => [$second->id]], $admin)
            ->assertOk()->assertJsonPath('data.prerequisites.0.id', $second->id);
        $this->putJson("{$path}{$second->id}/prerequisites", ['prerequisite_ids' => [$third->id]], $admin)->assertOk();
        $this->putJson("{$path}{$third->id}/prerequisites", ['prerequisite_ids' => [$first->id]], $admin)
            ->assertUnprocessable()->assertJsonValidationErrors('prerequisite_ids');
        $this->putJson("{$path}{$first->id}/prerequisites", ['prerequisite_ids' => [$first->id]], $admin)
            ->assertUnprocessable()->assertJsonValidationErrors('prerequisite_ids');
        $this->getJson("{$path}{$first->id}", $admin)->assertOk()->assertJsonPath('data.prerequisites.0.id', $second->id);
        $this->deleteJson("{$path}{$second->id}", [], $admin)->assertConflict();
        $this->postJson("{$path}{$first->id}/publish", [], $admin)->assertOk();
        $this->getJson('/api/v1/courses/pertama')->assertOk()->assertJsonPath('data.prerequisites', []);
        $this->postJson("{$path}{$second->id}/publish", [], $admin)->assertOk();
        $this->getJson('/api/v1/courses/pertama')->assertOk()->assertJsonPath('data.prerequisites.0.id', $second->id);
    }

    public function test_public_catalog_combines_filters_and_paginates_with_stable_sorting(): void
    {
        $admin = $this->headers();
        $first = $this->course('HTML Bab A');
        $second = $this->course('HTML Bab B');
        $draft = $this->course('HTML Draf');
        $language = ProgrammingLanguage::create(['name' => 'HTML', 'slug' => 'html']);
        foreach ([$first, $second, $draft] as $course) {
            $course->languages()->attach($language);
        }
        $hiddenByDifficulty = $this->course('HTML Mahir');
        $hiddenByDifficulty->update(['difficulty' => 'advanced']);
        $hiddenByDifficulty->languages()->attach($language);
        foreach ([$first, $second, $hiddenByDifficulty] as $course) {
            $this->postJson("/api/v1/admin/courses/{$course->id}/publish", [], $admin)->assertOk();
        }

        $path = '/api/v1/courses?q=html&category=web&language=html&difficulty=beginner&sort=title&per_page=1';
        $this->getJson($path)->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.id', $first->id);
        $this->getJson($path.'&page=2')->assertOk()->assertJsonPath('data.0.id', $second->id);
        $this->getJson('/api/v1/courses?q=%25')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/courses?per_page=51')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    private function headers(string $role = 'admin'): array
    {
        Auth::forgetGuards();
        $user = User::factory()->create(['role' => $role]);

        return ['Authorization' => 'Bearer '.$user->createToken('content-test')->plainTextToken];
    }

    private function course(string $title): Course
    {
        $category = Category::firstOrCreate(['slug' => 'web'], ['name' => 'Web']);

        return $category->courses()->create(['title' => $title, 'slug' => str($title)->slug()->toString(), 'description' => 'Deskripsi']);
    }
}
