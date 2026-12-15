<?php

namespace Database\Seeders;

use App\Enums\ReferenceType;
use App\Models\Category;
use App\Models\CodingChallenge;
use App\Models\LearningReferenceEntry;
use App\Models\ProgrammingLanguage;
use App\Models\Roadmap;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $category = Category::firstOrCreate(['slug' => 'demo-uas-web'], ['name' => 'Demo UAS Web']);
            $html = ProgrammingLanguage::where('slug', 'html')->orWhere('name', 'HTML')->first()
                ?? ProgrammingLanguage::create(['slug' => 'html', 'name' => 'HTML']);
            $course = $category->courses()->firstOrNew(['slug' => 'demo-uas-html'], [
                'title' => 'Demo UAS: Dasar HTML', 'description' => 'Pelajari struktur halaman web dan latihan HTML dasar.',
            ]);
            if (!$course->exists) {
                $course->forceFill(['status' => 'published', 'published_at' => now()])->save();
                $course->languages()->attach($html);
            }

            $chapter = $course->chapters()->firstOrCreate(['slug' => 'pengenalan'], ['title' => 'Pengenalan HTML', 'position' => 1]);
            $lesson = $chapter->lessons()->firstOrNew(['slug' => 'struktur-html'], [
                'title' => 'Struktur HTML', 'content' => "# Struktur HTML\n\n`<head>` memuat metadata. `<body>` memuat isi halaman.",
                'position' => 1,
            ]);
            $links = $chapter->lessons()->firstOrNew(['slug' => 'tautan-html'], [
                'title' => 'Tautan HTML', 'content' => "# Tautan HTML\n\nGunakan `<a href=\"/\">Beranda</a>` untuk membuka halaman lain.",
                'position' => 2,
            ]);
            foreach ([$lesson, $links] as $entry) {
                if (!$entry->exists) {
                    $entry->forceFill(['status' => 'published', 'published_at' => now()])->save();
                    if ($chapter->slug_locked_at === null) {
                        $chapter->forceFill(['slug_locked_at' => $entry->published_at])->save();
                    }
                }
            }

            $lesson->codeExamples()->firstOrCreate(['title' => 'Paragraf HTML'], [
                'programming_language_id' => $html->id, 'code' => '<p>Halo, Kekoding!</p>', 'position' => 1,
            ]);
            $quiz = $lesson->quizzes()->firstOrNew(['title' => 'Kuis Struktur HTML']);
            if (!$quiz->exists) {
                $quiz->save();
                $question = $quiz->questions()->create([
                    'prompt' => 'Elemen apa yang memuat isi halaman?', 'explanation' => 'Isi halaman berada di dalam body.',
                ]);
                $question->options()->createMany([
                    ['text' => 'body', 'is_correct' => true, 'position' => 1],
                    ['text' => 'head', 'is_correct' => false, 'position' => 2],
                ]);
                $quiz->forceFill(['status' => 'published'])->save();
            }

            $this->seedChallenge($category->id);
            $this->seedReferences();
            $roadmap = Roadmap::firstOrNew(['slug' => 'demo-uas-frontend'], ['title' => 'Demo UAS Frontend']);
            if (!$roadmap->exists) {
                $roadmap->save();
                $roadmap->steps()->createMany([
                    ['title' => 'Pelajari HTML', 'course_id' => $course->id, 'position' => 1],
                    ['title' => 'Lanjutkan ke CSS', 'position' => 2],
                ]);
                $roadmap->forceFill(['status' => 'published', 'published_at' => now()])->save();
            }
        }, attempts: 3);
    }

    private function seedChallenge(int $categoryId): void
    {
        $challenge = CodingChallenge::firstOrNew(['slug' => 'demo-uas-jumlah'], [
            'category_id' => $categoryId, 'title' => 'Demo UAS: Jumlah Dua Bilangan',
            'description' => 'Kembalikan jumlah a dan b.', 'starter_code' => "function solve(a, b) {\n}\n",
        ]);
        if ($challenge->exists) {
            return;
        }

        $challenge->save();
        $challenge->testCases()->createMany([
            ['label' => 'Bilangan positif', 'arguments' => [2, 3], 'expected' => 5, 'is_public' => true, 'position' => 1],
            ['label' => 'Bilangan negatif', 'arguments' => [-4, 1], 'expected' => -3, 'is_public' => false, 'position' => 2],
        ]);
        $challenge->forceFill(['status' => 'published', 'published_at' => now()])->save();
    }

    private function seedReferences(): void
    {
        $entries = [
            [ReferenceType::Resource, ['title' => 'Spesifikasi HTML', 'url' => 'https://html.spec.whatwg.org/']],
            [ReferenceType::Cheatsheet, ['title' => 'Tag HTML Dasar', 'content' => "- `<p>` untuk paragraf\n- `<a>` untuk tautan"]],
            [ReferenceType::Glossary, ['title' => 'HTML', 'content' => 'Bahasa markup untuk menyusun dokumen web.']],
        ];
        foreach ($entries as [$type, $data]) {
            $entry = LearningReferenceEntry::ofType($type)->firstOrNew(['slug' => 'demo-uas-html'], $data);
            if (!$entry->exists) {
                $entry->forceFill(['type' => $type, 'status' => 'published', 'published_at' => now()])->save();
            }
        }
    }
}
