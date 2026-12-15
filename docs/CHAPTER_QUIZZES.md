# Kuis Evaluasi per Bab

Pembaruan 7 Desember 2026. Kelas **Dasar HTML: Bangun Halaman Web Pertamamu** memiliki empat kuis, masing-masing lima soal pilihan ganda. Soal dan penjelasan ditulis untuk materi Kekoding, bukan data demo. Penilaian dilakukan oleh Laravel dan hasil tersimpan di database pengguna.

## Cara menggunakan

1. Login menggunakan akun pelajar yang emailnya sudah terverifikasi.
2. Buka kelas HTML dan pilih **Evaluasi Bab** pada kurikulum. Tautan yang sama ada di sidebar pembaca lesson.
3. Kuis berada setelah materi dan editor pada lesson terakhir setiap bab. Jika belum mengikuti kelas, pilih **Ikuti kelas** pada panel kuis.
4. Tekan **Mulai kuis**. Pilih satu jawaban per soal, gunakan **Sebelumnya/Berikutnya** atau nomor soal untuk memeriksa jawaban.
5. Jawab semua soal, lalu tekan **Kirim jawaban**. Setiap soal bernilai satu poin; empat jawaban benar dari lima menghasilkan 80% dan dinyatakan lulus.
6. Hasil menampilkan nilai, status, waktu, jawaban yang dipilih, serta pembahasan. Jawaban benar ditampilkan saat pilihan pengguna belum tepat.
7. Gunakan **Ulangi kuis** untuk percobaan baru atau **Lihat hasil** pada riwayat untuk membuka hasil lama. Riwayat menampilkan lima percobaan per halaman.

Kuis dapat diulang tanpa batas jumlah percobaan khusus; pembatasan request API tetap berlaku. Tidak ada penghitung waktu atau sertifikat. Nilai kuis tidak otomatis menandai lesson selesai dan belum menjadi syarat penyelesaian kelas. Progres bacaan tetap menggunakan **Tandai selesai**.

## Kurikulum evaluasi

| Bab | Lesson tempat kuis | Topik |
| --- | --- | --- |
| 1. Fondasi HTML dan editor web | `struktur-dokumen` | Peran HTML, head, lang, doctype, title dan h1. |
| 2. Teks, tautan, dan gambar | `gambar-dan-alt` | Heading, daftar, tautan fragmen, alt, dan teks tautan. |
| 3. Struktur, data, dan formulir | `formulir-dan-label` | Main, caption, kepala tabel, label, dan validasi. |
| 4. Proyek dan pemeriksaan halaman | `evaluasi-dan-langkah-lanjut` | Pemeriksaan markup, ID unik, perilaku formulir, keyboard, dan CSS. |

## Memasang pada database

Dari folder `backend`, jalankan:

```powershell
php artisan migrate
php artisan db:seed --class=HtmlChapterQuizSeeder
```

Kelas HTML harus sudah tersedia. Jika belum, jalankan `php artisan db:seed --class=HtmlFoundationsSeeder` sebelum seeder kuis. Instalasi baru melalui `php artisan db:seed` menjalankan kedua seeder secara berurutan.

Seeder kuis hanya menambahkan kuis pada lesson sasaran yang belum memiliki kuis. Rerun mempertahankan judul, soal, status draft/published, dan perubahan administrator yang sudah tersimpan. Seeder tidak membuat akun atau mengganti hasil pengguna. Perubahan berkas soal sesudah pemasangan tidak otomatis memperbarui kuis yang sudah ada; gunakan API admin untuk mengedit draf dan menerbitkannya kembali.

## Peta kode

| File | Tanggung jawab |
| --- | --- |
| [`frontend/src/chapter-quiz.jsx`](../frontend/src/chapter-quiz.jsx) | Komponen `ChapterQuiz`, soal per halaman, pilihan radio, draf, kirim jawaban, hasil, pembahasan, riwayat, retry, dan akses admin. `InlineText` merender token backtick sebagai kode React yang di-escape. |
| [`frontend/src/chapter-quiz.css`](../frontend/src/chapter-quiz.css) | Panel evaluasi, pilihan jawaban, hasil, riwayat, tautan kurikulum, tampilan HP dan tema gelap. |
| [`frontend/src/lesson-reader.jsx`](../frontend/src/lesson-reader.jsx) | Memasang panel pada lesson, tautan sidebar, scroll hash setelah data siap, dan pengalihan sesi kedaluwarsa. |
| [`frontend/src/course-detail.jsx`](../frontend/src/course-detail.jsx) | Tautan evaluasi tiap bab pada kurikulum detail kelas. |
| [`backend/database/content/html-basics/quizzes.php`](../backend/database/content/html-basics/quizzes.php) | Sumber 20 soal beserta opsi, kunci, dan penjelasan. Berkas backend ini tidak dikirim sebagai aset frontend. |
| [`backend/database/seeders/HtmlChapterQuizSeeder.php`](../backend/database/seeders/HtmlChapterQuizSeeder.php) | Membuat empat kuis beserta soal dan opsi melalui relasi Eloquent. |
| [`backend/app/Models/Chapter.php`](../backend/app/Models/Chapter.php) | Relasi `quizzes()` melalui lesson untuk menampilkan metadata evaluasi tiap bab. |
| [`backend/app/Http/Controllers/Api/CatalogController.php`](../backend/app/Http/Controllers/Api/CatalogController.php) | Metadata kuis terbit dan jumlah soal pada kurikulum/lesson; tidak memuat pertanyaan atau kunci. |
| [`backend/app/Http/Controllers/Api/Student/QuizController.php`](../backend/app/Http/Controllers/Api/Student/QuizController.php) | Pemeriksaan enrollment, validasi soal/opsi, hitung nilai, cegah duplikasi pengiriman, dan riwayat milik akun. |
| [`backend/app/Http/Resources/QuizQuestionResource.php`](../backend/app/Http/Resources/QuizQuestionResource.php) | Pertanyaan untuk student tanpa `is_correct` atau pembahasan sebelum submit. |
| [`backend/app/Http/Resources/QuizAttemptResource.php`](../backend/app/Http/Resources/QuizAttemptResource.php) | Nilai serta salinan pembahasan saat percobaan dinilai. |
| [`backend/database/migrations/2026_12_07_000043_add_quiz_submission_identity.php`](../backend/database/migrations/2026_12_07_000043_add_quiz_submission_identity.php) | UUID pengiriman opsional dengan indeks unik pengguna/kuis/UUID. |
| [`backend/tests/Feature/ChapterQuizTest.php`](../backend/tests/Feature/ChapterQuizTest.php) | Seeder, kerahasiaan kunci, akses, nilai 80%/0%, riwayat, dan pengiriman berulang. |

`useState` mengelola soal aktif, jawaban, hasil, pending, error, dan halaman riwayat. `useRef` mengunci klik ganda dan memegang fokus soal/hasil; `useEffect` memindahkan fokus dan scroll agar soal baru terlihat di HP. `useApi` mengambil riwayat dengan pembatalan fetch. Identitas akun memakai Zustand yang sudah ada; Context tema tetap mengikuti aplikasi. Tidak ada dependensi npm baru.

## API dan contoh Postman

Semua endpoint berikut membutuhkan Bearer token, akun aktif terverifikasi, dan izin belajar. Membaca/mengirim kuis juga memerlukan enrollment serta kuis, lesson, dan kelas terbit.

| Operasi | Endpoint |
| --- | --- |
| Soal tanpa kunci | `GET /api/v1/me/quizzes/{quizId}` |
| Nilai jawaban | `POST /api/v1/me/quizzes/{quizId}/attempts` |
| Riwayat pribadi | `GET /api/v1/me/quiz-attempts?quiz_id={quizId}&per_page=5&page=1` |
| Pembahasan hasil sendiri | `GET /api/v1/me/quiz-attempts/{attemptId}` |

Gunakan folder **Student quiz** dalam [koleksi Postman](postman/Kekoding.postman_collection.json). Ambil `quiz_id` dari `data.chapters[].quizzes[]` pada detail kelas. Ambil `question_id` dan `option_id` melalui endpoint soal. Untuk kuis lima soal, kirim lima pasangan ID; contoh bentuk body:

```json
{
  "submission_id": "6be480e7-6df4-43bc-883a-52d9f4759c71",
  "answers": [
    { "question_id": 1, "option_id": 2 },
    { "question_id": 2, "option_id": 7 }
  ]
}
```

ID di atas hanya contoh bentuk, ganti dengan ID database. API lama tetap menerima jawaban sebagian dan menganggap yang kosong salah; antarmuka kuis baru mewajibkan seluruh soal terjawab. Percobaan tanpa UUID tetap didukung untuk klien lama.

UUID baru digunakan untuk percobaan baru. Jika koneksi terputus setelah submit, kirim ulang UUID yang sama beserta jawaban semula: server mengembalikan hasil percobaan yang sama dengan HTTP `200`; percobaan baru menghasilkan `201`. Keunikan dibatasi pada akun dan kuis. Nilai maupun kunci yang dikirim klien tidak digunakan untuk penilaian. Ringkasan riwayat tidak mengandung pembahasan; endpoint hasil memeriksa pemiliknya.

## Draf dan kondisi gagal

Draf jawaban berada di `sessionStorage`, dipisahkan berdasarkan pengguna/kuis. Refresh pada tab yang sama menyediakan **Lanjutkan kuis**. Draf belum dikirim tidak disimpan ke server dan tidak berpindah perangkat; hasil yang berhasil dikirim disimpan ke database.

Setelah pengiriman yang belum terkonfirmasi, pilihan dikunci supaya pengiriman ulang memeriksa jawaban yang sama. **Periksa hasil pengiriman** menggunakan UUID semula. Respons validasi `422` membuka pilihan agar dapat diperbaiki. Kegagalan memuat soal/riwayat dapat dicoba kembali. Token kedaluwarsa mengalihkan pengguna ke login; admin hanya melihat keterangan pratinjau tanpa mengambil riwayat student.

## Pemeriksaan lokal

- **20 tes backend / 396 assertions** lulus untuk kuis, learning, konten HTML, dan playground pada SQLite in-memory.
- Browser dengan Laravel/MySQL nyata memeriksa enrollment dari panel, pemulihan draf setelah refresh, nilai 80% dan 100%, pembahasan, hasil setelah reload, enam percobaan dengan pagination, serta pengiriman ulang sesudah respons hilang tanpa duplikasi.
- Browser memeriksa keyboard radio, guard soal belum lengkap, gagal soal/riwayat lalu retry, validasi gagal lalu diperbaiki, sesi kedaluwarsa, pratinjau admin, dan scroll soal/hasil di HP.
- Lebar 320, 390, 768, 1024, dan 1440 piksel tidak menyebabkan overflow dokumen. Tema terang/gelap diperiksa. Akun dan hasil QA sementara sudah dihapus.
- Migration dan empat kuis sudah dipasang di MySQL lokal. Build produksi React berhasil; peringatan ukuran bundle utama Vite masih ada.
