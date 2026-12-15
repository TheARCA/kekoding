<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LearningDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            DB::table('categories')->upsert([[
                'name' => 'Web Development',
                'slug' => 'web-development',
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['slug'], ['slug']);

            $categoryId = DB::table('categories')->where('slug', 'web-development')->value('id');

            DB::table('courses')->upsert([[
                'category_id' => $categoryId,
                'title' => 'Dasar HTML',
                'slug' => 'dasar-html',
                'description' => 'Pelajari struktur dasar halaman web dengan HTML.',
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['slug'], ['slug']);

            $courseId = DB::table('courses')->where('slug', 'dasar-html')->value('id');

            DB::table('chapters')->upsert([[
                'course_id' => $courseId,
                'title' => 'Pengenalan',
                'slug' => 'pengenalan',
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['course_id', 'slug'], ['slug']);

            $chapterId = DB::table('chapters')->where('course_id', $courseId)->where('slug', 'pengenalan')->value('id');

            DB::table('lessons')->upsert([[
                'chapter_id' => $chapterId,
                'title' => 'Struktur HTML',
                'slug' => 'struktur-html',
                'content' => 'Dokumen HTML terdiri dari `<head>` untuk metadata dan `<body>` untuk isi halaman.',
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['chapter_id', 'slug'], ['slug']);
        });
    }
}
