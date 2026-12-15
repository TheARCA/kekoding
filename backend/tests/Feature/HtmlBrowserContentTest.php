<?php

namespace Tests\Feature;

use App\Models\Course;
use Database\Seeders\HtmlBrowserExercisesSeeder;
use Database\Seeders\HtmlFoundationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HtmlBrowserContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_browser_instructions_upgrade_original_content_without_replacing_editor_changes(): void
    {
        $this->seed(HtmlFoundationsSeeder::class);
        $course = Course::where('slug', 'belajar-html-dari-nol')->firstOrFail();
        $lesson = $course->lessons()->where('lessons.slug', 'web-dan-html')->firstOrFail();
        $old = file_get_contents(base_path('tests/Fixtures/html-lesson-before-browser.md'));
        $manifest = json_decode(file_get_contents(database_path('content/html-basics/browser-upgrade.json')), true);
        $this->assertSame($manifest['lessons']['web-dan-html'], hash('sha256', $old));
        $lesson->update(['content' => $old]);
        $custom = $course->lessons()->where('lessons.slug', 'struktur-dokumen')->firstOrFail();
        $custom->update(['content' => '# Materi editor\n\nIsi khusus yang harus dipertahankan.']);
        $course->update(['description' => 'Deskripsi khusus editor.']);
        $this->seed(HtmlBrowserExercisesSeeder::class);
        $this->assertStringContainsString('Coba di web', $lesson->fresh()->content);
        $this->assertSame('# Materi editor\n\nIsi khusus yang harus dipertahankan.', $custom->fresh()->content);
        $this->assertSame('Deskripsi khusus editor.', $course->fresh()->description);
        $firstUpdate = $lesson->fresh()->content;
        $this->seed(HtmlBrowserExercisesSeeder::class);
        $this->assertSame($firstUpdate, $lesson->fresh()->content);
        $this->assertSame(16, $course->lessons()->count());
    }
}
