# ERD Backend Kekoding

Skema ini mengikuti migration Laravel sampai Phase 10. MySQL menjadi database aplikasi. SQLite dipakai untuk menjalankan tes lokal dengan cepat. [Migration Laravel](../backend/database/migrations)

## Akun, Katalog, dan Media

```mermaid
erDiagram
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : authenticates_with
    CATEGORIES ||--o{ COURSES : groups
    COURSES ||--o{ CHAPTERS : contains
    CHAPTERS ||--o{ LESSONS : contains
    COURSES ||--o{ COURSE_LANGUAGES : uses
    PROGRAMMING_LANGUAGES ||--o{ COURSE_LANGUAGES : classifies
    COURSES ||--o{ COURSE_PREREQUISITES : requires
    COURSES ||--o{ COURSE_PREREQUISITES : is_required_by
    LESSONS ||--o{ CODE_EXAMPLES : demonstrates
    PROGRAMMING_LANGUAGES ||--o{ CODE_EXAMPLES : labels
    LESSONS ||--o{ ATTACHMENTS : includes
    MEDIA_ASSETS ||--o{ ATTACHMENTS : reused_by
```

| Tabel | Identitas, relasi, dan aturan |
| --- | --- |
| `users` | `id`, email unik, hash password, `role`, dan `status`. Peran `student` dan `admin`, status `active` dan `suspended`. |
| `role_permissions` | Kunci gabungan `role` dan `permission`. `accounts.manage` merupakan izin tetap admin yang diperiksa di kode. |
| `personal_access_tokens` | Relasi polimorfik `tokenable_type` dan `tokenable_id`. Simpan hash token unik dan `expires_at`. |
| `password_reset_tokens` | Email menjadi kunci. Simpan hash token dan waktu pembuatan. |
| `categories`, `programming_languages` | Slug unik di tiap tabel. Nama bahasa juga unik. |
| `courses` | `category_id`, slug unik, difficulty, status, tanggal publikasi pertama, metadata SEO, dan `sequential_learning` (default false). |
| `chapters` | `course_id`, `position`, dan `slug_locked_at`. Slug unik per course. |
| `lessons` | `chapter_id`, `position`, Markdown, JSON `activity`/`activity_draft`, `activity_revision`, tanggal publikasi, dan metadata SEO. Slug unik per chapter. |
| `course_languages`, `course_prerequisites` | Kunci gabungan untuk relasi banyak-ke-banyak. Kedua FK prasyarat merujuk ke `courses`. API mencegah prasyarat berputar. |
| `code_examples` | `lesson_id`, `programming_language_id`, source code, dan `position`. |
| `media_assets` | Kombinasi `disk` dan `path` unik. Simpan metadata file, dimensi, teks alternatif, dan status penghapusan. |
| `attachments` | `lesson_id`, `media_asset_id`, dan label per lesson. Satu file dapat dipakai di beberapa lesson. |

## Aktivitas Student dan Roadmap

```mermaid
erDiagram
    USERS ||--o{ ENROLLMENTS : joins
    COURSES ||--o{ ENROLLMENTS : receives
    LESSONS |o--o{ ENROLLMENTS : last_visited
    ENROLLMENTS ||--o{ LESSON_COMPLETIONS : records
    LESSONS ||--o{ LESSON_COMPLETIONS : completed_in
    ENROLLMENTS ||--o{ LEARNING_ACTIVITIES : records
    LESSONS |o--o{ LEARNING_ACTIVITIES : concerns
    USERS ||--o{ LESSON_ACTIVITY_PROGRESS : completes_steps
    LESSONS ||--o{ LESSON_ACTIVITY_PROGRESS : tracks
    LESSONS ||--o{ LESSON_ACTIVITY_RELEASES : publishes
    USERS ||--o{ BOOKMARKS : saves
    COURSES |o--o{ BOOKMARKS : target
    LESSONS |o--o{ BOOKMARKS : target
    USERS ||--o{ LESSON_NOTES : writes
    LESSONS ||--o{ LESSON_NOTES : annotated_in
    ROADMAPS ||--o{ ROADMAP_STEPS : contains
    COURSES |o--o{ ROADMAP_STEPS : recommended_in
    USERS ||--o{ ROADMAP_STEP_COMPLETIONS : completes
    ROADMAP_STEPS ||--o{ ROADMAP_STEP_COMPLETIONS : completed_in
```

| Tabel | Identitas, relasi, dan aturan |
| --- | --- |
| `enrollments` | Satu baris per pasangan `user_id` dan `course_id`. `last_lesson_id` opsional dan menjadi `NULL` jika lesson dihapus. |
| `lesson_completions` | Unik per `enrollment_id` dan `lesson_id`. API memverifikasi bahwa lesson berada di course yang diikuti. |
| `lesson_activity_releases` | `lesson_id`, `version` unik per lesson, `previous_version`, snapshot JSON `definition`, dan `retained_step_ids`. Arsip publikasi untuk retensi progres. Migration 45. |
| `lesson_activity_progress` | `user_id`, `lesson_id`, `version`, dan JSON ID langkah selesai. Unik per user/lesson/version; cascade saat pemilik atau lesson dihapus. Migration 44. |
| `learning_activities` | `enrollment_id`, `lesson_id` opsional, jenis aktivitas, dan waktu. |
| `bookmarks` | `user_id` dan target course atau lesson. API memilih tepat satu target dan database membatasi duplikasi per target. |
| `lesson_notes` | Dimiliki akun, terkait lesson, dan menyimpan judul serta isi catatan. |
| `roadmaps`, `roadmap_steps` | Roadmap memiliki slug unik dan kumpulan langkah berurutan. Relasi langkah ke course bersifat opsional. |
| `roadmap_step_completions` | Unik per pengguna dan langkah. Penghapusan step yang masih punya progres dibatasi oleh FK. |
| `learning_references` | Resource, cheatsheet, dan glossary menyimpan slug unik per `type`, isi atau URL, status, dan metadata SEO. |

## Kuis, Challenge, dan Playground

```mermaid
erDiagram
    LESSONS ||--o{ QUIZZES : offers
    QUIZZES ||--o{ QUIZ_QUESTIONS : contains
    QUIZ_QUESTIONS ||--o{ QUIZ_OPTIONS : offers
    QUIZZES ||--o{ QUIZ_ATTEMPTS : grades
    USERS ||--o{ QUIZ_ATTEMPTS : submits
    CATEGORIES ||--o{ CODING_CHALLENGES : groups
    CODING_CHALLENGES ||--o{ CHALLENGE_TEST_CASES : tests
    CODING_CHALLENGES ||--o{ CODING_SUBMISSIONS : grades
    USERS ||--o{ CODING_SUBMISSIONS : submits
    USERS ||--o{ PLAYGROUNDS : owns
```

| Tabel | Identitas, relasi, dan aturan |
| --- | --- |
| `quizzes`, `quiz_questions`, `quiz_options` | Kuis terkait lesson. Soal punya bobot dan urutan. Opsi memakai `question_id` dan penanda jawaban benar. |
| `quiz_attempts` | Referensi `quiz_id` dan `user_id`, skor, persentase, status lulus, dan salinan hasil review pada saat penilaian. |
| `coding_challenges` | `category_id`, slug unik, starter code JavaScript, difficulty, publikasi, dan metadata SEO. |
| `challenge_test_cases` | `challenge_id`, argumen dan hasil yang disimpan sebagai JSON, serta penanda `is_public`. |
| `coding_submissions` | `challenge_id` dan `user_id`, source code, hasil, jumlah kasus lulus, dan rincian kasus publik. |
| `playgrounds` | `user_id`, judul, serta source HTML, CSS, dan JavaScript. |

## AI dan Administrasi

```mermaid
erDiagram
    USERS |o--o{ AI_DRAFTS : creates
    USERS |o--o{ AI_DRAFTS : reviews
    PROGRAMMING_LANGUAGES |o--o{ AI_DRAFTS : provides_language
    USERS |o--o{ AI_USAGE_LOGS : requests
    USERS |o--o{ ADMIN_ACTIVITY_LOGS : performs
```

| Tabel | Identitas, relasi, dan aturan |
| --- | --- |
| `ai_drafts` | Status `pending`, `approved`, atau `rejected`, hasil JSON, `created_by`, `reviewed_by`, dan `language_id` opsional. `target_type` dan `target_id` menyimpan referensi logis ke chapter, lesson, course, atau kategori. |
| `ai_usage_logs` | `user_id` opsional, jenis tugas, provider, model, status, durasi, dan metadata token. |
| `admin_activity_logs` | `actor_id` opsional, nama aksi, metode, status HTTP, target JSON, dan waktu. |
| `site_settings` | Konfigurasi situs pada ID 1. |

Tabel infrastruktur Laravel mencakup `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `migrations`. Relasi Sanctum bersifat polimorfik. Foreign key yang membatasi penghapusan melindungi konten terkait dan aktivitas belajar. Untuk demo UAS, contoh relasi ORM yang bisa dijelaskan mencakup kategori–course, course–chapter, chapter–lesson, lesson–lampiran, dan lampiran–media.


## Tambahan skema rilis 8 Desember 2026

Migration 46 menambahkan `media_assets.upload_id` UUID unik nullable untuk retry upload tanpa file ganda. Migration 47 menambahkan `ai_drafts.applied_at`, `applied_type`, dan `applied_id`; penerapan draf AI yang disetujui dikunci dalam transaksi dan tidak membuat konten ganda saat dicoba ulang. Kedua referensi applied bersifat logis; konten tetap mengikuti relasi lesson–chapter dan quiz–lesson yang ada.


Migration 48 menambahkan `login_otp_challenges`: relasi satu user ke maksimal satu challenge aktif/terakhir (`user_id` unik, cascade delete). Challenge/hash OTP, binding sesi, fingerprint password/email, attempts, send_count, expires_at dan resend_at bersifat privat. Tabel ini tidak masuk snapshot konten atau ekspor Postman.


Migration 49 menambahkan users.first_login_without_otp (default false, internal) serta first_login_at. Eligibility hanya diaktifkan saat pendaftaran baru/CLI admin, diperiksa setelah email terverifikasi dan dikonsumsi saat sesi/token pertama dibuat. email_verification_requests menyimpan beberapa token pending per user dengan hash unik, expiry dan cascade delete; token tersebut hanya untuk status/resend. Tidak ada akses login yang diberikan oleh token pending.
