<?php

namespace App\Enums;

enum AiTask: string
{
    case Lesson = 'lesson';
    case CodeExample = 'code-example';
    case Quiz = 'quiz';
    case Challenge = 'challenge';
    case LessonSummary = 'lesson-summary';
    case LessonQuestion = 'lesson-question';
    case LessonHint = 'lesson-hint';
    case Seo = 'seo';
    case ExplainCode = 'explain-code';
    case ExplainError = 'explain-error';
    case ChallengeHint = 'challenge-hint';
    case CodeReview = 'code-review';

    public function instruction(): string
    {
        return match ($this) {
            self::Lesson => 'Buat materi Markdown untuk pemula dengan tujuan, penjelasan, contoh kecil dan latihan.',
            self::CodeExample => 'Buat satu contoh kode utuh sesuai bahasa. Field code berisi kode polos tanpa pagar Markdown.',
            self::Quiz => 'Buat kuis pilihan ganda berdasarkan materi. Setiap soal harus memiliki tepat satu opsi benar.',
            self::Challenge => 'Buat latihan fungsi JavaScript sinkron solve(...args). Starter code belum menyelesaikan soal. Setiap kasus berisi arguments_json (array argumen JSON), expected_json (nilai hasil JSON) dan is_public. Sertakan contoh publik dan kasus privat.',
            self::LessonSummary => 'Ringkas ide utama berdasarkan materi lesson yang diberikan.',
            self::LessonQuestion => 'Jawab pertanyaan pelajar berdasarkan materi lesson. Gunakan penjelasan sederhana, langkah singkat, lalu satu pertanyaan pemahaman. Jika di luar cakupan lesson, jelaskan batasnya. Jangan menjawab kuis evaluasi atau memberikan kunci jawaban. Tulis teks biasa; token kode pendek boleh memakai backtick.',
            self::LessonHint => 'Bantu pelajar yang tersendat pada latihan lesson. Berikan satu petunjuk konseptual dan satu tindakan kecil berikutnya berdasarkan kesulitan serta kode percobaannya. Hindari solusi lengkap, jawaban akhir, atau kunci evaluasi. Tulis teks biasa; token kode pendek boleh memakai backtick.',
            self::Seo => 'Buat seo_title maksimal 70 karakter dan seo_description maksimal 160 karakter sesuai isi halaman.',
            self::ExplainCode => 'Jelaskan cara kerja kode untuk pemula, langkah demi langkah, dan sebutkan hasilnya jika bisa diturunkan.',
            self::ExplainError => 'Jelaskan kemungkinan penyebab error dan langkah debugging yang bisa dicoba. Tandai dugaan sebagai dugaan.',
            self::ChallengeHint => 'Berikan satu petunjuk konseptual dan satu langkah berikutnya. Hindari kode solusi utuh, jawaban akhir, atau dugaan tentang kasus uji privat.',
            self::CodeReview => 'Tinjau ketepatan dan keterbacaan kode pemula. Berikan temuan dan saran yang konkret.',
        };
    }

    public function schema(): array
    {
        $text = fn (int $max) => ['type' => 'string', 'minLength' => 1, 'maxLength' => $max];
        $list = fn (array $items, int $min, int $max) => ['type' => 'array', 'items' => $items, 'minItems' => $min, 'maxItems' => $max];
        $int = fn (int $min, int $max) => ['type' => 'integer', 'minimum' => $min, 'maximum' => $max];
        $object = fn (array $properties) => ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties)];
        $boolean = ['type' => 'boolean'];

        return $object(match ($this) {
            self::Lesson => ['title' => $text(255), 'summary' => $text(1000), 'content' => $text(16000)],
            self::CodeExample => ['title' => $text(255), 'description' => $text(3000), 'code' => $text(12000)],
            self::Quiz => [
                'title' => $text(255), 'description' => $text(3000), 'pass_percentage' => $int(1, 100),
                'questions' => $list($object([
                    'prompt' => $text(1500), 'points' => $int(1, 100), 'explanation' => $text(1500),
                    'options' => $list($object(['text' => $text(500), 'is_correct' => $boolean]), 2, 6),
                ]), 1, 8),
            ],
            self::Challenge => [
                'title' => $text(255), 'description' => $text(5000), 'starter_code' => $text(12000),
                'difficulty' => ['type' => 'string', 'enum' => ['beginner', 'intermediate', 'advanced']],
                'test_cases' => $list($object([
                    'label' => $text(255), 'arguments_json' => $text(4096), 'expected_json' => $text(4096), 'is_public' => $boolean,
                ]), 2, 8),
            ],
            self::LessonSummary => ['summary' => $text(2500), 'key_points' => $list($text(400), 1, 6)],
            self::LessonQuestion => ['explanation' => $text(2000), 'steps' => $list($text(600), 1, 5), 'check_question' => $text(400)],
            self::LessonHint => ['hint' => $text(800), 'next_step' => $text(600)],
            self::Seo => ['seo_title' => $text(70), 'seo_description' => $text(160)],
            self::ExplainCode => ['summary' => $text(1200), 'steps' => $list($text(800), 1, 8)],
            self::ExplainError => ['explanation' => $text(1500), 'possible_causes' => $list($text(500), 1, 6), 'next_steps' => $list($text(500), 1, 6)],
            self::ChallengeHint => ['hint' => $text(500), 'next_step' => $text(500)],
            self::CodeReview => ['summary' => $text(1500), 'findings' => $list($object([
                'issue' => $text(600), 'suggestion' => $text(900),
            ]), 0, 8)],
        });
    }
}
