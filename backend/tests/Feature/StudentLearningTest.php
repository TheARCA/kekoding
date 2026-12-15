<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\LearningActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StudentLearningTest extends TestCase
{
    use RefreshDatabase;

    public function test_learning_endpoints_require_an_active_account_with_learning_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $inactive = User::factory()->create(['status' => 'suspended']);
        $student = User::factory()->create();

        $this->getJson('/api/v1/me/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/me/dashboard', $this->headers($admin))->assertForbidden();
        $this->getJson('/api/v1/me/dashboard', $this->headers($inactive))->assertForbidden();
        $this->getJson('/api/v1/me/dashboard', $this->headers($student))->assertOk()
            ->assertJsonPath('data.continue_learning', null)
            ->assertJsonPath('data.statistics.enrolled_courses', 0);
    }

    public function test_enrollment_and_completion_are_idempotent_and_check_ownership_and_course(): void
    {
        [$course, $lessons] = $this->course('Dasar', ['Satu', 'Dua']);
        [, $otherLessons] = $this->course('Lain', ['Lain']);
        [$draft] = $this->course('Draf', [], false);
        $student = User::factory()->create();
        $owner = $this->headers($student);
        $outsider = User::factory()->create();
        $base = "/api/v1/me/enrollments/{$course->id}";
        $completion = "{$base}/lessons/{$lessons[0]->id}/completion";

        $this->putJson("/api/v1/me/enrollments/{$draft->id}", [], $owner)->assertNotFound();
        $id = $this->putJson($base, ['user_id' => $outsider->id], $owner)->assertCreated()
            ->assertJsonPath('data.progress.total_lessons', 2)->json('data.id');
        $this->putJson($base, [], $owner)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseHas('enrollments', ['id' => $id, 'user_id' => $student->id]);
        $this->assertDatabaseCount('enrollments', 1);

        $this->putJson("{$base}/lessons/{$otherLessons[0]->id}/completion", [], $owner)->assertNotFound();
        $this->putJson($completion, [], $this->headers($outsider))->assertNotFound();
        $this->getJson($base, $this->headers($outsider))->assertNotFound();
        $owner = $this->headers($student);
        $this->putJson($completion, [], $owner)->assertOk()->assertJsonPath('data.progress.percentage', 50)
            ->assertJsonPath('data.completed_lesson_ids', [$lessons[0]->id]);
        $this->putJson($completion, [], $owner)->assertOk()->assertJsonPath('data.progress.completed_lessons', 1);
        $this->assertDatabaseCount('lesson_completions', 1);
        $this->assertDatabaseCount('learning_activities', 2);
        $this->deleteJson($completion, [], $owner)->assertNoContent();
        $this->deleteJson($completion, [], $owner)->assertNoContent();
        $this->getJson($base, $owner)->assertOk()->assertJsonPath('data.progress.percentage', 0)
            ->assertJsonPath('data.completed_lesson_ids', []);
        $this->getJson('/api/v1/me/history?type=lesson_reopened', $owner)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.lesson.id', $lessons[0]->id);
    }

    public function test_visibility_changes_recalculate_progress_and_keep_activity_history(): void
    {
        [$course, $lessons] = $this->course('Dasar', ['Satu', 'Dua']);
        [$empty] = $this->course('Kosong', []);
        $learner = $this->headers(User::factory()->create());
        $base = "/api/v1/me/enrollments/{$course->id}";

        $this->putJson($base, [], $learner)->assertCreated();
        $this->putJson("/api/v1/me/enrollments/{$empty->id}", [], $learner)->assertCreated()
            ->assertJsonPath('data.progress.percentage', 0)->assertJsonPath('data.progress.is_completed', false);
        $this->putJson("{$base}/lessons/{$lessons[0]->id}/completion", [], $learner)->assertOk();
        $lessons[0]->forceFill(['status' => 'draft'])->save();
        $this->getJson($base, $learner)->assertOk()->assertJsonPath('data.progress.total_lessons', 1)
            ->assertJsonPath('data.progress.completed_lessons', 0)->assertJsonPath('data.completed_lesson_ids', []);
        $this->assertDatabaseCount('lesson_completions', 1);
        $this->getJson('/api/v1/me/history?type=lesson_completed', $learner)->assertOk()
            ->assertJsonPath('data.0.lesson.available', false)->assertJsonMissingPath('data.0.lesson.title');

        $course->forceFill(['status' => 'draft'])->save();
        $this->getJson($base, $learner)->assertOk()->assertJsonPath('data.course.available', false)
            ->assertJsonMissingPath('data.course.title')->assertJsonPath('data.progress.total_lessons', 0);
        $this->getJson('/api/v1/me/continue-learning', $learner)->assertOk()->assertJsonPath('data', null);
        $course->forceFill(['status' => 'published'])->save();
        $lessons[0]->forceFill(['status' => 'published'])->save();
        $this->getJson($base, $learner)->assertOk()->assertJsonPath('data.progress.completed_lessons', 1);
    }

    public function test_resume_prefers_last_unfinished_visited_lesson_and_then_ordered_course_content(): void
    {
        [$course, $lessons] = $this->course('Dasar', ['Satu', 'Dua']);
        [$later, $laterLessons] = $this->course('Lanjutan', ['Berikutnya']);
        $learner = $this->headers(User::factory()->create());
        $base = "/api/v1/me/enrollments/{$course->id}";
        $this->putJson($base, [], $learner)->assertCreated();
        $this->getJson($base, $learner)->assertOk()->assertJsonPath('data.last_lesson_id', null);
        $this->travel(1)->minutes();
        $this->putJson("/api/v1/me/enrollments/{$later->id}", [], $learner)->assertCreated();
        $this->getJson('/api/v1/me/continue-learning', $learner)->assertOk()->assertJsonPath('data.lesson.id', $laterLessons[0]->id);

        $this->travel(1)->minutes();
        $this->postJson("{$base}/lessons/{$lessons[1]->id}/visit", [], $learner)->assertCreated()
            ->assertJsonPath('data.type', LearningActivity::VISITED);
        $this->getJson($base, $learner)->assertOk()->assertJsonPath('data.last_lesson_id', $lessons[1]->id);
        $this->getJson('/api/v1/me/continue-learning', $learner)->assertOk()->assertJsonPath('data.lesson.id', $lessons[1]->id);
        $this->putJson("{$base}/lessons/{$lessons[1]->id}/completion", [], $learner)->assertOk();
        $this->getJson('/api/v1/me/continue-learning', $learner)->assertOk()->assertJsonPath('data.lesson.id', $lessons[0]->id);
        $this->putJson("{$base}/lessons/{$lessons[0]->id}/completion", [], $learner)->assertOk()->assertJsonPath('data.progress.is_completed', true);
        $this->getJson('/api/v1/me/continue-learning', $learner)->assertOk()->assertJsonPath('data.lesson.id', $laterLessons[0]->id);
        $this->getJson('/api/v1/me/history?per_page=2', $learner)->assertOk()->assertJsonPath('meta.total', 5)
            ->assertJsonPath('data.0.type', LearningActivity::COMPLETED);
    }

    public function test_bookmarks_and_notes_can_be_managed_only_by_the_owner(): void
    {
        [$course, $lessons] = $this->course('Dasar', ['Satu']);
        $lesson = $lessons[0];
        $student = User::factory()->create();
        $owner = $this->headers($student);
        $createNote = "/api/v1/me/lessons/{$lesson->id}/notes";
        $bookmarks = '/api/v1/me/bookmarks';
        $this->postJson($createNote, ['body' => 'Belajar'], $owner)->assertNotFound();
        $this->putJson("/api/v1/me/enrollments/{$course->id}", [], $owner)->assertCreated();
        $this->putJson("{$bookmarks}/courses/{$course->id}", [], $owner)->assertCreated()->assertJsonPath('data.type', 'course');
        $lessonBookmark = $this->putJson("{$bookmarks}/lessons/{$lesson->id}", [], $owner)->assertCreated()->json('data.id');
        $this->putJson("{$bookmarks}/lessons/{$lesson->id}", [], $owner)->assertOk()->assertJsonPath('data.id', $lessonBookmark);
        $this->getJson("{$bookmarks}?type=lesson", $owner)->assertOk()->assertJsonPath('meta.total', 1);

        $body = "  contoh kode\n";
        $note = $this->postJson($createNote, ['title' => 'Contoh', 'body' => $body], $owner)->assertCreated()
            ->assertJsonPath('data.body', $body)->json('data.id');
        $this->postJson($createNote, ['body' => 'Catatan lain'], $owner)->assertCreated();
        $this->postJson($createNote, ['body' => '   '], $owner)->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->getJson("/api/v1/me/notes?lesson_id={$lesson->id}", $owner)->assertOk()->assertJsonPath('meta.total', 2);

        $other = $this->headers(User::factory()->create());
        $this->getJson($bookmarks, $other)->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/me/notes', $other)->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/me/history', $other)->assertOk()->assertJsonPath('meta.total', 0);
        $this->deleteJson("{$bookmarks}/{$lessonBookmark}", [], $other)->assertNotFound();
        $this->getJson("/api/v1/me/notes/{$note}", $other)->assertNotFound();
        $this->patchJson("/api/v1/me/notes/{$note}", ['body' => 'Tidak boleh'], $other)->assertNotFound();
        $this->deleteJson("/api/v1/me/notes/{$note}", [], $other)->assertNotFound();

        $lesson->forceFill(['status' => 'draft'])->save();
        $owner = $this->headers($student);
        $this->getJson("/api/v1/me/notes/{$note}", $owner)->assertOk()->assertJsonPath('data.body', $body)
            ->assertJsonPath('data.lesson.available', false)->assertJsonMissingPath('data.lesson.title');
        $this->patchJson("/api/v1/me/notes/{$note}", ['body' => 'Disunting'], $owner)->assertOk()->assertJsonPath('data.body', 'Disunting');
        $this->deleteJson("/api/v1/me/notes/{$note}", [], $owner)->assertNoContent();
        $this->deleteJson("{$bookmarks}/{$lessonBookmark}", [], $owner)->assertNoContent();
    }

    public function test_dashboard_combines_personal_statistics_with_recent_activity_and_progress(): void
    {
        [$course, $lessons] = $this->course('Dasar', ['Satu']);
        [$withdrawn] = $this->course('Lain', ['Dua']);
        $learner = $this->headers(User::factory()->create());
        $this->putJson("/api/v1/me/enrollments/{$course->id}", [], $learner)->assertCreated();
        $this->putJson("/api/v1/me/enrollments/{$withdrawn->id}", [], $learner)->assertCreated();
        $this->putJson("/api/v1/me/bookmarks/courses/{$course->id}", [], $learner)->assertCreated();
        $this->postJson("/api/v1/me/lessons/{$lessons[0]->id}/notes", ['body' => 'Catatan'], $learner)->assertCreated();
        $this->putJson("/api/v1/me/enrollments/{$course->id}/lessons/{$lessons[0]->id}/completion", [], $learner)->assertOk();
        $withdrawn->forceFill(['status' => 'draft'])->save();

        $stats = ['enrolled_courses' => 2, 'available_courses' => 1, 'completed_courses' => 1, 'total_lessons' => 1,
            'completed_lessons' => 1, 'bookmarks' => 1, 'notes' => 1];
        $this->getJson('/api/v1/me/statistics', $learner)->assertOk()->assertExactJson(['data' => $stats]);
        $dashboard = $this->getJson('/api/v1/me/dashboard', $learner)->assertOk()
            ->assertJsonPath('data.statistics', $stats)->assertJsonPath('data.continue_learning', null)
            ->assertJsonCount(2, 'data.recent_enrollments')->assertJsonCount(3, 'data.recent_activity');
        $this->assertStringContainsString('no-store', $dashboard->headers->get('Cache-Control'));
        $this->getJson('/api/v1/me/enrollments?per_page=1', $learner)->assertOk()->assertJsonPath('meta.total', 2);
    }

    private function headers(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('student-test')->plainTextToken];
    }

    private function course(string $name, array $titles, bool $published = true): array
    {
        $category = Category::firstOrCreate(['slug' => 'web'], ['name' => 'Web']);
        $course = $category->courses()->create(['title' => $name, 'slug' => str($name)->slug()->toString(), 'description' => 'Deskripsi']);
        if ($published) {
            $course->forceFill(['status' => 'published', 'published_at' => now()])->save();
        }
        $chapter = $course->chapters()->create(['title' => 'Mulai', 'slug' => 'mulai']);
        $lessons = [];
        foreach ($titles as $index => $title) {
            $lesson = $chapter->lessons()->create(['title' => $title, 'slug' => str($title)->slug()->toString(), 'content' => 'Isi', 'position' => $index + 1]);
            $lesson->forceFill(['status' => 'published', 'published_at' => now()])->save();
            $lessons[] = $lesson;
        }

        return [$course, $lessons];
    }
}
