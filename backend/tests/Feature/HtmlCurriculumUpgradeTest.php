<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\HtmlChapterQuizSeeder;
use Database\Seeders\HtmlCurriculumV2Seeder;
use Database\Seeders\HtmlFoundationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class HtmlCurriculumUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private function legacyCourse(): Course
    {
        $this->seed(HtmlFoundationsSeeder::class);
        $baseline = json_decode(file_get_contents(database_path('content/html-basics/curriculum-upgrade-v2.json')), true);
        $course = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
        $course->update(['description' => str_replace('\\n', "\n", $baseline['course']['description']), 'seo_description' => $baseline['course']['seo_description']]);
        $course->lessons()->whereNotIn('lessons.slug', array_keys($baseline['lessons']))->delete();
        foreach ($baseline['course']['chapters'] as $oldChapter) {
            $chapter = $course->chapters()->where('slug', $oldChapter['slug'])->firstOrFail();
            $chapter->update(['title' => $oldChapter['title']]);
            foreach ($oldChapter['lessons'] as $index => $oldLesson) {
                $chapter->lessons()->where('slug', $oldLesson['slug'])->update(['position' => $index + 1, 'title' => $oldLesson['title']]);
            }
        }
        $course->lessons()->where('lessons.slug', 'siapkan-folder-proyek')->update(['content' => file_get_contents(base_path('tests/Fixtures/html-editor-before-curriculum.md'))]);

        return $course->fresh();
    }

    public function test_upgrade_preserves_lesson_ids_learning_code_and_quiz_history_while_reordering_the_curriculum(): void
    {
        $course = $this->legacyCourse();
        $oldIds = $course->lessons()->pluck('lessons.id', 'lessons.slug')->all();
        $publishedAt = $course->published_at->toISOString();
        $editor = $course->lessons()->where('lessons.slug', 'siapkan-folder-proyek')->firstOrFail();
        $user = User::factory()->create();
        $enrollment = $user->enrollments()->create(['course_id' => $course->id]);
        $completion = $enrollment->completions()->create(['lesson_id' => $editor->id, 'completed_at' => now()]);
        $workspace = $user->playgrounds()->create(['lesson_id' => $editor->id, 'title' => 'Kode pribadi', 'html' => '<h1>Karyaku</h1>']);
        $this->seed(HtmlChapterQuizSeeder::class);
        $quiz = $course->chapters->first()->quizzes->first();
        $snapshot = [['prompt' => 'Pertanyaan lama', 'correct_option' => 'Jawaban lama']];
        $attempt = $user->quizAttempts()->create(['quiz_id' => $quiz->id, 'score' => 5, 'max_score' => 5, 'percentage' => 100, 'passed' => true, 'review' => $snapshot]);
        $this->seed(HtmlCurriculumV2Seeder::class);
        $definition = require database_path('content/html-basics/course.php');
        $this->assertSame(16, $course->lessons()->count());
        foreach ($definition['chapters'] as $index => $chapterData) {
            $chapter = $course->fresh()->chapters[$index];
            $this->assertSame($chapterData['title'], $chapter->title);
            $this->assertSame(array_column($chapterData['lessons'], 'slug'), $chapter->lessons->pluck('slug')->all());
            $this->assertSame($chapter->lessons->last()->id, $chapter->quizzes->first()->lesson_id);
        }
        foreach ($oldIds as $slug => $id) {
            $this->assertSame($id, $course->lessons()->where('lessons.slug', $slug)->value('lessons.id'));
        }
        $this->assertStringContainsString('Kenali editor', $editor->fresh()->content);
        $this->assertSame('Kenali editor dan jalankan kode pertamamu', $editor->fresh()->title);
        $this->assertDatabaseHas('lesson_completions', ['id' => $completion->id, 'lesson_id' => $editor->id]);
        $this->assertSame('<h1>Karyaku</h1>', $workspace->fresh()->html);
        $this->assertSame($snapshot, $attempt->fresh()->review);
        $this->assertStringContainsString('Fondasi HTML dan editor web', $quiz->fresh()->description);
        $this->assertSame($publishedAt, $course->fresh()->published_at->toISOString());
        $this->assertSame('published', $course->fresh()->status);
        $token = $user->createToken('upgrade-test')->plainTextToken;
        $this->getJson('/api/v1/me/enrollments/'.$course->id, ['Authorization' => 'Bearer '.$token])->assertOk()
            ->assertJsonPath('data.progress.total_lessons', 16)->assertJsonPath('data.progress.completed_lessons', 1)
            ->assertJsonPath('data.progress.percentage', 6);
        // A completed upgrade must not undo an editor's subsequent changes on rerun.
        $editor->update(['content' => 'Materi baru dari editor', 'position' => 20]);
        $this->seed(HtmlCurriculumV2Seeder::class);
        $this->assertSame(16, $course->lessons()->count());
        $this->assertSame('Materi baru dari editor', $editor->fresh()->content);
        $this->assertSame(20, $editor->fresh()->position);
    }

    public function test_upgrade_retains_custom_content_draft_status_and_additional_lessons(): void
    {
        $course = $this->legacyCourse();
        $course->update(['description' => 'Deskripsi editor']);
        $chapter = $course->chapters->first();
        $chapter->update(['title' => 'Judul bab editor']);
        $editor = $chapter->lessons()->where('slug', 'siapkan-folder-proyek')->firstOrFail();
        $editor->update(['title' => 'Materi editor', 'content' => 'Penjelasan khusus editor']);
        $editor->forceFill(['status' => 'draft'])->save();
        $extra = $chapter->lessons()->create(['title' => 'Tambahan', 'slug' => 'materi-tambahan', 'content' => 'Materi tambahan', 'position' => 2]);
        $this->seed(HtmlCurriculumV2Seeder::class);
        $this->assertSame('Deskripsi editor', $course->fresh()->description);
        $this->assertSame('Judul bab editor', $chapter->fresh()->title);
        $this->assertSame('Materi editor', $editor->fresh()->title);
        $this->assertSame('Penjelasan khusus editor', $editor->fresh()->content);
        $this->assertSame('draft', $editor->fresh()->status);
        $this->assertSame('Materi tambahan', $extra->fresh()->content);
        $this->assertSame(5, $extra->fresh()->position);
        $this->assertSame(17, $course->lessons()->count());
    }

    public function test_missing_original_lesson_prevents_a_partial_upgrade(): void
    {
        $course = $this->legacyCourse();
        $course->lessons()->where('lessons.slug', 'struktur-dokumen')->delete();
        try {
            $this->seed(HtmlCurriculumV2Seeder::class);
            $this->fail('A missing original lesson must stop the upgrade.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Lesson asal', $exception->getMessage());
        }
        $this->assertSame(11, $course->lessons()->count());
        $this->assertSame('Mulai dari dokumen HTML', $course->fresh()->chapters->first()->title);
    }
}
