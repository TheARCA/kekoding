<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Chapter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HtmlCurriculumV2Seeder extends Seeder
{
    public function run(): void
    {
        $directory = database_path('content/html-basics');
        $definition = require $directory.'/course.php';
        $baseline = json_decode(file_get_contents($directory.'/curriculum-upgrade-v2.json'), true, flags: JSON_THROW_ON_ERROR);
        $browser = json_decode(file_get_contents($directory.'/browser-upgrade.json'), true, flags: JSON_THROW_ON_ERROR);
        $source = [];
        foreach ($definition['chapters'] as $chapter) {
            foreach ($chapter['lessons'] as $lesson) {
                $file = $directory.'/'.$lesson['slug'].'.md';
                if (!is_file($file) || trim($source[$lesson['slug']] = file_get_contents($file)) === '') {
                    throw new RuntimeException('Materi tidak tersedia: '.$lesson['slug']);
                }
            }
        }

        $result = DB::transaction(function () use ($definition, $baseline, $browser, $source) {
            $course = Course::where('slug', $definition['slug'])->lockForUpdate()->first();
            if (!$course) {
                return 'Kelas belum tersedia; jalankan HtmlFoundationsSeeder terlebih dahulu.';
            }
            $chapters = $course->chapters()->lockForUpdate()->get()->keyBy('slug');
            $newSlugs = array_diff(array_keys($source), array_keys($baseline['lessons']));
            $allPresent = true;
            foreach ($definition['chapters'] as $chapterData) {
                $chapter = $chapters->get($chapterData['slug']);
                if (!$chapter) {
                    throw new RuntimeException('Bab asal tidak ditemukan; kurikulum tidak diubah: '.$chapterData['slug']);
                }
                foreach ($chapterData['lessons'] as $lessonData) {
                    $exists = $chapter->lessons()->where('slug', $lessonData['slug'])->exists();
                    if (isset($baseline['lessons'][$lessonData['slug']]) && !$exists) {
                        throw new RuntimeException('Lesson asal sudah dipindah atau dihapus; kurikulum tidak diubah: '.$lessonData['slug']);
                    }
                    if (in_array($lessonData['slug'], $newSlugs, true) && !$exists) {
                        $allPresent = false;
                    }
                }
            }
            // Completed installs belong to their editors, including their chosen ordering.
            if ($allPresent) {
                foreach ($baseline['course']['chapters'] as $oldChapter) {
                    $this->syncQuizDescription($chapters[$oldChapter['slug']], $oldChapter['title']);
                }
                return 'Kurikulum 16 lesson sudah tersedia; perubahan editor dipertahankan.';
            }

            $oldChapters = collect($baseline['course']['chapters'])->keyBy('slug');
            $created = 0;
            $updated = 0;
            $edited = 0;
            foreach ($definition['chapters'] as $chapterData) {
                $chapter = $chapters[$chapterData['slug']];
                $old = $oldChapters[$chapterData['slug']];
                if ($chapter->title === $old['title']) {
                    $chapter->update(['title' => $chapterData['title']]);
                }
                $this->syncQuizDescription($chapter, $old['title']);
                $lessons = $chapter->lessons()->lockForUpdate()->get()->keyBy('slug');
                $oldLessons = collect($old['lessons'])->keyBy('slug');
                foreach ($chapterData['lessons'] as $position => $lessonData) {
                    $slug = $lessonData['slug'];
                    $lesson = $lessons->get($slug);
                    if (!$lesson) {
                        $lesson = $chapter->lessons()->create([
                            'title' => $lessonData['title'], 'slug' => $slug,
                            'content' => $source[$slug], 'position' => $position + 1,
                        ]);
                        $lesson->forceFill(['status' => 'published', 'published_at' => now()])->save();
                        $created++;
                        continue;
                    }
                    $changes = ['position' => $position + 1];
                    if (isset($oldLessons[$slug]) && $lesson->title === $oldLessons[$slug]['title']) {
                        $changes['title'] = $lessonData['title'];
                    }
                    if ($lesson->content !== $source[$slug]) {
                        if (in_array(hash('sha256', $lesson->content), array_filter([$baseline['lessons'][$slug] ?? null, $browser['lessons'][$slug] ?? null]), true)) {
                            $changes['content'] = $source[$slug];
                            $updated++;
                        } else {
                            $edited++;
                        }
                    }
                    $lesson->update($changes);
                }
                // Additional lessons are kept after the core sequence in their existing order.
                $defined = array_column($chapterData['lessons'], 'slug');
                $extraPosition = count($defined);
                foreach ($lessons as $slug => $lesson) {
                    if (!in_array($slug, $defined, true)) {
                        $lesson->update(['position' => ++$extraPosition]);
                    }
                }
            }
            $description = str_replace('\\n', "\n", $baseline['course']['description']);
            if ($course->description === $description || hash('sha256', $course->description) === $browser['course_description_sha256']) {
                $course->description = str_replace('\\n', "\n", $definition['description']);
            }
            if ($course->seo_description === $baseline['course']['seo_description']) {
                $course->seo_description = $definition['seo_description'];
            }
            $course->save();

            return "Kurikulum disusun ulang: {$created} lesson baru, {$updated} materi diperbarui, {$edited} suntingan editor dipertahankan.";
        }, attempts: 3);
        $this->command?->info($result);
    }

    private function syncQuizDescription(Chapter $chapter, string $oldTitle): void
    {
        $old = 'Uji pemahamanmu setelah mempelajari bab '.$oldTitle.'. Pilih satu jawaban untuk setiap soal.';
        $new = 'Uji pemahamanmu setelah mempelajari bab '.$chapter->title.'. Pilih satu jawaban untuk setiap soal.';
        if ($old !== $new) {
            $chapter->quizzes()->where('quizzes.description', $old)->update(['description' => $new]);
        }
    }
}
