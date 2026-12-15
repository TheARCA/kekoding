# AI Mentor pada Halaman Lesson

Pembaruan 8 Desember 2026. AI Mentor adalah panel bantuan pada pembaca lesson untuk akun student. Panel menggunakan API Laravel dan layanan Gemini yang sudah tersedia; kunci API tetap berada di backend.

## Cara menggunakan

1. Login dengan akun student yang aktif dan email terverifikasi, lalu buka sebuah lesson.
2. Tekan tab **AI Mentor** di panel kanan atau tombol pada toolbar. Pada desktop minimal 1100 piksel, AI menggantikan panel Hasil tanpa menutupi editor. Di layar lebih kecil, pilih AI Mentor melalui navigasi panel. Silang atau Escape kembali ke Hasil. Membuka kurikulum memakai dialog terpisah; Escape pada dialog menutup kurikulum terlebih dahulu. Draf pertanyaan dan riwayat jawaban tetap tersedia ketika panel diganti selama lesson yang sama terbuka.
3. Pilih jenis bantuan:
   - **Materi**: tulis pertanyaan yang menyebutkan konsep yang belum jelas, atau pilih **Ringkas inti materi**.
   - **Kode**: aktifkan tab HTML/CSS di editor, pilih **Ambil kode editor**, lalu **Jelaskan kode**. Tombol **Tanya AI tentang kode** di toolbar editor langsung membuka panel dengan cuplikan tab yang sedang aktif.
   - **Petunjuk**: ceritakan apa yang sudah dicoba dan bagian yang masih sulit. Kode boleh dilampirkan. Jawaban diarahkan menjadi petunjuk konseptual dan langkah kecil berikutnya.
4. Periksa penjelasan melalui kode dan latihanmu. Panel tidak mengubah editor atau menjalankan jawaban AI.

Membuka panel, berganti mode, dan melampirkan kode tidak mengirim request generasi. Permintaan dikirim setelah pengguna menekan tombol bantuan/kirim. Cuplikan diambil dari kode yang sedang diedit, termasuk perubahan yang belum disimpan. **Ambil kode terbaru** memperbarui snapshot; perubahan pada cuplikan AI hanya memengaruhi pertanyaan tersebut.

Panel menyimpan empat jawaban terbaru di memori selama lesson masih terbuka. Menutup panel mempertahankan isi; pindah lesson, keluar akun, atau refresh membersihkannya. **Hapus jawaban** membersihkan tampilan sesi tanpa menghapus catatan pemakaian backend. Setiap permintaan memakai pertanyaan saat itu serta konteks lesson; riwayat tanya-jawab sebelumnya tidak diteruskan sebagai percakapan ke provider. Sebutkan konsep atau bagian kode secara jelas pada setiap pertanyaan.

## Data dan batas masukan

| Data | Batas |
| --- | --- |
| Pertanyaan materi / pertanyaan tentang kode | 1.500 karakter; pertanyaan tentang kode boleh kosong. |
| Kesulitan untuk petunjuk | 1.000 karakter. |
| Cuplikan HTML/CSS atau percobaan latihan | 12.000 karakter. |
| Materi dari database yang dikirim sebagai konteks | Maksimal 12.000 karakter. |

Kode editor yang lebih panjang tidak dipotong diam-diam. Panel memperlihatkan kondisi terlalu panjang dan meminta pengguna memilih cuplikan sebelum mengirim. Cuplikan dapat dilihat dan diedit melalui bagian **Lihat kode**. Perubahan di sana tidak mengganti kode playground.

Materi, pertanyaan, dan cuplikan yang dilampirkan diteruskan ke Gemini ketika bantuan diminta. Backend mengambil materi dari lesson dan kelas berstatus published, bukan dari field konten yang dikirim klien. Konteks tidak memuat soal/kunci kuis, jawaban evaluasi, atau kasus uji privat.

## Peta file dan bagian kode

| File | Peran |
| --- | --- |
| [`frontend/src/lesson-mentor.jsx`](../frontend/src/lesson-mentor.jsx) | Komponen `LessonMentor`, mode bantuan, snapshot kode, request, pembatas klik ganda, empat jawaban terbaru, cooldown, retry manual, fokus, dan penutupan panel. `Answer` merender bentuk jawaban masing-masing tugas; `Text` menampilkan token kode tanpa HTML aktif. |
| [`frontend/src/lesson-mentor.css`](../frontend/src/lesson-mentor.css) | Panel tetap, tombol pembuka, komposisi jawaban/form, lampiran lipat, tema terang/gelap, dan batas layar kecil. |
| [`frontend/src/lesson-reader.jsx`](../frontend/src/lesson-reader.jsx) | Menyediakan identitas lesson/token, ref kode aktif, pembukaan dari editor, pemasangan khusus student, dan pengalihan autentikasi. |
| [`frontend/src/lesson-playground.jsx`](../frontend/src/lesson-playground.jsx) | Mengisi `draftRef` ketika HTML/CSS atau tab aktif berubah. Tombol bantuan membentuk snapshot tanpa menyimpan atau mengirimnya ke provider. |
| [`frontend/src/api.js`](../frontend/src/api.js) | Request Bearer melalui backend; `ApiError.retryAfter` membawa header cooldown dari API. |
| [`backend/routes/api.php`](../backend/routes/api.php) | Menambahkan `lesson-question` dan `lesson-hint` pada rute AI student yang dilindungi autentikasi, verifikasi, izin, serta throttle. |
| [`backend/app/Http/Controllers/Api/Student/AiTutorController.php`](../backend/app/Http/Controllers/Api/Student/AiTutorController.php) | Validasi masukan, konteks lesson published, pertanyaan/petunjuk, dan konteks lesson opsional untuk penjelasan kode. |
| [`backend/app/Enums/AiTask.php`](../backend/app/Enums/AiTask.php) | Instruksi dan JSON Schema untuk penjelasan materi, petunjuk, ringkasan, dan penjelasan kode. Instruksi petunjuk menghindari solusi utuh/jawaban akhir. |
| [`backend/app/Services/LearningAi.php`](../backend/app/Services/LearningAi.php) | Layanan bersama, validasi hasil, penanganan provider, dan pencatatan penggunaan. |
| [`backend/app/Services/GeminiService.php`](../backend/app/Services/GeminiService.php) | Koneksi Gemini di server, timeout, pemilihan key, dan cooldown provider. |
| [`backend/app/Providers/AppServiceProvider.php`](../backend/app/Providers/AppServiceProvider.php) | Batas request AI per pengguna dan seluruh aplikasi. |
| [`backend/bootstrap/app.php`](../backend/bootstrap/app.php) | Mempertahankan spasi/indentasi pada field kode, termasuk `attempt`. |
| [`backend/tests/Feature/LessonMentorTest.php`](../backend/tests/Feature/LessonMentorTest.php) | Konteks server, tanpa kunci kuis, izin/verifikasi, batas input, format jawaban, rate limit, dan log. |

`useState` menyimpan mode, pertanyaan per mode, lampiran, jawaban, pending, dan waktu tunggu. `useRef` menyimpan kode aktif tanpa membuat seluruh pembaca dirender ulang pada setiap ketikan, mengunci request ganda, serta memegang fokus/AbortController. `useEffect` memperbarui snapshot, membersihkan request saat pindah lesson, menangani Escape, dan menghitung cooldown. Zustand tetap mengelola akun; tema memakai Context aplikasi yang sudah ada. Tidak ada dependensi npm atau migration tambahan.

## Kontrak API

Semua endpoint di bawah memakai `Authorization: Bearer <token>` untuk akun aktif terverifikasi dengan izin `learning.access`. Akses AI lesson mengikuti akses baca materi; enrollment tidak diwajibkan.

| Endpoint | Body | Bentuk `data` pada respons sukses |
| --- | --- | --- |
| `POST /api/v1/me/ai/lesson-question` | `lesson_id`, `question` | `explanation`, `steps[]`, `check_question` |
| `POST /api/v1/me/ai/lesson-summary` | `lesson_id` | `summary`, `key_points[]` |
| `POST /api/v1/me/ai/lesson-hint` | `lesson_id`, `difficulty`, opsional `attempt`/`language` | `hint`, `next_step` |
| `POST /api/v1/me/ai/explain-code` | `code`, opsional `lesson_id`/`language`/`question` | `summary`, `steps[]` |

API penjelasan kode lama tetap dapat dipakai tanpa lesson_id. Jika lesson_id diberikan, lesson dan kelasnya harus published; konteks yang sah dilampirkan oleh server. Body yang dicontohkan dalam [koleksi Postman](postman/Kekoding.postman_collection.json) menggunakan variable lesson_id dan student_token. Tiga request baru ada di **AI Integration → Student assistant**: **Ask about current lesson**, **Get lesson practice hint**, dan **Explain editor HTML or CSS**.

Hasil wajib lolos JSON Schema dan validasi panjang/tipe sebelum dikembalikan. Browser merender string sebagai teks dan token kode yang di-escape; tidak memakai `dangerouslySetInnerHTML` atau mengeksekusi respons AI. Kualitas isi tetap perlu diperiksa melalui materi dan latihan; instruksi model bukan jaminan semantik bahwa setiap jawaban benar.

## Pembatasan dan kegagalan

`AI_REQUESTS_PER_USER_PER_MINUTE` dan `AI_REQUESTS_PER_PROJECT_PER_MINUTE` mengatur throttle Laravel. Bawaan konfigurasi adalah 5 request per pengguna dan 15 request seluruh aplikasi per menit; nilai pada environment dapat berbeda. Setiap tugas AI berbagi batas yang sama. Batas provider tetap berlaku terpisah.

- **429**: panel membaca `Retry-After`, menampilkan waktu tunggu, dan menonaktifkan kirim/retry sementara. Setelah waktu habis, pengguna memilih retry sendiri.
- **502**: respons provider tidak cocok dengan format yang diminta; jawaban tidak ditampilkan sebagai hasil valid.
- **503 provider**: backend mencoba ulang maksimal dua kali dengan jeda 1 lalu 2 detik ditambah jitter, memakai key yang sama. Seluruh percobaan dan jeda berbagi batas `GEMINI_TIMEOUT_SECONDS`; `Retry-After` yang melampaui sisa waktu menghentikan retry. Jika tetap gagal, panel menyediakan retry manual. Gangguan jaringan tidak diulang otomatis.
- **404**: lesson/kelas sudah tidak tersedia; panel meminta halaman dimuat ulang.
- **401 / verifikasi diperlukan**: pembaca meneruskan ke login atau verifikasi dan memisahkan data dari sesi lama.

Panel tidak mengirim ulang generasi secara otomatis. Menutupnya ketika request berjalan tetap membiarkan request selesai selama lesson masih sama. Pindah lesson membatalkan fetch browser; proses yang sudah diterima provider mungkin tetap berjalan. Backend mencatat metadata penggunaan, model, status, durasi, dan token jika disediakan; log tersebut tidak menyimpan pertanyaan atau kode.

Retry backend khusus HTTP provider 503, maksimal tiga percobaan total untuk satu request aplikasi. HTTP 429 tetap memakai cooldown tanpa berpindah key untuk retry; 400/403/404 dan output tidak valid juga tidak diulang. Satu request aplikasi dapat menghasilkan hingga tiga request provider, sehingga batas kuota provider tetap perlu diperhitungkan. Rujukan: [strategi retry Gemini](https://aistudio.google.com/docs/troubleshooting#retry-strategy).

Kuota Gemini berlaku per proyek, sehingga beberapa key tidak dianggap menambah kuota proyek. Mekanisme cooldown bersama yang sudah ada tetap digunakan. Rujukan: [batas penggunaan Gemini](https://aistudio.google.com/docs/rate-limits) dan [structured outputs](https://aistudio.google.com/docs/structured-output).

## Hasil pemeriksaan lokal

- **33 tes backend / 527 assertions** lulus untuk AI, kurikulum, learning, kuis, dan playground. Respons Gemini pada tes backend dikendalikan dengan HTTP fake; tidak menghabiskan kuota sungguhan.
- Browser memakai akun/database lokal dan respons AI terkontrol untuk memeriksa semua mode, snapshot HTML/CSS yang belum disimpan, kode terlalu panjang tanpa pemotongan, penyuntingan cuplikan yang tidak mengubah editor, escaping HTML, keyboard tab/Escape, retry, cooldown, klik ganda, sesi, dan pemisahan lesson/admin.
- Panel diuji pada lebar 320, 390, 768, 1024, dan 1440 piksel, tinggi layar pendek, dan mode gelap. Regresi playground dengan MySQL nyata tetap lulus untuk jalankan HTML/CSS, isolasi frame, simpan/update, dan pemulihan server.
- Uji provider sebelumnya: daftar model memberikan HTTP 200 dan model yang dikonfigurasi mendukung generateContent. Dua request generasi melalui Laravel saat itu tercatat gagal 503. Status aplikasi perlu dibedakan dari status provider: `GeminiService` mengubah respons provider gagal selain 429 menjadi HTTP aplikasi 503.

### Pemeriksaan lanjutan Gemini — 7 Desember 2026

- Konfigurasi model tetap `gemini-3.5-flash-lite`; tidak mengganti key, model, atau kode service.
- Satu request generasi kecil langsung ke Gemini menggunakan key server: **HTTP 200**, respons memiliki konten, `finishReason=STOP`.
- Satu request melalui `GeminiService::generate` untuk tugas `explain-code` dengan cuplikan `<h1>Hello World!</h1>`: **berhasil**, JSON lolos `AiOutput::valid`; metadata 46 input tokens dan 99 output tokens.
- Uji tersebut memverifikasi koneksi provider serta service/validasi output aplikasi. Belum menguji alur browser, middleware endpoint, seluruh tugas, atau seluruh key dalam pool. Tidak ada retry otomatis atau perubahan materi.
- Pembacaan enam log terbaru di database yang sedang terkonfigurasi menghasilkan daftar kosong; akar penyebab kegagalan historis belum dapat dikonfirmasi ulang dari database ini.
- Percobaan awal dalam sandbox gagal mengakses jaringan. Setelah akses jaringan disetujui, kedua uji di atas berhasil; kegagalan socket sandbox tidak dihitung sebagai respons error Gemini.
- Jika 503 muncul lagi, periksa `ai_usage_logs.outcome` dan `provider_status` terlebih dahulu. Untuk `provider_error`, HTTP 503 aplikasi saja tidak cukup untuk membedakan kesalahan request/key/model dengan gangguan provider. Dokumentasi retry resmi: [Gemini troubleshooting](https://aistudio.google.com/docs/troubleshooting#retry-strategy).
- Akun QA serta data sementara sudah dibersihkan. Build produksi React berhasil; peringatan ukuran bundle utama Vite masih ada.

### Verifikasi Explain AI melalui web — 7 Desember 2026

- Alur yang diuji: isi editor HTML → **Tanya AI tentang kode** → cuplikan masuk ke panel **Kode** → **Jelaskan kode** → `POST /api/v1/me/ai/explain-code` → Gemini → validasi → jawaban tampil di browser.
- Uji web pertama mendapat HTTP aplikasi 503; log sementara mengonfirmasi `outcome=provider_error`, `provider_status=503`. Ini membuktikan gangguan provider memang terjadi pada pengujian tersebut.
- Setelah penambahan retry terbatas pada `GeminiService`, uji web berikutnya berhasil HTTP 200; ringkasan dan empat langkah tampil, tanpa page error. Log mencatat `task=explain-code`, `outcome=success`, `provider_status=200`. Keberhasilan uji live tidak membuktikan bahwa retry terpakai pada request tersebut; jalur retry diverifikasi melalui HTTP fake.
- **13 tes / 127 assertions** lulus untuk `LearningAiTest` dan `LessonMentorTest`, memakai SQLite in-memory dan HTTP fake. Tes mencakup pemulihan setelah dua 503 dengan key yang sama, batas tiga percobaan, kegagalan permanen, `Retry-After` melebihi anggaran waktu, cooldown 429, serta alur AI lain yang sudah ada.
- Akun QA, token, dan log/data miliknya dibersihkan. Akun pengguna dan materi tidak diubah. Uji live tetap terbatas pada `explain-code`, bukan seluruh fitur/key.
