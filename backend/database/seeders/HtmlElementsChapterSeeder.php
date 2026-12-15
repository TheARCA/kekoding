<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Services\ActivityAuthoring;
use App\Services\ActivitySchema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Explicit opt-in chapter installation. Reruns preserve content already owned by Studio. */
class HtmlElementsChapterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $source = require database_path('content/html-basics/kekoding-original.php');
            $course = Course::where('slug','belajar-html-dari-nol')->lockForUpdate()->firstOrFail();
            $chapter = $course->chapters()->firstOrCreate(['slug'=>'elemen-dan-struktur'], ['title'=>'Elemen dan Struktur','position'=>1]);
            $definitions = [
                'pengenalan-html'=>['title'=>'Pengenalan HTML','activity'=>require database_path('content/html-basics/kekoding-introduction.php')],
                'dokumen-dan-navigasi'=>['title'=>'Dokumen dan Navigasi','activity'=>$source['document']],
                'proyek-jurnal-belajar'=>['title'=>'Proyek Mini: Jurnal Belajarku','activity'=>$source['project']],
            ];
            $author = app(ActivityAuthoring::class);
            $schema = app(ActivitySchema::class);
            $installed = false;
            foreach ($definitions as $slug=>$definition) {
                $lesson = $chapter->lessons()->where('slug',$slug)->lockForUpdate()->first();
                $created = !$lesson;
                if (!$lesson) {
                    if ($course->lessons()->where('lessons.slug',$slug)->exists()) throw new RuntimeException('Lesson slug is owned by another chapter: '.$slug);
                    $lesson = $chapter->lessons()->create(['slug'=>$slug,'title'=>$definition['title'],'content'=>'','position'=>array_search($slug,array_keys($definitions),true)+1]);
                    $lesson->refresh();
                }
                if ($lesson->activity_draft !== null) throw new RuntimeException('Review existing Studio draft: '.$slug);
                if ($created || $lesson->activity === null) {
                    $installed = true;
                    $draft = $author->save($lesson,$lesson->activity_revision,$definition['activity']);
                    $lesson = $author->publish($draft,$draft->activity_revision);
                } elseif ($slug === 'pengenalan-html') {
                    $previous = $schema->editable($lesson->activity);
                    $existing = array_column($previous['steps'],'id');
                    $additions = array_values(array_filter($source['elements'],fn ($step)=>!in_array($step['id'],$existing,true)));
                    if ($additions) {
                        $installed = true;
                        if ($existing !== ['first-page-title','html-anatomy','page-body','html-structure']) throw new RuntimeException('Review custom introduction before adding curriculum.');
                        $next = [...$previous,'summary'=>$definition['activity']['summary'],'steps'=>[...$previous['steps'],...$additions]];
                        if ($schema->retained($previous,$next) !== $existing) throw new RuntimeException('Existing progress must be retained.');
                        $draft = $author->save($lesson,$lesson->activity_revision,$next);
                        $lesson = $author->publish($draft,$draft->activity_revision);
                    }
                }
                if ($created) $lesson->forceFill(['status'=>'published','published_at'=>now()])->save();
                if (isset($source['quizzes'][$slug])) {
                    $quizData = $source['quizzes'][$slug];
                    // Never overwrite an existing evaluation or invalidate its attempts.
                    if (!$lesson->quizzes()->exists()) {
                        $quiz = $lesson->quizzes()->create(['title'=>$quizData['title'],'description'=>$quizData['description'],'pass_percentage'=>$quizData['pass_percentage'],'position'=>1]);
                        foreach ($quizData['questions'] as $index=>$data) {
                            $question = $quiz->questions()->create(['prompt'=>$data['prompt'],'explanation'=>$data['explanation'],'points'=>1,'position'=>$index+1]);
                            foreach ($data['options'] as $position=>$text) $question->options()->create(['text'=>$text,'is_correct'=>$position===$data['correct'],'position'=>$position+1]);
                        }
                        $quiz->forceFill(['status'=>'published'])->save();
                    }
                }
            }
            $course->update(['sequential_learning'=>true, ...($installed ? ['description'=>'Pelajari HTML dari elemen dan atribut hingga dokumen serta tautan. Tulis kode, uji pemahaman melalui kuis, lalu buat jurnal belajar pribadimu.'] : [])]);
            $this->command?->info('Bab Elemen dan Struktur tersedia: 3 lesson, 2 kuis, dan proyek jurnal. Konten yang sudah disunting tetap dipertahankan.');
        });
    }
}
