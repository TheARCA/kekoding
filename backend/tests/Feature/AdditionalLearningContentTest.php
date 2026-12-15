<?php

namespace Tests\Feature;

use App\Enums\ReferenceType;
use App\Models\Category;
use App\Models\CodingChallenge;
use App\Models\Course;
use App\Models\LearningReferenceEntry;
use App\Models\Roadmap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdditionalLearningContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_roadmap_requires_steps_and_exposes_ordered_steps_with_public_courses_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $course = $this->course('Dasar Web', true);
        $draft = $this->course('Course Tersembunyi', false);
        $this->postJson('/api/v1/admin/roadmaps', ['title' => 'Frontend'], $this->headers($student))->assertForbidden();
        $roadmap = $this->postJson('/api/v1/admin/roadmaps', ['title' => 'Frontend'], $this->headers($admin))
            ->assertCreated()->assertJsonPath('data.slug', 'frontend')->json('data.id');
        $base = "/api/v1/admin/roadmaps/{$roadmap}";
        $this->getJson('/api/v1/roadmaps/frontend')->assertNotFound();
        $this->postJson($base.'/publish', [], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors('steps');
        $second = $this->postJson($base.'/steps', ['title' => 'Lanjutan', 'position' => 1, 'course_id' => $draft->id], $this->headers($admin))
            ->assertCreated()->assertJsonPath('data.course.title', 'Course Tersembunyi')->json('data.id');
        $first = $this->postJson($base.'/steps', ['title' => 'Dasar', 'position' => 1, 'course_id' => $course->id], $this->headers($admin))
            ->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/admin/roadmap-steps/{$second}", ['position' => 2], $this->headers($admin))->assertOk();
        $this->postJson($base.'/publish', [], $this->headers($admin))->assertOk();

        $this->getJson('/api/v1/roadmaps?q=front')->assertOk()->assertJsonPath('data.0.steps_count', 2);
        $this->getJson('/api/v1/roadmaps/frontend')->assertOk()->assertJsonPath('data.steps.0.id', $first)
            ->assertJsonPath('data.steps.0.course.slug', 'dasar-web')->assertJsonPath('data.steps.1.id', $second)
            ->assertJsonPath('data.steps.1.course', null)->assertJsonMissingPath('data.steps.1.course_id');
        $this->patchJson("/api/v1/admin/roadmap-steps/{$first}", ['position' => 3], $this->headers($admin))->assertConflict();
        $this->postJson($base.'/unpublish', [], $this->headers($admin))->assertOk();
        $this->patchJson($base, ['slug' => 'baru'], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->getJson('/api/v1/roadmaps/frontend')->assertNotFound();
    }

    public function test_roadmap_progress_is_idempotent_and_scoped_to_the_student_and_roadmap(): void
    {
        $roadmap = $this->roadmap('Front End');
        $first = $roadmap->steps()->create(['title' => 'HTML']);
        $second = $roadmap->steps()->create(['title' => 'CSS']);
        $otherStep = $this->roadmap('Back End')->steps()->create(['title' => 'Laravel']);
        $student = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $progress = "/api/v1/me/roadmaps/{$roadmap->id}/progress";
        $check = "/api/v1/me/roadmaps/{$roadmap->id}/steps/{$first->id}/completion";
        $this->getJson($progress)->assertUnauthorized();
        $this->getJson($progress, $this->headers($student))->assertOk()->assertJsonPath('data.percentage', 0);
        $this->putJson("/api/v1/me/roadmaps/{$roadmap->id}/steps/{$otherStep->id}/completion", [], $this->headers($student))->assertNotFound();
        $this->putJson($check, ['user_id' => $other->id], $this->headers($student))->assertOk()
            ->assertJsonPath('data.percentage', 50)->assertJsonPath('data.completed_step_ids', [$first->id]);
        $this->putJson($check, [], $this->headers($student))->assertOk()->assertJsonPath('data.completed_steps', 1);
        $this->assertDatabaseCount('roadmap_step_completions', 1);
        $this->getJson($progress, $this->headers($other))->assertOk()->assertJsonPath('data.completed_step_ids', []);

        $this->postJson("/api/v1/admin/roadmaps/{$roadmap->id}/unpublish", [], $this->headers($admin))->assertOk();
        $this->getJson($progress, $this->headers($student))->assertNotFound();
        $this->deleteJson("/api/v1/admin/roadmap-steps/{$first->id}", [], $this->headers($admin))->assertConflict();
        $this->postJson("/api/v1/admin/roadmaps/{$roadmap->id}/publish", [], $this->headers($admin))->assertOk();
        $this->getJson($progress, $this->headers($student))->assertOk()->assertJsonPath('data.completed_steps', 1);
        $this->putJson("/api/v1/me/roadmaps/{$roadmap->id}/steps/{$second->id}/completion", [], $this->headers($student))
            ->assertOk()->assertJsonPath('data.percentage', 100)->assertJsonPath('data.is_completed', true);
        $this->deleteJson($check, [], $this->headers($student))->assertNoContent();
        $this->deleteJson($check, [], $this->headers($student))->assertNoContent();
        $this->getJson($progress, $this->headers($student))->assertOk()->assertJsonPath('data.percentage', 50);
    }

    public function test_reference_modules_validate_their_content_and_handle_publication_independently(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->postJson('/api/v1/admin/resources', ['title' => 'HTML', 'url' => 'ftp://example.org/html'], $this->headers($admin))
            ->assertUnprocessable()->assertJsonValidationErrors('url');
        $entries = [
            'resources' => ['resource', 'url', 'https://example.org/html'],
            'cheatsheets' => ['cheatsheet', 'content', "# Tag HTML\n\n`<p>`"],
            'glossary' => ['glossary', 'content', 'Bahasa markup untuk dokumen web.'],
        ];

        foreach ($entries as $path => [$type, $field, $value]) {
            $base = "/api/v1/admin/{$path}";
            $id = $this->postJson($base, ['title' => 'HTML', 'type' => 'untrusted', 'seo_title' => 'Belajar HTML'], $this->headers($admin))
                ->assertCreated()->assertJsonPath('data.type', $type)->assertJsonPath('data.status', 'draft')->json('data.id');
            $this->getJson($base.'?status=draft', $this->headers($admin))->assertOk()->assertJsonPath('data.0.id', $id);
            $this->postJson("{$base}/{$id}/publish", [], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->getJson("/api/v1/{$path}/html")->assertNotFound();
            $this->patchJson("{$base}/{$id}", [$field => $value], $this->headers($admin))->assertOk()->assertJsonPath('data.'.$field, $value);
            $this->postJson("{$base}/{$id}/publish", [], $this->headers($admin))->assertOk();
            $this->getJson("/api/v1/{$path}?q=html")->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonMissingPath('data.0.content');
            $this->getJson("/api/v1/{$path}/html")->assertOk()->assertJsonPath('data.'.$field, $value)
                ->assertJsonPath('data.seo.title', 'Belajar HTML')->assertJsonPath('data.seo.canonical_path', "/{$path}/html");
            $this->patchJson("{$base}/{$id}", [$field => null], $this->headers($admin))->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->deleteJson("{$base}/{$id}", [], $this->headers($admin))->assertConflict();
            $this->postJson("{$base}/{$id}/unpublish", [], $this->headers($admin))->assertOk();
            $this->getJson("/api/v1/{$path}/html")->assertNotFound();
            $this->deleteJson("{$base}/{$id}", [], $this->headers($admin))->assertNoContent();
        }
    }

    public function test_reference_types_are_scoped_and_allow_the_same_slug_in_different_modules(): void
    {
        $headers = $this->headers(User::factory()->create(['role' => 'admin']));
        $resource = $this->postJson('/api/v1/admin/resources', ['title' => 'HTML'], $headers)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/admin/glossary', ['title' => 'HTML'], $headers)->assertCreated()->assertJsonPath('data.slug', 'html');
        $this->postJson('/api/v1/admin/resources', ['title' => 'HTML'], $headers)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->getJson("/api/v1/admin/cheatsheets/{$resource}", $headers)->assertNotFound();
        $this->getJson('/api/v1/unknown-module/html')->assertNotFound();
    }

    public function test_global_search_combines_published_modules_and_paginates_with_relevant_results_first(): void
    {
        $course = $this->course('JavaScript Dasar', true);
        $course->chapters()->create(['title' => 'Mulai', 'slug' => 'mulai'])->lessons()->create([
            'title' => 'Variabel', 'slug' => 'variabel', 'content' => 'Dasar JavaScript',
        ])->forceFill(['status' => 'published'])->save();
        $draft = $this->course('JavaScript Draf', false);
        $draft->chapters()->create(['title' => 'Privat', 'slug' => 'privat'])->lessons()->create([
            'title' => 'JavaScript Tersembunyi', 'slug' => 'tertutup', 'content' => 'JavaScript',
        ])->forceFill(['status' => 'published'])->save();
        CodingChallenge::create(['title' => 'JavaScript Challenge', 'slug' => 'javascript-challenge', 'category_id' => $course->category_id,
            'description' => 'Jumlah', 'starter_code' => 'function solve() {}'])->forceFill(['status' => 'published'])->save();
        $this->roadmap('JavaScript Roadmap');
        foreach (ReferenceType::cases() as $type) {
            $entry = new LearningReferenceEntry(['title' => 'JavaScript '.$type->value, 'slug' => 'javascript-'.$type->value,
                'url' => 'https://example.org/js', 'content' => 'Materi']);
            $entry->forceFill(['type' => $type, 'status' => 'published'])->save();
        }
        $this->getJson('/api/v1/search')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/api/v1/search?q=javascript&type=note')->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->getJson('/api/v1/search?q=%25')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/search?q=JAVASCRIPT&per_page=6')->assertOk()->assertJsonPath('meta.total', 7)
            ->assertJsonCount(6, 'data')->assertJsonMissing(['title' => 'JavaScript Tersembunyi']);
        $this->getJson('/api/v1/search?q=javascript&per_page=6&page=2')->assertOk()->assertJsonPath('data.0.type', 'lesson')
            ->assertJsonPath('data.0.path', '/courses/javascript-dasar/chapters/mulai/lessons/variabel');
        $this->getJson('/api/v1/search?q=javascript&type=glossary')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.path', '/glossary/javascript-glossary');
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('additional-content-test')->plainTextToken];
    }

    private function course(string $title, bool $published): Course
    {
        $category = Category::firstOrCreate(['slug' => 'web'], ['name' => 'Web']);
        $course = $category->courses()->create(['title' => $title, 'slug' => str($title)->slug()->toString()]);
        if ($published) {
            $course->forceFill(['status' => 'published', 'published_at' => now()])->save();
        }

        return $course;
    }

    private function roadmap(string $title): Roadmap
    {
        $roadmap = Roadmap::create(['title' => $title, 'slug' => str($title)->slug()->toString()]);
        $roadmap->forceFill(['status' => 'published', 'published_at' => now()])->save();

        return $roadmap;
    }
}
