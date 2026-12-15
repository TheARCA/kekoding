<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HtmlInteractiveCourseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $course = Course::where('slug', 'belajar-html-dari-nol')->lockForUpdate()->firstOrFail();
            $definitions = require database_path('content/html-basics/interactive-course.php');
            $lessons = $course->lessons()->lockForUpdate()->get()->keyBy('slug');
            foreach ($definitions as $slug => $definition) {
                if (!$lessons->has($slug)) {
                    throw new \RuntimeException('Lesson tidak tersedia: '.$slug.'. Jalankan HtmlCurriculumV2Seeder jika instalasi masih memakai kurikulum lama.');
                }
            }
            $added = 0;
            foreach ($definitions as $slug => $definition) {
                unset($definition['_solution']);
                $lesson = $lessons[$slug];
                if ($lesson->activity === null) {
                    $lesson->forceFill(['activity' => $definition, ...($slug === 'web-dan-html' ? ['title' => 'Pengenalan HTML'] : [])])->save();
                    $added++;
                } elseif ($slug === 'web-dan-html' && $lesson->activity['version'] === 'html-intro-v1') {
                    // Add presentation metadata to the pilot without changing its graded steps or version.
                    $lesson->forceFill(['activity' => [...$definition, ...$lesson->activity]])->save();
                }
            }
            if ($course->title === 'Dasar HTML: Bangun Halaman Web Pertamamu') {
                $course->update(['title' => 'Pengenalan HTML', 'seo_title' => 'Pengenalan HTML Interaktif | Kekoding']);
            }
            if ($added > 0) {
                $course->update(['sequential_learning' => true, 'description' => str_replace(
                    'Mulai dari mengenal editor web, memahami elemen dan atribut, lalu menyusun halaman HTML yang utuh.',
                    'Kenali HTML langkah demi langkah melalui pertanyaan singkat, latihan kode, dan feedback langsung.',
                    $course->description,
                )]);
            }
            $this->command?->info($added.' lesson mendapat aktivitas baru. Kelas Pengenalan HTML memiliki 16 lesson interaktif; aktivitas hasil edit dan progres lama dipertahankan.');
        });
    }
}
