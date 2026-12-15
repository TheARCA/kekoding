<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\DemoShowcaseSeeder;
use Database\Seeders\HtmlFoundationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HtmlFoundationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_curriculum_is_public_but_lesson_content_requires_authentication(): void
    {
        $this->seed(HtmlFoundationsSeeder::class);
        $course = $this->getJson('/api/v1/courses/belajar-html-dari-nol')->assertOk()
            ->assertJsonCount(4, 'data.chapters')->assertJsonPath('data.languages.0.name', 'HTML')
            ->assertJsonMissingPath('data.chapters.0.lessons.0.content')->json('data');
        $lessons = collect($course['chapters'])->flatMap(fn ($chapter) => $chapter['lessons']);
        $this->assertCount(16, $lessons);
        $chapter = $course['chapters'][0];
        $path = '/api/v1/courses/'.$course['slug'].'/chapters/'.$chapter['slug'].'/lessons/'.$chapter['lessons'][0]['slug'];
        $this->getJson($path)->assertUnauthorized();
        $student = User::factory()->create();
        $headers = ['Authorization' => 'Bearer '.$student->createToken('curriculum-test')->plainTextToken];
        $this->getJson($path, $headers)->assertOk()->assertJsonPath('data.title', 'Pengenalan HTML');
        $enrollment = '/api/v1/me/enrollments/'.$course['id'];
        $this->putJson($enrollment, [], $headers)->assertCreated()->assertJsonPath('data.progress.total_lessons', 16);
        $this->putJson($enrollment.'/lessons/'.$chapter['lessons'][0]['id'].'/completion', [], $headers)
            ->assertOk()->assertJsonPath('data.progress.completed_lessons', 1)->assertJsonPath('data.progress.percentage', 6);
    }

    public function test_seeding_preserves_editor_changes_and_student_progress_on_rerun(): void
    {
        $this->seed(HtmlFoundationsSeeder::class);
        $course = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
        $lesson = $course->lessons()->firstOrFail();
        $lesson->update(['content' => 'Materi yang diperbarui oleh editor.']);
        $course->update(['description' => 'Deskripsi yang diperbarui oleh editor.']);
        $enrollment = User::factory()->create()->enrollments()->create(['course_id' => $course->id]);
        $enrollment->completions()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);
        $this->seed(HtmlFoundationsSeeder::class);
        $this->assertSame('Materi yang diperbarui oleh editor.', $lesson->fresh()->content);
        $this->assertSame('Deskripsi yang diperbarui oleh editor.', $course->fresh()->description);
        $this->assertSame(16, $course->lessons()->count());
        $this->assertDatabaseHas('lesson_completions', ['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id]);
    }

    public function test_replacing_sample_preserves_records_and_other_published_courses(): void
    {
        $this->seed(DemoShowcaseSeeder::class);
        $demo = Course::where('slug', 'demo-uas-html')->firstOrFail();
        $sampleLesson = $demo->lessons()->firstOrFail();
        $enrollment = User::factory()->create()->enrollments()->create(['course_id' => $demo->id]);
        $other = $demo->category->courses()->create(['title' => 'Kelas milik editor', 'slug' => 'kelas-editor']);
        $other->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $this->seed(HtmlFoundationsSeeder::class);
        $this->assertSame('draft', $demo->fresh()->status);
        $this->assertSame('published', $other->fresh()->status);
        $this->assertDatabaseHas('lessons', ['id' => $sampleLesson->id]);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
        $this->getJson('/api/v1/courses/demo-uas-html')->assertNotFound();
    }
}
