<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\ProgrammingLanguage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HtmlFoundationsSeeder extends Seeder
{
    public function run(): void
    {
        $directory = database_path('content/html-basics');
        $definition = require $directory.'/course.php';

        DB::transaction(function () use ($definition, $directory) {
            // Existing content belongs to its editors; reruns never replace their changes.
            if (Course::where('slug', $definition['slug'])->exists()) {
                $this->command?->info('Kelas HTML sudah tersedia; konten yang ada dipertahankan.');
                return;
            }

            $category = Category::firstOrCreate(['slug' => 'web-development'], ['name' => 'Web Development']);
            $language = ProgrammingLanguage::where('slug', 'html')->orWhere('name', 'HTML')->first()
                ?? ProgrammingLanguage::create(['slug' => 'html', 'name' => 'HTML']);
            $course = $category->courses()->create([
                'title' => $definition['title'], 'slug' => $definition['slug'],
                'description' => str_replace('\\n', "\n", $definition['description']), 'difficulty' => 'beginner',
                'seo_title' => $definition['seo_title'], 'seo_description' => $definition['seo_description'],
            ]);
            $course->languages()->attach($language);
            $now = now();

            foreach ($definition['chapters'] as $chapterPosition => $chapterData) {
                $chapter = $course->chapters()->create([
                    'title' => $chapterData['title'], 'slug' => $chapterData['slug'], 'position' => $chapterPosition + 1,
                ]);
                foreach ($chapterData['lessons'] as $lessonPosition => $lessonData) {
                    $path = $directory.'/'.$lessonData['slug'].'.md';
                    $content = is_file($path) ? file_get_contents($path) : false;
                    if ($content === false || trim($content) === '') {
                        throw new RuntimeException('Materi tidak tersedia: '.$lessonData['slug']);
                    }
                    $lesson = $chapter->lessons()->create([
                        'title' => $lessonData['title'], 'slug' => $lessonData['slug'],
                        'content' => $content, 'position' => $lessonPosition + 1,
                    ]);
                    // Code is part of the lesson Markdown, so the reader displays it once.
                    $lesson->forceFill(['status' => 'published', 'published_at' => $now])->save();
                }
                $chapter->forceFill(['slug_locked_at' => $now])->save();
            }
            $course->forceFill(['status' => 'published', 'published_at' => $now])->save();
            // Retire only the unmodified sample supplied by DemoShowcaseSeeder.
            // Keep its lessons, enrollment records, and timestamps for existing students.
            Course::where('slug', 'demo-uas-html')->where('title', 'Demo UAS: Dasar HTML')
                ->where('description', 'Pelajari struktur halaman web dan latihan HTML dasar.')
                ->where('status', 'published')->update(['status' => 'draft']);
            $count = array_sum(array_map(fn ($chapter) => count($chapter['lessons']), $definition['chapters']));
            $this->command?->info('Kelas HTML diterbitkan: '.count($definition['chapters']).' bab dan '.$count.' lesson.');
        }, attempts: 3);
    }
}
