<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ContentSnapshot extends Command
{
    protected $signature = 'app:content-snapshot {file : Path JSON privat} {--import : Impor hanya ke tabel konten kosong}';
    protected $description = 'Ekspor/impor konten kelas tanpa akun, token, atau progres pengguna';

    public const TABLES = ['categories', 'programming_languages', 'courses', 'course_languages', 'course_prerequisites',
        'chapters', 'lessons', 'lesson_activity_releases', 'code_examples', 'media_assets', 'attachments',
        'quizzes', 'quiz_questions', 'quiz_options'];

    public function handle(): int
    {
        $path = $this->argument('file');
        if ($this->option('import')) {
            $snapshot = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (($snapshot['format'] ?? null) !== 'kekoding-content-v1' || array_keys($snapshot['tables'] ?? []) !== self::TABLES) {
                $this->error('Format snapshot tidak sesuai.');
                return self::FAILURE;
            }
            DB::transaction(function () use ($snapshot) {
                foreach (self::TABLES as $table) {
                    if (DB::table($table)->exists()) throw new \RuntimeException('Impor dibatalkan: tabel konten harus kosong. Jangan menimpa data yang ada.');
                }
                foreach ($snapshot['tables'] as $table => $rows) {
                    // Per-row inserts handle differences between nullable column sets and database parameter limits.
                    foreach ($rows as $row) DB::table($table)->insert($row);
                }
            });
            $this->info('Konten diimpor. Akun dan progres tidak disertakan.');
        } else {
            if (file_exists($path)) {
                $this->error('File sudah ada. Gunakan nama snapshot baru.');
                return self::FAILURE;
            }
            $tables = DB::transaction(function () {
                $result = [];
                foreach (self::TABLES as $table) $result[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
                return $result;
            });
            $bytes = file_put_contents($path, json_encode(['format' => 'kekoding-content-v1', 'exported_at' => now()->toIso8601String(), 'tables' => $tables], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
            if ($bytes === false) throw new \RuntimeException('Snapshot gagal ditulis.');
            @chmod($path, 0600);
            $this->info('Snapshot konten dibuat tanpa akun, secret, atau progres pengguna.');
        }
        return self::SUCCESS;
    }
}
