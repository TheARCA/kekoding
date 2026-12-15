<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HtmlBrowserExercisesSeeder extends Seeder
{
    public function run(): void
    {
        $directory = database_path('content/html-basics');
        $original = json_decode(file_get_contents($directory.'/browser-upgrade.json'), true, flags: JSON_THROW_ON_ERROR);
        $definition = require $directory.'/course.php';
        $result = DB::transaction(function () use ($directory, $original, $definition) {
            $course = Course::where('slug', $definition['slug'])->lockForUpdate()->first();
            if (!$course) {
                return ['updated' => 0, 'edited' => 0];
            }
            $updated = 0;
            $edited = 0;
            foreach ($course->lessons()->lockForUpdate()->get() as $lesson) {
                if (!isset($original['lessons'][$lesson->slug])) {
                    continue;
                }
                $file = $directory.'/'.$lesson->slug.'.md';
                $content = is_file($file) ? file_get_contents($file) : false;
                if ($content === false || trim($content) === '') {
                    throw new RuntimeException('Materi tidak tersedia: '.$lesson->slug);
                }
                if (hash('sha256', $lesson->content) === hash('sha256', $content)) {
                    continue;
                }
                if (hash('sha256', $lesson->content) === $original['lessons'][$lesson->slug]) {
                    $lesson->update(['content' => $content]);
                    $updated++;
                } else {
                    $edited++;
                }
            }
            if (hash('sha256', $course->description) === $original['course_description_sha256']) {
                $course->update(['description' => str_replace('\\n', "\n", $definition['description'])]);
            }
            return compact('updated', 'edited');
        }, attempts: 3);
        $this->command?->info('Petunjuk browser diperbarui: '.$result['updated'].' lesson; materi yang telah diedit dan dipertahankan: '.$result['edited'].'.');
    }
}
