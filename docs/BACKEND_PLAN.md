# Kekoding — Rencana Backend

## Scope MVP

MVP mencakup satu alur dari pembuatan materi sampai pencatatan progres. Admin membuat kategori, course, chapter, lesson, dan lampiran. Pengunjung membaca materi terbit. Student mengikuti course dan menyelesaikan lesson. Admin dapat meminta draf lesson dari AI, meninjaunya, lalu menyimpan dan memublikasikannya. Materi demo pertama direncanakan untuk HTML, mengikuti prioritas awal di [Project Overview](../PROJECT_OVERVIEW.md).

Pencapaian dan sertifikat masuk fase lanjutan. Modul React mengikuti pengembangan backend secara bertahap. Backend menyediakan data SEO course, lesson, roadmap, dan referensi belajar untuk Front Page.

### Kebutuhan fungsional

- Registrasi student, login, profil, dan logout. Akun admin demo dibuat melalui seeder lokal. Registrasi publik selalu membuat akun student.
- CRUD admin untuk kategori, bahasa pemrograman, course, chapter, lesson, contoh kode, dan lampiran. Chapter, lesson, dan contoh kode dapat diurutkan. Course dan lesson memiliki aksi publikasi dan penarikan publikasi.
- Katalog publik dengan pencarian judul, filter kategori, bahasa pemrograman, dan tingkat kesulitan, serta pagination. Detail course menampilkan prasyarat, chapter dan lesson terbit, serta metadata SEO.
- Student dapat mengikuti course, mencatat kunjungan dan penyelesaian lesson, melanjutkan belajar, menyimpan bookmark, serta mengelola catatan pribadi. Dashboard merangkum progres, statistik, enrollment, dan aktivitas terbaru.
- Admin mengelola kuis pilihan ganda, challenge JavaScript, starter code, dan kasus uji. Student dapat mengirim jawaban, melihat riwayat penilaian, dan menyimpan kode playground pribadi.
- Admin mengelola roadmap, resource, cheatsheet, dan glossary. Student dapat menandai langkah roadmap. Pengunjung dapat mencari konten terbit di beberapa modul melalui pencarian global.
- Upload, daftar, pembaruan metadata, unduh, dan hapus lampiran. Hak unduh mengikuti visibilitas lesson dan course, dengan akses pratinjau untuk admin.
- Modul AI admin menghasilkan draf lesson terstruktur. Admin meninjau dan menyunting hasil sebelum menyimpannya sebagai materi dan memublikasikannya.

### Kebutuhan nonfungsional

- Validasi input menggunakan aturan Laravel. Endpoint privat memeriksa identitas dan hak akses pada backend. Password disimpan dalam bentuk hash, dan logout mencabut token aktif.
- Kredensial database dan penyedia AI disimpan di environment. Token, password, dan kunci API dikecualikan dari log. Batasi permintaan login dan AI dengan rate limit yang bisa dikonfigurasi.
- Daftar publik dipaginasi. Query yang mengambil relasi memakai eager loading sesuai kebutuhan untuk menjaga jumlah query. Slug, foreign key, dan kombinasi unik diberi indeks sesuai pola akses.
- Respons JSON mengikuti kontrak di bawah. Postman Collection menyimpan contoh permintaan dan respons untuk pengujian dan demo UAS.

## Proses Bisnis dan User Flow

| Peran | Alur | Hasil |
| --- | --- | --- |
| Guest | Buka katalog → cari atau filter → pilih course → pilih lesson terbit | Materi dan lampiran terbit dapat dibaca. |
| Student | Daftar atau login → buka course terbit → ikut course → baca lesson → tandai selesai | Pendaftaran dan penyelesaian tersimpan. Student melihat progresnya sendiri. |
| Admin | Login → buat kategori, course, chapter, dan lesson → unggah lampiran → terbitkan lesson dan course | Materi tampil di katalog publik saat course dan lesson sama-sama terbit. |
| Admin dengan AI | Pilih chapter → minta draf berdasarkan topik → tinjau dan edit → simpan lesson draf → terbitkan | Publikasi berlangsung melalui aksi admin. |

### Hak akses

| Aksi | Guest | Student | Admin |
| --- | :---: | :---: | :---: |
| Lihat dan unduh materi terbit | Ya | Ya | Ya |
| Akses profil sendiri dan logout | — | Ya | Ya |
| Ikut course dan ubah progres sendiri | — | Ya | — |
| Kelola kategori, course, chapter, lesson, dan lampiran | — | — | Ya |
| Pratinjau draf, publikasi, dan penarikan publikasi | — | — | Ya |
| Buat draf lesson melalui AI | — | — | Ya |

Sanctum menangani autentikasi. Middleware dan policy Laravel memeriksa peran, kepemilikan progres, dan akses materi. Student hanya dapat ikut course terbit dan menandai lesson terbit pada course yang diikutinya. Saat publikasi course ditarik, akses publik ditutup dan data progres tersimpan. Progres dihitung dari lesson yang sedang terbit. Course tanpa lesson terbit memiliki progres 0%.

## ERD dan Relasi Eloquent

[ERD final](ERD.md) memuat skema lengkap setelah implementasi dan verifikasi Phase 10.

```mermaid
erDiagram
    USERS ||--o{ ENROLLMENTS : follows
    CATEGORIES ||--o{ COURSES : groups
    COURSES ||--o{ COURSE_LANGUAGES : uses
    PROGRAMMING_LANGUAGES ||--o{ COURSE_LANGUAGES : classifies
    COURSES ||--o{ COURSE_PREREQUISITES : requires
    COURSES ||--o{ COURSE_PREREQUISITES : prerequisite_for
    COURSES ||--o{ CHAPTERS : contains
    CHAPTERS ||--o{ LESSONS : contains
    LESSONS ||--o{ ATTACHMENTS : includes
    MEDIA_ASSETS ||--o{ ATTACHMENTS : reused_by
    LESSONS ||--o{ CODE_EXAMPLES : demonstrates
    PROGRAMMING_LANGUAGES ||--o{ CODE_EXAMPLES : labels
    COURSES ||--o{ ENROLLMENTS : receives
    ENROLLMENTS ||--o{ LESSON_COMPLETIONS : records
    LESSONS ||--o{ LESSON_COMPLETIONS : completed_in
    ENROLLMENTS ||--o{ LEARNING_ACTIVITIES : records
    LESSONS |o--o{ LEARNING_ACTIVITIES : concerns
    USERS ||--o{ BOOKMARKS : saves
    COURSES |o--o{ BOOKMARKS : bookmarked_as
    LESSONS |o--o{ BOOKMARKS : bookmarked_as
    USERS ||--o{ LESSON_NOTES : writes
    LESSONS ||--o{ LESSON_NOTES : annotated_in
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
    ROADMAPS ||--o{ ROADMAP_STEPS : contains
    COURSES |o--o{ ROADMAP_STEPS : recommended_in
    ROADMAP_STEPS ||--o{ ROADMAP_STEP_COMPLETIONS : records
    USERS ||--o{ ROADMAP_STEP_COMPLETIONS : completes
```

| Tabel | Kolom utama dan aturan awal |
| --- | --- |
| `users` | `id`, `name`, `email` unik, `password`, `role` (`student` atau `admin`), `status` (`active` atau `suspended`). |
| `role_permissions` | Kombinasi `role` dan `permission` untuk izin yang dapat diatur. |
| `personal_access_tokens` | Token Sanctum dalam bentuk hash, pemilik, waktu terakhir digunakan, dan masa berlaku. |
| `password_reset_tokens` | Email akun, hash token reset, dan waktu penerbitan. |
| `categories` | `id`, `name`, `slug` unik, `description` opsional. |
| `programming_languages` | `id`, `name` unik, `slug` unik, `description` opsional. |
| `courses` | `id`, `category_id`, `title`, `slug` unik, `description`, `difficulty`, `status`, `published_at`, `seo_title` dan `seo_description` opsional. |
| `course_languages` | Kombinasi unik course dan bahasa pemrograman. |
| `course_prerequisites` | Kombinasi unik `course_id` dan `prerequisite_id`, keduanya merujuk ke tabel course. |
| `chapters` | `id`, `course_id`, `title`, `slug`, `position`, `slug_locked_at`. Slug unik per course. |
| `lessons` | `id`, `chapter_id`, `title`, `slug`, `content`, `position`, `status`, `published_at`, `seo_title` dan `seo_description` opsional. Slug unik per chapter. |
| `code_examples` | `id`, `lesson_id`, `programming_language_id`, `title`, `description` opsional, `code`, `position`. |
| `media_assets` | `id`, `label`, `original_name`, `disk`, `path`, `mime_type`, `size_bytes`, `alt_text`, `width`, `height`, dan `purge_pending`. |
| `attachments` | `id`, `lesson_id`, `media_asset_id`, dan `label` khusus lesson. |
| `enrollments` | `id`, `user_id`, `course_id`, `last_lesson_id`, dan `last_activity_at`. Kombinasi `user_id` dan `course_id` unik. |
| `lesson_completions` | `id`, `enrollment_id`, `lesson_id`, `completed_at`. Kombinasi `enrollment_id` dan `lesson_id` unik. |
| `learning_activities` | `id`, `enrollment_id`, `lesson_id` opsional, `type`, dan `occurred_at`. |
| `bookmarks` | `id`, `user_id`, dan satu target berupa `course_id` atau `lesson_id`. Setiap target unik per student. |
| `lesson_notes` | `id`, `user_id`, `lesson_id`, `title` opsional, dan `body`. |
| `roadmaps` | `id`, `title`, `slug` unik, `description`, status publikasi, dan metadata SEO. |
| `roadmap_steps` | `id`, `roadmap_id`, `title`, `description`, `position`, dan `course_id` opsional. |
| `roadmap_step_completions` | `id`, `user_id`, `roadmap_step_id`, dan `completed_at`. Kombinasi student dan langkah unik. |
| `learning_references` | `id`, `type` (`resource`, `cheatsheet`, `glossary`), `title`, `slug` unik per tipe, `description`, `content`, `url`, status publikasi, dan metadata SEO. |
| `site_settings` | Satu baris untuk nama situs, tagline, deskripsi, origin kanonis, gambar Open Graph bawaan, dan izin indexing global. |
| `admin_activity_logs` | Aktor, aksi, metode HTTP, status, target, dan waktu perubahan admin. |

Empat relasi inti untuk UAS adalah `Category::courses`, `Course::chapters`, `Chapter::lessons`, dan `Lesson::attachments`, masing-masing dengan relasi balik `belongsTo`. Dua relasi tambahan menghubungkan enrollment ke student dan course. Lesson completion menghubungkan enrollment dengan lesson yang diselesaikan.

### Aturan data dan publikasi

- Course dan lesson dibuat sebagai `draft`. Publikasi memerlukan judul dan slug yang valid, serta deskripsi untuk course atau isi untuk lesson. Publikasi mengubah status menjadi `published` dan mencatat `published_at` pada publikasi pertama. Penarikan publikasi mengembalikan status ke `draft`.
- Course terbit tersedia di katalog. Chapter tampil pada daftar publik jika memiliki lesson terbit. Lesson dan lampiran publik hanya tersedia ketika course induk dan lesson berstatus `published`.
- Chapter, lesson, dan contoh kode diurutkan berdasarkan `position` lalu `id`. Identitas induk ditetapkan dari URL saat entitas dibuat. Penghapusan yang masih memiliki data turunan atau riwayat belajar mengembalikan `409`.
- Tingkat kesulitan course adalah `beginner`, `intermediate`, atau `advanced`. Course lama dan course baru tanpa nilai `difficulty` memakai `beginner`.
- Admin dapat menetapkan beberapa bahasa dan prasyarat pada satu course. Prasyarat yang merujuk ke course itu sendiri atau membentuk siklus ditolak. Detail publik hanya menampilkan prasyarat yang sudah terbit.
- Slug dibuat dari judul atau diisi admin dan divalidasi unik sesuai cakupannya. Slug course dan lesson dikunci setelah publikasi pertama. Slug chapter dikunci setelah publikasi pertama salah satu lesson di dalamnya, termasuk ketika course induk masih berstatus draf.
- Penyelesaian lesson memeriksa kesesuaian course pada enrollment dan chapter induk lesson. Permintaan ulang untuk enrollment atau penyelesaian yang sama mengembalikan data yang sudah ada.
- Format konten lesson untuk MVP adalah Markdown. Upload menerima PDF, PNG, atau JPEG dengan ekstensi yang sesuai tipe file terdeteksi. Batas bawaan adalah 10 MiB dan dapat diatur lewat `MEDIA_MAX_UPLOAD_KIB`. Lebar dan tinggi gambar dibatasi hingga 8192 piksel. Server mencatat nama file, MIME, ukuran, dan dimensi gambar. Admin dapat memperbarui label dan teks alternatif gambar.
- File berada di disk privat Laravel `learning_media`. Satu media dapat dilampirkan ke beberapa lesson. Melepas lampiran menyisakan file di library. Penghapusan fisik dari library memerlukan pelepasan seluruh lampiran. Jika storage gagal menghapus file, status `deletion_pending` memungkinkan admin mencoba lagi dengan request yang sama.
- Download dan preview memeriksa hak akses setiap kali dipanggil. Pengunjung hanya dapat membuka lampiran ketika lesson dan course induknya terbit. Admin dengan `content.manage` dapat membuka draf menggunakan token. Hanya gambar yang dapat dipratinjau melalui endpoint inline. PDF diberikan sebagai unduhan.

## Kontrak REST API Awal

Semua rute di bawah memakai awalan `/api/v1`. Endpoint login menghasilkan token Sanctum. Endpoint privat menerima `Authorization: Bearer <token>`. Endpoint JSON memakai `Accept: application/json`. Upload media baru memakai `multipart/form-data` dengan field `file`, `label` opsional, dan `alt_text` opsional untuk gambar.

### Publik dan akun

| Metode | Rute | Kegunaan |
| --- | --- | --- |
| `GET` | `/health` | Status API. |
| `GET` | `/categories` | Daftar kategori untuk filter katalog. |
| `GET` | `/programming-languages` | Daftar bahasa untuk filter katalog. |
| `GET` | `/courses` | Katalog terbit. Query `q` mencari judul. `category` dan `language` menerima slug. Query lain mencakup `difficulty`, `sort` (`newest`, `oldest`, `title`), `page`, dan `per_page`. |
| `GET` | `/courses/{courseSlug}` | Detail course, bahasa, prasyarat terbit, urutan chapter dan lesson terbit, serta SEO. |
| `GET` | `/courses/{courseSlug}/chapters/{chapterSlug}/lessons/{lessonSlug}` | Konten Markdown, contoh kode berurutan, metadata lampiran, dan SEO. |
| `GET` | `/attachments/{id}/download` | Unduh lampiran sesuai akses. |
| `GET` | `/attachments/{id}/preview` | Pratinjau PNG atau JPEG sesuai akses. |
| `GET` | `/auth/security` | Status CAPTCHA dan site key publik; tidak mengirim secret key. |
| `POST` | `/auth/register` | Registrasi student. Body `name`, `email`, `password`, `password_confirmation`, serta `captcha_token` saat CAPTCHA aktif. Mengirim email verifikasi. |
| `POST` | `/auth/login` | Login dengan `email`, `password`, serta `captcha_token` saat CAPTCHA aktif; mengembalikan token dan status `email_verified`. |
| `GET` | `/auth/me` | Profil pengguna terautentikasi. |
| `PATCH` | `/auth/me` | Perbarui `name` pengguna yang sedang login. |
| `POST` | `/auth/logout` | Cabut token aktif. |
| `POST` | `/auth/forgot-password` | Terima `email` serta `captcha_token` saat CAPTCHA aktif dan kembalikan `202`. Akun aktif menerima tautan melalui SMTP. |
| `POST` | `/auth/reset-password` | Terima `email`, `token`, `password`, dan `password_confirmation`. Update password dan cabut seluruh token login. |
| `POST` | `/auth/email/verification-notification` | Kirim ulang email verifikasi untuk akun terautentikasi yang aktif. |
| `GET` | `/auth/email/verify/{id}/{hash}?expires=...&signature=...` | Verifikasi dengan tautan bertanda tangan yang berlaku satu jam, menggunakan token milik pemilik email. |

Login memberi token Sanctum yang berlaku tujuh hari. Password baru minimal 12 karakter dan maksimal 72 byte. Token bearer dan reset disimpan dalam bentuk hash. Batas per menit adalah 5 registrasi per IP, 20 login per IP dan 5 per email yang dinormalisasi lintas-IP, 10 permintaan reset per IP dan 3 per email lintas-IP, serta 10 percobaan menyelesaikan reset per IP. Registrasi juga dibatasi 30 per jam per IP; kirim ulang email verifikasi 1 per menit dan 6 per jam per akun. Respons `429` menyertakan `Retry-After`.

Pada `APP_ENV=production`, reCAPTCHA v2 wajib aktif dan diperiksa Laravel melalui Google dengan allowlist hostname. Akun yang belum terverifikasi tetap dapat mengakses profil, logout, dan verifikasi; fitur belajar dan admin mengembalikan `403` dengan `code: email_verification_required`. React memakai halaman `/verify-email`. Konfigurasi hosting dan petunjuk Postman terdapat di [README](../README.md#keamanan-akun-dan-hosting).

### Student

| Metode | Rute | Kegunaan |
| --- | --- | --- |
| `GET` | `/me/enrollments` | Daftar course yang diikuti dan ringkasan progres. |
| `PUT` | `/me/enrollments/{courseId}` | Ikut course terbit. |
| `GET` | `/me/enrollments/{courseId}` | Progres course dan daftar lesson yang selesai. |
| `POST` | `/me/enrollments/{courseId}/lessons/{lessonId}/visit` | Catat kunjungan dan jadikan lesson tersebut acuan untuk melanjutkan belajar. |
| `PUT` | `/me/enrollments/{courseId}/lessons/{lessonId}/completion` | Tandai lesson selesai. |
| `DELETE` | `/me/enrollments/{courseId}/lessons/{lessonId}/completion` | Batalkan penanda selesai. |
| `GET` | `/me/history` | Riwayat berpaginasi. Filter `type` menerima `course_enrolled`, `lesson_visited`, `lesson_completed`, atau `lesson_reopened`. |
| `GET` | `/me/continue-learning` | Course terakhir yang masih bisa dilanjutkan dan lesson yang disarankan. `data` bernilai `null` jika semuanya selesai atau tidak tersedia. |
| `GET` | `/me/statistics` | Hitung course yang diikuti, tersedia, dan selesai, serta jumlah lesson terbit, lesson selesai, bookmark, dan catatan. |
| `GET` | `/me/dashboard` | Gabungkan statistik, saran melanjutkan belajar, lima enrollment terbaru menurut aktivitas, dan lima aktivitas terakhir. |
| `GET` | `/me/bookmarks` | Bookmark berpaginasi. Filter `type` menerima `course` atau `lesson`. |
| `PUT` | `/me/bookmarks/courses/{courseId}` dan `/me/bookmarks/lessons/{lessonId}` | Simpan course atau lesson terbit. |
| `DELETE` | `/me/bookmarks/{id}` | Hapus bookmark milik pengguna. |
| `POST` | `/me/lessons/{lessonId}/notes` | Buat catatan pada lesson terbit dalam course yang sudah diikuti. Field `body` wajib dan `title` opsional. |
| `GET` | `/me/notes` | Daftar catatan pribadi dengan filter `lesson_id` opsional. |
| `GET`, `PATCH`, `DELETE` | `/me/notes/{id}` | Baca, ubah, atau hapus catatan milik pengguna. |

Seluruh endpoint `/me` memerlukan akun aktif, email terverifikasi, dan izin `learning.access`. Enrollment dan bookmark baru mengembalikan `201`, sedangkan permintaan ulang untuk objek yang sama mengembalikan `200`. Progres memakai pembagian jumlah lesson terbit yang selesai terhadap total lesson terbit, dibulatkan ke bawah. Progres dinyatakan selesai jika semua lesson terbit selesai dan ada minimal satu lesson terbit.

Continue Learning memilih course dengan aktivitas terbaru yang masih memiliki lesson terbit belum selesai. Sistem membuka kembali lesson terakhir bila masih belum selesai atau menyarankan lesson belum selesai pertama sesuai urutan chapter dan lesson. Saat materi ditarik, riwayat, bookmark, dan catatan milik pengguna tetap tersimpan. Referensi materi menampilkan ID dan `available: false` sampai materi terbit lagi. Pemilik tetap dapat menyunting dan menghapus catatannya.

### Admin

| Metode | Rute | Kegunaan |
| --- | --- | --- |
| `GET`, `POST` | `/admin/users` | Daftar dengan filter `q`, `role`, dan `status`, atau buat akun student dengan `name`, `email`, `password`, dan `password_confirmation`. |
| `GET`, `PATCH`, `DELETE` | `/admin/users/{id}` | Lihat detail, ubah `name`, atau hapus akun yang sudah dinonaktifkan. Data belajar yang dilindungi foreign key menghasilkan `409` saat penghapusan. |
| `PATCH` | `/admin/users/{id}/role` | Ubah `role` menjadi `student` atau `admin`. |
| `PATCH` | `/admin/users/{id}/status` | Ubah `status` menjadi `active` atau `suspended`. |
| `GET` | `/admin/roles` | Daftar izin yang aktif, tetap, dan dapat diatur pada setiap peran. |
| `PUT` | `/admin/roles/{role}/permissions` | Ganti daftar `permissions` yang dapat diatur. Array kosong mencabut seluruh izin yang dapat diatur untuk peran tersebut. |
| `GET`, `POST` | `/admin/categories` dan `/admin/courses` | Daftar dan buat kategori atau course. |
| `GET`, `PATCH`, `DELETE` | `/admin/categories/{id}` dan `/admin/courses/{id}` | Baca, ubah, dan hapus kategori atau course. |
| `GET`, `POST` | `/admin/programming-languages` | Daftar dan buat bahasa pemrograman. |
| `GET`, `PATCH`, `DELETE` | `/admin/programming-languages/{id}` | Baca, ubah, dan hapus bahasa pemrograman. |
| `PUT` | `/admin/courses/{id}/prerequisites` | Ganti daftar `prerequisite_ids`. Kirim array kosong untuk menghapus relasi prasyarat course tersebut. |
| `GET`, `POST` | `/admin/courses/{courseId}/chapters` | Daftar dan buat chapter. |
| `GET`, `PATCH`, `DELETE` | `/admin/chapters/{id}` | Baca, ubah posisi atau metadata, dan hapus chapter. |
| `GET`, `POST` | `/admin/chapters/{chapterId}/lessons` | Daftar dan buat lesson. |
| `GET`, `PATCH`, `DELETE` | `/admin/lessons/{id}` | Pratinjau, ubah, dan hapus lesson. |
| `GET`, `POST` | `/admin/lessons/{lessonId}/code-examples` | Daftar dan buat contoh kode. |
| `GET`, `PATCH`, `DELETE` | `/admin/code-examples/{id}` | Baca, ubah, dan hapus contoh kode. |
| `POST` | `/admin/courses/{id}/publish` dan `/admin/lessons/{id}/publish` | Terbitkan setelah validasi. |
| `POST` | `/admin/courses/{id}/unpublish` dan `/admin/lessons/{id}/unpublish` | Tarik publikasi. |
| `GET`, `POST` | `/admin/media` | Cari media dengan `q`, filter `type` (`image` atau `document`), dan pagination. Unggah media baru ke library. |
| `GET`, `PATCH`, `DELETE` | `/admin/media/{id}` | Lihat metadata, ubah label atau teks alternatif, dan hapus file yang sudah dilepas dari semua lesson. |
| `GET` | `/admin/media/{id}/download` dan `/admin/media/{id}/preview` | Unduh media atau pratinjau gambar sebagai admin. |
| `GET`, `POST` | `/admin/lessons/{lessonId}/attachments` | Daftar lampiran. Unggah file baru atau kirim `media_id` untuk menghubungkan media dari library. |
| `PATCH`, `DELETE` | `/admin/attachments/{id}` | Ubah label khusus lesson atau lepas lampiran. |
| `POST` | `/admin/chapters/{chapterId}/ai/lesson-drafts` | Terima `topic` dan `objectives` opsional. Simpan draf AI berisi `title`, `summary`, dan `content` setelah validasi. |

Peran admin memiliki izin tetap `accounts.manage` serta izin bawaan `content.manage` dan `ai.generate` yang bisa dicabut atau dipulihkan. Student memiliki izin bawaan `learning.access`. Perubahan peran atau status mencabut semua token login dan token reset akun yang diubah. Akun `suspended` tidak dapat login atau meminta reset password. Upaya menurunkan peran atau menonaktifkan admin aktif terakhir mengembalikan `409`.

Katalog admin memerlukan izin `content.manage`. Kategori dan bahasa memakai `name`, `slug`, dan `description`. Course memakai `category_id`, `title`, `slug`, `description`, `difficulty`, `language_ids`, dan field SEO opsional. Jika dikirim saat pembaruan, `language_ids` mengganti daftar bahasa yang terhubung. Chapter memakai `title`, `slug`, dan `position`. Lesson memakai `title`, `slug`, `position`, `content`, dan field SEO opsional. Contoh kode memakai `title`, `programming_language_id`, `code`, `position`, dan `description` opsional. Whitespace pada `code` dan `content` dipertahankan. Field `slug` dapat dikosongkan saat dibuat agar dihasilkan dari nama atau judul. Status publikasi berubah melalui endpoint khusus.

### Pembelajaran interaktif

| Akses | Metode dan rute | Kegunaan |
| --- | --- | --- |
| Publik | `GET /challenges` dan `GET /challenges/{slug}` | Katalog dan detail challenge terbit. Detail memuat starter code dan contoh kasus uji publik. |
| Admin | `GET`, `POST /admin/lessons/{lesson}/quizzes` | Daftar dan buat kuis pada lesson. |
| Admin | `GET`, `PATCH`, `DELETE /admin/quizzes/{quiz}` | Lihat kuis beserta soal dan opsi, ubah, atau hapus kuis draf. |
| Admin | `POST /admin/quizzes/{quiz}/questions`, `PATCH`, `DELETE /admin/quiz-questions/{question}` | Tambah soal, ubah soal dan opsinya, atau hapus soal. |
| Admin | `POST /admin/quizzes/{quiz}/publish` dan `/unpublish` | Terbitkan atau tarik kuis. |
| Student | `GET /me/quizzes/{quiz}`, `POST /me/quizzes/{quiz}/attempts` | Buka kuis pada course yang diikuti dan kirim jawaban. |
| Student | `GET /me/quiz-attempts` dan `GET /me/quiz-attempts/{id}` | Riwayat dan rincian penilaian milik student. Filter daftar dengan `quiz_id`. |
| Admin | `GET`, `POST /admin/challenges`, `GET`, `PATCH`, `DELETE /admin/challenges/{challenge}` | Kelola challenge, starter code, kategori, dan difficulty. |
| Admin | `POST /admin/challenges/{challenge}/test-cases`, `PATCH`, `DELETE /admin/challenge-test-cases/{id}` | Kelola kasus uji publik dan privat. |
| Admin | `POST /admin/challenges/{challenge}/publish` dan `/unpublish` | Terbitkan atau tarik challenge. |
| Student | `POST /me/challenges/{challenge}/submissions` | Kirim `code` JavaScript dan terima hasil penilaian. |
| Student | `GET /me/coding-submissions` dan `GET /me/coding-submissions/{id}` | Riwayat dan rincian submission milik student. Filter daftar dengan `challenge_id`. |
| Student | `GET`, `POST /me/playgrounds`, `GET`, `PATCH`, `DELETE /me/playgrounds/{id}` | Simpan dan kelola judul serta kode `html`, `css`, dan `javascript` secara privat. |

Kuis dapat dipublikasikan setelah memiliki setidaknya satu soal. Setiap soal menerima `prompt`, `points`, `position`, `explanation` opsional, serta dua sampai enam `options` berisi `text` dan `is_correct`. Tepat satu opsi harus benar. Front Page menerima ringkasan kuis melalui detail lesson terbit. Kuis tersedia untuk student jika kuis, lesson, dan course terbit serta course itu sudah diikuti. Request percobaan kuis memakai `answers` berisi pasangan `question_id` dan `option_id`. Soal kosong mendapat nilai nol. Skor dijumlahkan berdasarkan bobot, lalu persentase dibulatkan ke bawah sebelum dibandingkan dengan `pass_percentage`. Riwayat menyimpan salinan jawaban dan pembahasan pada saat penilaian.

Challenge menerima `category_id`, `title`, `description`, `starter_code`, `difficulty`, dan `slug` opsional. Kasus uji memakai `label`, array `arguments`, nilai JSON `expected`, `position`, dan `is_public`. Admin mengubah soal dan kasus uji saat kuis atau challenge berstatus draf. Setidaknya satu kasus uji diperlukan untuk publikasi challenge. Dashboard menampilkan sampai lima percobaan kuis dan lima submission terbaru milik student.

Penilai menjalankan fungsi sinkron `solve(...args)` di QuickJS WebAssembly dengan konteks baru per kasus. Worker Node 24 memakai pembatasan izin akses file dan menerima input melalui stdin. Kode di dalam VM tidak memiliki API filesystem, jaringan, atau proses. Batas per kasus adalah 150 ms, memori 16 MiB, stack 512 KiB, dan keluaran JSON hingga 4096 unit kode. Penilai menerima maksimal 20 kasus per submission, memiliki timeout proses 8 detik, dan menjalankan satu penilaian pada satu waktu per cache bersama. API membatasi pengiriman hingga 6 kali per menit per akun dan 30 kali per menit per IP. Hasilnya berupa `passed`, `failed`, `runtime_error`, atau `time_limit`. Rincian per kasus dikirim untuk kasus publik. Kode playground disimpan untuk dibuka kembali oleh pemiliknya.

### Konten pendukung dan pencarian

| Akses | Metode dan rute | Kegunaan |
| --- | --- | --- |
| Publik | `GET /roadmaps` dan `GET /roadmaps/{slug}` | Daftar dan detail roadmap terbit. Detail memuat langkah berurutan beserta course terkait yang terbit. |
| Publik | `GET /resources`, `GET /cheatsheets`, `GET /glossary`, dan detail `/{slug}` pada masing-masing modul | Daftar dan detail referensi belajar terbit. Daftar mendukung `q`, `page`, dan `per_page`. |
| Publik | `GET /search?q=...` | Cari judul, deskripsi, atau isi dari modul terbit. Filter opsional `type` menerima `course`, `lesson`, `challenge`, `roadmap`, `resource`, `cheatsheet`, dan `glossary`. |
| Admin | `GET`, `POST /admin/roadmaps` dan `GET`, `PATCH`, `DELETE /admin/roadmaps/{id}` | Kelola judul, slug, deskripsi, dan metadata roadmap. |
| Admin | `POST /admin/roadmaps/{id}/steps` dan `PATCH`, `DELETE /admin/roadmap-steps/{id}` | Kelola langkah dengan `title`, `description`, `position`, dan `course_id` opsional. |
| Admin | `POST /admin/roadmaps/{id}/publish` dan `POST /admin/roadmaps/{id}/unpublish` | Terbitkan atau tarik roadmap. Publikasi memerlukan minimal satu langkah. |
| Admin | `GET`, `POST /admin/{resources,cheatsheets,glossary}` dan `GET`, `PATCH`, `DELETE /admin/{modul}/{id}` | CRUD per modul. Resource memakai `url` HTTP atau HTTPS. Cheatsheet dan glossary memakai `content`. |
| Admin | `POST /admin/{modul}/{id}/publish` dan `POST /admin/{modul}/{id}/unpublish` | Terbitkan atau tarik entri referensi. |
| Student | `GET /me/roadmaps/{id}/progress` | Hitung progres pribadi pada roadmap terbit. |
| Student | `PUT`, `DELETE /me/roadmaps/{id}/steps/{step}/completion` | Tandai selesai atau batalkan penanda untuk langkah milik roadmap tersebut. |

Langkah diurutkan berdasarkan `position` lalu `id` dan dapat diubah ketika roadmap berstatus draf. Penanda langkah bersifat idempoten dan tersimpan saat publikasi roadmap ditarik. Progres memakai jumlah langkah selesai dibagi jumlah seluruh langkah, dalam persentase yang dibulatkan ke bawah. Slug roadmap dan referensi terkunci setelah publikasi pertama.

Search mencocokkan `q` secara literal tanpa membedakan huruf besar dan kecil. Hasil dengan kecocokan judul didahulukan, lalu diurutkan menurut judul, tipe, dan ID. Setiap hasil berisi `type`, `id`, `title`, `slug`, dan `path` untuk navigasi. Lesson dapat muncul jika lesson dan course induknya sama-sama terbit. Parameter pagination mengikuti kontrak daftar lain.

### Administrasi dan SEO

| Metode dan rute | Kegunaan |
| --- | --- |
| `GET /admin/dashboard` | Jumlah akun per peran dan status, jumlah konten per modul dan status publikasi, metrik belajar, media, draf AI, dan lima aktivitas admin terbaru. |
| `GET /admin/publications` | Daftar lintas modul dengan filter `type`, `status`, `q`, dan pagination. `is_visible` memperhitungkan status induk pada lesson dan kuis. Akses kuis bagi student tetap memerlukan enrollment. |
| `GET /site-settings` | Pengaturan publik untuk branding dan SEO Front Page. |
| `GET`, `PATCH /admin/site-settings` | Kelola `site_name`, `tagline`, `description`, `canonical_base_url`, `default_og_image_url`, dan `indexing_enabled`. |
| `GET /admin/activity-logs` | Log aksi admin berpaginasi dengan filter `actor_id` dan `action`. |
| `GET /sitemap.xml` | Sitemap XML dinamis. Rute ini berada di luar awalan `/api/v1`. |
| `GET /sitemap-{page}.xml` | Bagian sitemap saat indeks membagi hasil ke beberapa file. |

Daftar publikasi dan aksi `publish` atau `unpublish` per modul memakai izin `content.manage`. Dashboard, pengaturan situs, pengelolaan akun, dan log admin memakai izin `accounts.manage`. Log mencatat perubahan admin melalui API yang mendapat respons sukses. Log menyimpan nama aksi, aktor, target, status HTTP, dan waktu. Kegagalan menyimpan audit dicatat di log aplikasi. Payload request, token, dan password dikecualikan.

Untuk course, lesson, challenge, roadmap, resource, cheatsheet, dan glossary, endpoint CRUD menerima `seo_title`, `seo_description`, `og_title`, `og_description`, `og_image_url`, dan `seo_noindex`. Front Page mendapatkan `seo.title`, `seo.description`, `seo.canonical_path`, `seo.canonical_url`, `seo.robots`, dan `seo.open_graph`. Jika judul atau deskripsi SEO kosong, respons mengambil judul atau deskripsi konten. Deskripsi lesson memakai ringkasan teks dari Markdown. Open Graph memakai nilai SEO dan gambar bawaan situs sebagai fallback.

Origin kanonis mengambil `canonical_base_url` atau `FRONTEND_URL`. Slug dihasilkan dari judul bila kosong saat pembuatan, dapat disunting sebelum publikasi pertama, dan terkunci setelahnya. Sitemap mencantumkan beranda dan halaman terbit yang boleh diindeks. Lesson mengikuti status course induk. Saat indexing global dinonaktifkan, sitemap mengembalikan daftar kosong dan metadata halaman memakai `noindex,follow`. Bila jumlah konten melebihi 10.000 halaman, rute sitemap utama menampilkan indeks ke beberapa file.

### Respons dan error

- `200` untuk pembacaan dan pembaruan, `201` saat membuat data baru, dan `204` untuk penghapusan atau logout. Pemasangan ulang media yang sama pada lesson yang sama mengembalikan `200` dengan lampiran yang sudah ada. Unduhan dan pratinjau sukses mengembalikan file.
- Resource tunggal memakai `{"data": {...}}`. Daftar berpaginasi memakai `data`, `links`, dan `meta`. `per_page` default 15 dan dibatasi sampai 50.
- Login mengembalikan `data.user`, `data.token`, `data.token_type` dengan nilai `Bearer`, dan `data.expires_at`. Generasi draf AI mengembalikan `201`; asisten belajar mengembalikan `200`.
- Error JSON memakai `message`. Validasi `422` juga menyertakan `errors` per field. `401` untuk autentikasi gagal atau tidak ada, `403` untuk hak akses yang kurang, `404` untuk data yang tidak tersedia bagi peminta, `409` untuk konflik relasi, dan `429` untuk pembatasan permintaan. Kegagalan AI memakai `502` jika respons penyedia tidak valid atau `503` jika penyedia sedang tidak tersedia.

```json
{
  "message": "Data yang dikirim tidak valid.",
  "errors": {
    "title": ["Judul wajib diisi."]
  }
}
```

## Acuan Kode dan Verifikasi

### Integrasi Gemini

Admin memerlukan `content.manage` dan `ai.generate`. Student memerlukan `learning.access`. Semua rute memakai awalan `/api/v1` dan Bearer token Sanctum.

| Metode dan rute | Input atau kegunaan |
| --- | --- |
| `POST /admin/ai/drafts/lesson` | `chapter_id`, `topic`, `objectives` opsional. |
| `POST /admin/ai/drafts/code-example` | `lesson_id`, `language_id`, `topic` opsional. |
| `POST /admin/ai/drafts/quiz` dan `POST /admin/ai/drafts/lesson-summary` | `lesson_id` dan `topic` opsional. |
| `POST /admin/ai/drafts/challenge` | `category_id`, `topic`, `difficulty` opsional. |
| `POST /admin/ai/drafts/seo` | `target_type` (`course` atau `lesson`) dan `target_id`. |
| `GET /admin/ai/drafts`, `GET /admin/ai/drafts/{id}` | Daftar dengan filter `status` dan detail draf. |
| `PATCH /admin/ai/drafts/{id}` | Ganti objek `content` draf `pending` dengan bentuk hasil yang sama. |
| `POST /admin/ai/drafts/{id}/review` | Terima `status` (`approved` atau `rejected`) dan `note`. Alasan wajib saat ditolak. |
| `POST /me/ai/explain-code` dan `POST /me/ai/code-review` | `code` dan `language` opsional. |
| `POST /me/ai/explain-error` | `error`, serta `code` dan `language` opsional. |
| `POST /me/ai/lesson-summary` | `lesson_id` dari lesson dan course terbit. |
| `POST /me/ai/challenge-hint` | `challenge_id` dari challenge terbit dan `attempt` opsional. |

Draf menyimpan jenis tugas, target, isi terverifikasi, serta keputusan dan identitas reviewer. Setelah disetujui, admin menggunakan request CRUD yang sesuai untuk memasukkan hasil ke modul konten. Untuk draf challenge, parse `arguments_json` dan `expected_json` sebagai JSON sebelum mengirim masing-masing ke field `arguments` dan `expected` pada endpoint kasus uji. Draf AI sendiri selalu privat.

Model bawaan adalah `gemini-3.5-flash-lite`. Key disimpan melalui `GEMINI_API_KEYS` di `backend/.env`. Jika beberapa key dikonfigurasi, key dipilih bergilir untuk request baru. Saat Gemini mengembalikan `429`, seluruh kumpulan mengikuti jeda untuk model tersebut dan API mengirim `Retry-After`. Gunakan cache bersama untuk beberapa instance aplikasi. Batas bawaan adalah 5 permintaan per pengguna per menit dan 15 permintaan total per menit untuk seluruh aplikasi.

Laravel memvalidasi JSON, panjang atribut, opsi benar pada setiap soal, dan format kasus uji. `ai_usage_logs` mencatat tugas, pengguna, provider, status, model, durasi, serta metadata token bila tersedia. Log penggunaan menyimpan metadata operasional. Input kode student dan pesan error diteruskan ke Gemini untuk penjelasan. Kasus uji privat tidak dikirim saat student meminta petunjuk.

| Referensi praktikum | Penerapan di Kekoding |
| --- | --- |
| Basic CRUD Laravel 9 | Struktur Laravel, Artisan, routing, dan controller. |
| Bab III REST API | Migration, seeder, `hasMany` dan `belongsTo`, `Route::apiResource`, validasi, respons JSON dengan API Resources, Sanctum, Laravel Storage, dan pengujian Postman. Contoh `Category–Product` dan `ProductController` menjadi dasar `Category–Course` dan `CourseController`. |
| Bab IV Integrasi API | Referensi untuk pemeriksaan format JSON, autentikasi, pagination, dan upload saat React diintegrasikan. |

Postman Collection akan memakai environment `base_url`, `student_token`, dan `admin_token`. Cakupan demo meliputi login, CRUD konten, materi draf yang tertutup bagi publik, penolakan CRUD bagi student, publikasi, unduh lampiran, progres milik student, data SEO, dan respons draf AI. Jalankan pengujian endpoint aktual setelah fondasi Laravel dan MySQL tersedia.
