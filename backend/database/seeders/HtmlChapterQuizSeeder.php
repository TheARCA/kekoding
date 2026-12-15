<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HtmlChapterQuizSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = require database_path('content/html-basics/quizzes.php');
        $created = DB::transaction(function () use ($definitions) {
            $course = Course::published()->where('slug', 'belajar-html-dari-nol')->lockForUpdate()->first();
            if (!$course) {
                return 0;
            }
            $count = 0;
            foreach ($definitions as $chapterSlug => $definition) {
                $chapter = $course->chapters()->where('slug', $chapterSlug)->first();
                $lesson = $chapter?->lessons()->published()->where('slug', $definition['lesson'])->lockForUpdate()->first();
                if (!$lesson || $lesson->quizzes()->exists()) {
                    continue; // Keep quizzes already created or edited by an administrator.
                }
                if (count($definition['questions']) !== 5) {
                    throw new RuntimeException('Evaluasi bab harus berisi lima soal.');
                }
                $quiz = $lesson->quizzes()->create([
                    'title' => $definition['title'], 'description' => 'Uji pemahamanmu setelah mempelajari bab '.$chapter->title.'. Pilih satu jawaban untuk setiap soal.',
                    'pass_percentage' => 80, 'position' => 1,
                ]);
                foreach ($definition['questions'] as $index => $data) {
                    if (count($data['options']) !== 4 || !array_key_exists($data['correct'], $data['options'])) {
                        throw new RuntimeException('Pilihan jawaban kuis tidak valid.');
                    }
                    $question = $quiz->questions()->create(['prompt' => $data['prompt'], 'explanation' => $data['explanation'], 'points' => 1, 'position' => $index + 1]);
                    foreach ($data['options'] as $optionIndex => $text) {
                        $question->options()->create(['text' => $text, 'is_correct' => $optionIndex === $data['correct'], 'position' => $optionIndex + 1]);
                    }
                }
                $quiz->forceFill(['status' => 'published'])->save();
                $count++;
            }
            return $count;
        }, attempts: 3);
        $this->command?->info('Kuis evaluasi bab dibuat: '.$created.'. Kuis yang sudah ada dipertahankan.');
    }
}
