# Kekoding Studio — pengelolaan konten

Pembaruan rilis 8 Desember 2026: menu Media, Asisten AI, Pengguna, Pengaturan dan Log aktivitas sudah tersedia. Editor lesson mempunyai tab aktivitas, materi, media/lampiran, dan evaluasi bab. Panduan tambahan: [operasional rilis](RELEASE_OPERATIONS.md).

Pembaruan 8 Desember 2026: form kelas menyediakan **Alur belajar → Belajar berurutan**. Halaman lesson kini mempunyai tab **Aktivitas interaktif** untuk pertanyaan, latihan HTML, pemeriksaan, urutan, pratinjau, draft dan publikasi. Lihat [panduan penyusun aktivitas](STUDIO_ACTIVITIES.md).

Pembaruan 8 Desember 2026. Studio tersedia di `/studio` untuk administrator aktif dengan email terverifikasi. Tahap ini menghubungkan pengelolaan kelas, bab, lesson, kategori, dan bahasa ke API Laravel yang sudah tersedia. Hosting belum diubah.

## Fitur yang sudah berjalan

| Menu | Kemampuan |
| --- | --- |
| Ringkasan | Statistik pengguna, kelas terbit, enrollment, dan jumlah draf AI dari backend. |
| Kelas | Daftar dengan pagination dan filter status, tambah/edit/hapus, kategori, banyak bahasa, tingkat kesulitan, slug, deskripsi, serta terbitkan/jadikan draft. |
| Kurikulum kelas | Daftar bab dengan pagination; tambah/edit/hapus bab dan nilai posisi urutan. |
| Lesson dalam bab | CRUD informasi/referensi, tab penyusun aktivitas, pratinjau pelajar, draft/publikasi aktivitas dan publikasi lesson. |
| Kategori | Daftar, pagination, tambah/edit/hapus nama, slug, dan deskripsi. |
| Bahasa | Daftar, pagination, tambah/edit/hapus nama, slug, dan deskripsi. |

Kategori/bahasa tidak memiliki status publikasi. Bab juga tidak memiliki status draft/terbit sendiri; status berada pada kelas dan lesson. Kelas atau lesson baru selalu draft sesuai aturan backend.

## Cara membuat kelas sampai dapat dibaca

1. Masuk melalui halaman login memakai akun admin. Buka menu **Studio**.
2. Siapkan **Kategori** dan **Bahasa** bila belum tersedia. Bahasa pada kelas boleh lebih dari satu.
3. Buka **Kelas → Buat kelas**. Isi judul, deskripsi, kategori, tingkat, dan bahasa. Slug boleh kosong pada pembuatan agar dibuat otomatis oleh Laravel. Tekan **Simpan draft**.
4. Setelah kelas dibuat, tab **Kurikulum** terbuka. Pilih **Tambah bab**, isi judul serta posisi, lalu **Simpan bab**.
5. Pada halaman bab, pilih **Tambah lesson**. Isi judul dan posisi lalu simpan draft. Untuk lesson interaktif, susun melalui tab **Aktivitas interaktif** dan terbitkan aktivitas. Materi Markdown menjadi referensi opsional; lesson bacaan biasa tetap memerlukan materi.
6. Simpan lesson sebagai draft, lalu pilih **Terbitkan** setelah isi siap. Publikasi kosong ditolak oleh validasi Laravel. Perubahan yang belum disimpan harus disimpan sebelum publikasi diubah.
7. Kembali ke informasi kelas dan pilih **Terbitkan**. Lesson hanya bisa diakses pelajar jika kelas induk serta lesson berstatus terbit. Gunakan **Lihat kelas** untuk membuka detail kelas yang sudah terbit.
8. **Jadikan draft** menyembunyikan kelas/lesson dari akses publik sesuai backend. Tanggal publikasi pertama dan alamat yang sudah dikunci tetap dipertahankan.

Posisi harus berupa bilangan bulat positif. Urutan mengikuti posisi dan ID jika dua nilai posisi sama; belum ada drag-and-drop. Chapter/lesson diakses dengan ID admin, sedangkan URL pelajar memakai slug.

## Perlindungan data dan draf

- Studio memeriksa akun lewat `/auth/me` sebelum membuka ruang kerja. Role yang disimpan di browser bukan sumber otorisasi. Laravel tetap memeriksa token, status, verifikasi, dan izin `content.manage` pada setiap operasi konten.
- Guest, student, sesi kedaluwarsa, dan penolakan akun pada pintu masuk Studio memakai tampilan **404 — Halaman tidak ditemukan**, sama dengan URL halaman tidak dikenal. Halaman tidak menyebut akses administrator atau mengarahkan guest/student ke login dari URL Studio. HTTP 401 tetap membersihkan sesi. Admin sah yang perlu verifikasi tetap diarahkan ke verifikasi; kegagalan operasi admin seperti 403/409/422 tetap ditangani sesuai respons API.
- Tampilan 404 tersebut berada di React. Ini tidak mengubah status HTTP dokumen SPA yang disajikan Vite/static hosting, dan tidak mengganti kontrak 401/403 pada endpoint API. Otorisasi Laravel tetap menjadi batas akses data, bukan teks halaman 404.
- Formulir menampilkan perubahan belum disimpan dan menyimpan draf pada `sessionStorage`, dipisahkan menurut user serta endpoint. Draf dipulihkan jika nilai awal server masih cocok dengan baseline draf. Draf ini lokal pada tab/browser, bukan backup atau penyimpanan server. Jika data server berubah, jangan mengandalkan pemulihan otomatis draf lama sebagai mekanisme kolaborasi; pengaturan aktivitas memiliki revisi dan arsip publikasi tersendiri sebagaimana dijelaskan dalam [panduan penyusun aktivitas](STUDIO_ACTIVITIES.md). Form informasi/kategori/bahasa tetap memakai baseline sebelumnya.
- Navigasi tautan dari formulir yang berubah dan penutupan/refresh tab diberi pemeriksaan perubahan belum disimpan. Browser dapat membatasi prompt bawaan. Navigasi back/forward SPA tidak diblokir khusus; pemulihan draf lokal membantu jika baseline masih cocok.
- Penyimpanan tidak diulang otomatis. Kegagalan jaringan/5xx dapat berarti hasil di server belum diketahui. Formulir mengunci pengiriman ulang dan meminta admin memeriksa daftar/server. Jika draf dengan baseline yang sama dipulihkan, **Gunakan data server** membuang draf lokal dan membuka pengeditan kembali berdasarkan data yang dimuat.
- Tombol hapus membuka dialog yang meminta nama/judul persis. Laravel dapat menolak penghapusan karena relasi atau riwayat belajar. Materi lama tidak dihapus oleh proses pembuatan Studio.
- Slug kelas dan lesson terkunci setelah publikasi pertama. Slug bab terkunci setelah lesson pertamanya diterbitkan. Resource bab menambahkan `slug_locked` khusus respons admin agar formulir dapat menonaktifkan field yang terkunci.
- Daftar pilihan kategori/bahasa mengambil seluruh halaman API (50 per request); opsi tidak dibatasi pada halaman pertama. Kegagalan mengambil opsi mengunci formulir kelas sampai data dapat dimuat.

## Peta kode

| Berkas | Tanggung jawab |
| --- | --- |
| [`frontend/src/studio.jsx`](../frontend/src/studio.jsx) | Gate akun, shell/sidebar admin, statistik, route internal, pemberitahuan, dan dialog hapus bersama. |
| [`frontend/src/studio-content.jsx`](../frontend/src/studio-content.jsx) | Daftar/pagination/filter, formulir CRUD, relasi bahasa/kategori, draf, pratinjau Markdown, publikasi, dan navigasi kelas → bab → lesson. |
| [`frontend/src/studio-common.jsx`](../frontend/src/studio-common.jsx) | Context Studio, request terautentikasi, pembatalan request, pemuatan opsi bertahap, state error, pagination, dan konfirmasi hapus. |
| [`frontend/src/studio.css`](../frontend/src/studio.css) | Tampilan komik admin, form/table, responsif, dialog, mode gelap, dan hover yang mengikuti reduced motion. |
| [`frontend/src/app.jsx`](../frontend/src/app.jsx) | Route `/studio/*`, shell komik, serta lazy import agar modul admin dimuat saat dibutuhkan. |
| [`frontend/src/code-editor.js`](../frontend/src/code-editor.js) | Tab/Shift+Tab pada editor Markdown; Escape lalu Tab untuk keluar dari editor. |
| [`backend/routes/api.php`](../backend/routes/api.php) | Middleware dan kontrak endpoint admin. |
| [`backend/app/Http/Controllers/Api/Admin/CourseController.php`](../backend/app/Http/Controllers/Api/Admin/CourseController.php) | CRUD kelas, relasi bahasa, dan publikasi. |
| [`backend/app/Http/Controllers/Api/Admin/ChapterController.php`](../backend/app/Http/Controllers/Api/Admin/ChapterController.php) | CRUD serta urutan bab. |
| [`backend/app/Http/Controllers/Api/Admin/LessonController.php`](../backend/app/Http/Controllers/Api/Admin/LessonController.php) | CRUD, urutan, dan publikasi lesson. |
| [`backend/app/Http/Controllers/Api/Admin/TaxonomyController.php`](../backend/app/Http/Controllers/Api/Admin/TaxonomyController.php) | CRUD kategori/bahasa. |
| [`backend/app/Http/Resources/ChapterResource.php`](../backend/app/Http/Resources/ChapterResource.php) | Respons bab termasuk informasi slug terkunci khusus admin. |

`useState` mengelola nilai form, pratinjau, status request, dan modal. `useEffect` memuat akun/data, memulihkan draf, serta memasang penjagaan perubahan. Context membagikan sesi, revision/refetch, notifikasi, dan aksi bersama. Zustand tetap menyimpan sesi, Context tema tetap dipakai. Tidak ada dependensi baru atau migrasi database untuk tahap Studio ini.

## Endpoint utama

- `/api/v1/admin/dashboard`: statistik.
- `/api/v1/admin/courses`: GET daftar, POST buat; `/{id}` GET/PATCH/DELETE; `/{id}/publish` dan `/{id}/unpublish` POST.
- `/api/v1/admin/courses/{course}/chapters`: GET/POST; `/admin/chapters/{id}` GET/PATCH/DELETE.
- `/api/v1/admin/chapters/{chapter}/lessons`: GET/POST; `/admin/lessons/{id}` GET/PATCH/DELETE; `/{id}/publish` dan `/{id}/unpublish` POST.
- `/api/v1/admin/categories` dan `/api/v1/admin/programming-languages`: GET/POST; `/{id}` GET/PATCH/DELETE.

## Verifikasi

- **16 tes backend / 336 assertions** lulus untuk `LearningContentTest` dan `AccountAuthorizationTest`, memakai SQLite in-memory; termasuk resource slug terkunci sebelum/sesudah publikasi.
- Browser dengan API dan MySQL nyata: buat/edit kategori, bahasa, kelas, bab, lesson; relasi bahasa; draf lokal setelah refresh; validasi publikasi kosong; Markdown/HTML berbahaya tidak dieksekusi; publikasi; slug terkunci; konflik hapus data yang dipakai; serta penghapusan melalui nama persis.
- Pemeriksaan lebar 320/390/768/1024/1440 dan mode gelap. Materi kelas HTML asli dibandingkan sebelum/sesudah dan tidak berubah. Semua data, akun, dan log aktivitas QA sementara dibersihkan.
- Respons kegagalan dikendalikan untuk memeriksa 503 yang mengunci pengiriman ulang, pemulihan draf, reset eksplisit ke server, 403, 401, verifikasi email, serta student nyata yang ditolak walau role browser dipalsukan menjadi admin.
- Build frontend menghasilkan chunk Studio terpisah. Peringatan ukuran bundle utama Vite yang sudah ada masih muncul.
- Pembaruan penyamaran halaman: pemeriksaan browser tambahan mencakup guest/student, role browser palsu, sesi kedaluwarsa, admin sah, route admin tak dikenal, kelas tidak ditemukan, serta tampilan HP/gelap. Respons API admin untuk student tetap ditolak tanpa data.

## Yang belum termasuk

Pengelolaan media/lampiran, contoh kode tersendiri, prasyarat kelas, form SEO khusus, kuis/opsi jawaban, AI generation/review, akun/role, site settings, roadmap, coding challenge, dan activity-log viewer masih menunggu UI lanjutan. Angka draf AI pada ringkasan bukan antarmuka review.
