<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HtmlIntroductionActivitySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $course = Course::where('slug', 'belajar-html-dari-nol')->lockForUpdate()->firstOrFail();
            $lesson = $course->lessons()->where('lessons.slug', 'web-dan-html')->lockForUpdate()->firstOrFail();
            if ($lesson->activity !== null) {
                $this->command?->info('Aktivitas pengenalan HTML sudah ada; konten dan pengaturan editor dipertahankan.');
                return;
            }
            $lesson->forceFill([
                'title' => 'Pengenalan HTML',
                'content' => "# Pengenalan HTML\n\nHTML memberi struktur dan makna pada halaman web. Browser membaca elemen HTML untuk mengenali judul dan paragraf. CSS mengatur tampilan dan JavaScript menambahkan perilaku.\n\n## Judul utama\n\n```html\n<h1>Hello World!</h1>\n```\n\nTag pembuka h1, isi teks, dan tag penutup membentuk elemen judul. Pada latihan ini, ubah judul menjadi Profil Saya.\n\n## Paragraf\n\n```html\n<p>Aku sedang belajar membuat halaman web.</p>\n```\n\nTambahkan paragraf perkenalan setelah judul, sedikitnya 10 karakter. Jalankan hasilnya dan periksa kode untuk menyelesaikan aktivitas.\n",
                'activity' => require database_path('content/html-basics/introduction-activity.php'),
            ])->save();
            $course->update(['sequential_learning' => true]);
            $this->command?->info('Pengenalan HTML interaktif dipasang. ID, URL, dan progres lama dipertahankan; kelas memakai urutan bertahap.');
        });
    }
}
