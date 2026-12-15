# Halaman Belajar Lesson Kekoding

Pembaruan 8 Desember 2026. Halaman ini memakai materi yang tersimpan di database, termasuk 16 lesson kelas HTML dan empat kuis evaluasi. Rutenya `/courses/{course}/chapters/{chapter}/lessons/{lesson}` dan aksesnya memerlukan login serta email terverifikasi. Susunan terbaru tersedia di [panduan kelas HTML](HTML_FOUNDATIONS.md#urutan-lengkap).

Lihat juga [ringkasan workspace dan pemeriksaan terbaru](LEARNING_WORKSPACE.md).

Kelas Pengenalan HTML menyediakan 48 aktivitas dalam 16 lesson. Lesson interaktif memerlukan seluruh langkah lulus sebelum tombol selesai dapat dipakai; mode belajar berurutan juga diperiksa pada API. Lihat [GUIDED_LESSONS.md](GUIDED_LESSONS.md).

## Cara memakai

1. Buka kelas, lalu pilih **Ikuti kelas**. Pengguna yang sudah mengikuti kelas memakai **Lanjut belajar**.
2. Baca penjelasan dan coba contoh kode. Tombol **Salin kode** menyalin kode asli tanpa nomor baris. **Coba di web** membuka contoh HTML/CSS dalam editor pada lesson yang sama; tekan **Jalankan** untuk melihat hasil.
3. Buka **Daftar materi** pada toolbar untuk melihat kurikulum dan progres. Daftar muncul sebagai drawer pada desktop maupun HP; memilih lesson menutup drawer.
4. Setelah membaca dan mengerjakan latihan, tekan **Tandai selesai**. Penanda lesson dan persentase progres mengikuti respons backend.
5. Gunakan **Tandai belum selesai** untuk membatalkan penyelesaian. Navigasi **Sebelumnya/Berikutnya** dapat dipakai tanpa otomatis menandai materi selesai.
6. Saat kembali ke kelas atau beranda, lanjut belajar mengutamakan lesson terakhir yang dikunjungi dan belum selesai. Jika lesson terakhir sudah selesai/tidak tersedia, sistem memilih lesson belum selesai sesuai urutan kurikulum.
7. Buka **Evaluasi bab** di kurikulum untuk mengerjakan kuis setelah materi bab. Hasil, pembahasan, dan percobaan sebelumnya tersedia dalam panel kuis. Lihat [panduan kuis](CHAPTER_QUIZZES.md); nilai kuis tidak otomatis menandai lesson selesai.
8. Gunakan tab atau tombol **AI Mentor** untuk bertanya tentang lesson, meminta ringkasan, atau mencari petunjuk. **Tanya AI tentang kode** di editor melampirkan snapshot tab aktif; request dikirim setelah tombol kirim ditekan. Lihat [panduan mentor dan status layanan](LESSON_MENTOR.md).

Pengguna terverifikasi yang membuka URL lesson secara langsung tetap dapat membaca materi. Jika belum mengikuti kelas, tombol **Ikuti kelas** tersedia untuk mulai menyimpan progres. Administrator membaca sebagai pratinjau tanpa membuat enrollment atau kunjungan student.

## Susunan ruang belajar

Ruang belajar memakai pola materi–editor–hasil yang terinspirasi [learning environment Codecademy](https://help.codecademy.com/hc/en-us/articles/1260803449210-Updates-to-our-Learning-Environment), dengan desain comic Kekoding: Papernotes, warna pastel, outline tegas, latar titik, dan shadow kecil. Kode memakai monospace. Kelas Pengenalan HTML kini memakai [aktivitas interaktif](GUIDED_LESSONS.md) dengan target struktur yang diperiksa oleh Laravel.

- Pada lebar minimal **1100 piksel**, materi berada di kiri, editor di tengah, dan hasil/AI di kanan. Setiap panel memakai sisa tinggi viewport dan memiliki area gulir sendiri. Navigasi lesson tetap terlihat di bawah.
- Tarik pemisah panel untuk mengubah lebar materi/hasil. Pengguna keyboard dapat memfokuskan pemisah lalu memakai panah kiri/kanan; Home mengembalikan ukuran awal. Pilihan ukuran disimpan dalam localStorage.
- Di bawah 1100 piksel, tombol **Materi / Kode / Hasil / AI Mentor** memilih panel aktif. Draf kode, hasil terakhir, pengerjaan kuis, dan riwayat jawaban AI pada lesson yang sama tetap disimpan di state ketika panel diganti. Menjalankan kode membuka panel Hasil.
- Tab **Materi / Evaluasi / Lampiran** menampilkan bagian lesson yang tersedia. Link evaluasi pada kurikulum langsung memilih tab Evaluasi. Tab file dan tab isi/output mendukung panah, Home, dan End.
- **Daftar materi** membuka dialog native dengan backdrop, kurikulum lipat per bab, penanda aktif/selesai, dan progres nyata. Escape atau silang menutup drawer dan mengembalikan fokus.
- AI memakai panel hasil yang sama melalui tab AI Mentor, tanpa menutupi editor atau tombol navigasi. Membuka AI dan melampirkan snapshot tidak mengirim generasi.
- Selesai/batal selesai, enrollment, visit, unduhan, dan kuis tetap menggunakan API Laravel yang sama. Perpindahan panel, menjalankan kode, dan navigasi berikutnya tidak menandai lesson selesai.
- Efek hover mengikuti reduced motion; tema terang/gelap mengambil token comic aplikasi.

## Peta file dan kode

| File | Fungsi |
| --- | --- |
| [`frontend/src/lesson-reader.jsx`](../frontend/src/lesson-reader.jsx) | Komponen `Lesson`, `LessonReader`, dan `CodeBlock`: memuat materi/kurikulum, render Markdown, sidebar, salin kode, unduh lampiran, dan navigasi. |
| [`frontend/src/lesson-reader.css`](../frontend/src/lesson-reader.css) | Gaya dasar materi, kode, kurikulum, serta kondisi loading/error. |
| [`frontend/src/learning-workspace.css`](../frontend/src/learning-workspace.css) | Workspace penuh, tiga panel, drawer, tab HP, desain comic, mode gelap, dan reduced motion. |
| [`frontend/src/learning-code-editor.jsx`](../frontend/src/learning-code-editor.jsx) | Editor CodeMirror 6 yang dimuat melalui lazy import, syntax highlighting HTML/CSS, riwayat per file, indentation, dan wrap. |
| [`frontend/src/lesson-learning.js`](../frontend/src/lesson-learning.js) | Hook `useLessonLearning`: enrollment, completion, pembatalan, retry, serta antrean pencatatan kunjungan. |
| [`frontend/src/api.js`](../frontend/src/api.js) | `request` untuk JSON; `requestFile` untuk unduhan berkas dengan Bearer token. |
| [`frontend/src/app.jsx`](../frontend/src/app.jsx) | Route terlindungi `RequireAccount`, shell pembaca, serta header komik pada route lesson. |
| [`frontend/src/catalog.jsx`](../frontend/src/catalog.jsx) | Ekspor halaman Kelas, Detail Kelas, dan Lesson. Implementasi pembaca berada di `lesson-reader.jsx`. |
| [`frontend/src/course-detail.jsx`](../frontend/src/course-detail.jsx) | Tombol ikut/lanjut kelas dan pemilihan lesson terakhir yang belum selesai. |
| [`backend/app/Http/Resources/EnrollmentResource.php`](../backend/app/Http/Resources/EnrollmentResource.php) | Respons progres, `completed_lesson_ids`, dan `last_lesson_id`. |
| [`backend/app/Services/StudentLearning.php`](../backend/app/Services/StudentLearning.php) | Perhitungan progres, penyimpanan kunjungan/penyelesaian, dan pemilihan lanjut belajar. |

`useState` menangani daftar materi HP, status salin/unduh, request, dan error. `useRef` memegang fokus judul, kunci request agar klik ganda tidak menyimpan dua kali, serta promise kunjungan. `useEffect` memuat data, membersihkan state autentikasi kedaluwarsa, dan mencatat kunjungan. Sesi diambil dari Zustand; tema tetap menggunakan Context yang sudah ada. Editor memakai dependensi CodeMirror 6. Rincian editor dan shortcut ada di [panduan playground](LESSON_PLAYGROUND.md).

## API yang dipakai

| Operasi | Endpoint |
| --- | --- |
| Kurikulum | `GET /api/v1/courses/{slug}` |
| Isi lesson | `GET /api/v1/courses/{course}/chapters/{chapter}/lessons/{lesson}` |
| Baca progres | `GET /api/v1/me/enrollments/{courseId}` |
| Ikuti kelas | `PUT /api/v1/me/enrollments/{courseId}` |
| Catat lesson yang dibuka | `POST /api/v1/me/enrollments/{courseId}/lessons/{lessonId}/visit` |
| Selesai | `PUT /api/v1/me/enrollments/{courseId}/lessons/{lessonId}/completion` |
| Batal selesai | `DELETE /api/v1/me/enrollments/{courseId}/lessons/{lessonId}/completion` |
| Lampiran | `GET /api/v1/attachments/{attachmentId}/download` |

Mengunjungi lesson menyimpan posisi pada server, bukan menyatakan lesson selesai. Pembaca menjadi tempat pencatatan visit; halaman detail hanya membuat enrollment dan mengarahkan ke lesson. Antrean visit per token/course menjaga request lesson lama yang lambat selesai sebelum request lesson terbaru. Promise yang sama dipakai ulang saat React Strict Mode menjalankan ulang effect, sehingga kunjungan awal tidak digandakan.

Posisi yang disimpan adalah **lesson terakhir**, bukan posisi scroll di dalam paragraf. Materi Markdown dan contoh kode ditampilkan sebagai teks. Contoh HTML/CSS dapat dicoba secara eksplisit melalui editor dengan pratinjau terisolasi. Lampiran diunduh dengan token yang sama dengan sesi pengguna. Lihat [panduan latihan dalam web](LESSON_PLAYGROUND.md) untuk penyimpanan kode dan batas pratinjau.

## Saat layanan gagal

- Isi/kurikulum gagal: halaman menampilkan kondisi gagal atau tidak ditemukan dengan tautan kembali. Kegagalan sementara menyediakan **Coba lagi**.
- Progres/penyelesaian gagal: materi tetap bisa dibaca, perubahan tidak diklaim tersimpan, dan tersedia retry.
- Visit gagal: pesan menjelaskan bahwa posisi belum tersimpan; **Coba simpan posisi** tidak membuat enrollment baru.
- Clipboard ditolak: pengguna diberi petunjuk menyalin kode secara manual.
- Token kedaluwarsa: sesi dibersihkan dan pengguna diarahkan ke login. Kewajiban verifikasi mengarahkan ke halaman verifikasi.

## Verifikasi lokal

Pemeriksaan workspace terbaru tersedia di [LEARNING_WORKSPACE.md](LEARNING_WORKSPACE.md#verifikasi). Catatan sebelum overhaul tiga panel: pemeriksaan ruang belajar 8 Desember 2026 menggunakan akun QA dan database lokal: ikut kelas, selesai/batalkan (1/16 = 6%), indikator sidebar, navigasi HP, mulai kuis, fokus setelah silang/Escape, serta pemisahan panel mentor/editor pada lebar 320/390/768/900/1100/1280/1440. Respons AI pada pemeriksaan layout dikendalikan di browser, bukan request provider baru. Regresi playground juga memverifikasi HTML/CSS, isolasi iframe, simpan/update, dan pemulihan dari MySQL. Akun serta data QA dibersihkan. Hasil pemeriksaan sebelumnya berikut ini tetap menjadi catatan historis.

- Browser dengan MySQL nyata: direct URL tanpa enrollment, ikut kelas, satu visit saat Strict Mode, salin kode, selesai/batal selesai, lanjut ke lesson terakhir belum selesai, navigasi lintas bab, batas lesson terakhir, dan penolakan guest. Persentase mengikuti jumlah lesson; pada kurikulum terbaru satu lesson selesai menghasilkan 1/16 (6%). Akun QA serta seluruh rekam belajarnya dibersihkan.
- Tampilan 320, 390, 600, 768, 900, 1024, dan 1440 piksel diuji tanpa overflow dokumen; daftar HP dan mode gelap diperiksa lewat screenshot.
- Respons API simulasi: completion retry, progres/visit gagal, lesson 404/503, verifikasi, unduhan terautentikasi, token kedaluwarsa, pratinjau admin, clipboard ditolak, Markdown berbahaya, dan antrean visit lambat.
- 9 tes backend terkait learning/kurikulum lulus dengan 150 assertions. Build produksi React lulus; peringatan bundle utama Vite masih ada.
