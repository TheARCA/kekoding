# Audit integrasi backend dan frontend Kekoding

Audit awal: 7 Desember 2026 (Asia/Makassar). Status integrasi Studio diperbarui 8 Desember 2026; hasil koneksi layanan pada audit awal tetap merupakan catatan saat itu.

Audit ini memeriksa route Laravel, pemakaian API dari modul React yang terjangkau melalui `main.jsx`, konfigurasi layanan tanpa menampilkan rahasia, dan respons HTTP lokal. Keberadaan endpoint tidak berarti fitur tersebut sudah memiliki antarmuka atau sudah terbukti bekerja di hosting. Tidak ada implementasi fitur atau perubahan database dalam audit ini.

## Pembaruan rilis 8 Desember 2026

Media Library/lampiran, authoring kuis, pengguna/status/peran, pengaturan situs, log admin dan generasi/tinjauan AI kini terhubung ke Studio. Browser menggunakan cookie HttpOnly/CSRF; Postman tetap Bearer. Metadata HTML awal dan sitemap publik ditangani Laravel pada paket produksi. Generasi AI live terakhir berhasil HTTP 201 untuk draf SEO; ini menggantikan catatan kegagalan provider sebelumnya sebagai status uji terbaru. SMTP/CAPTCHA belum tersedia. Lihat [kesiapan rilis](RELEASE_READINESS.md) dan [operasional](RELEASE_OPERATIONS.md).

Tabel di bawah merupakan audit historis sebelum pekerjaan rilis. Fitur tambahan yang tetap belum memiliki UI: roadmap/referensi/global search, challenge server, daftar bookmark/catatan mandiri, editor prasyarat/contoh kode tersendiri, dan konfigurasi permission per peran. Modul ini tidak menjadi dependensi kelas HTML interaktif rilis pertama.

## Kesimpulan audit awal

Fondasi backend sudah tersedia untuk sebagian besar modul roadmap. Pada 8 Desember 2026, **Kekoding Studio** sudah menghubungkan CRUD kelas, bab, lesson, kategori, bahasa, dan publikasi kelas/lesson, selain statistik awal. Pengelolaan pengguna/media/kuis, review draf AI, serta modul pelajar tambahan masih memerlukan antarmuka. Rincian implementasi dan pemeriksaan: [Studio Admin](STUDIO_ADMIN.md).

## Yang sudah dipakai React

| Modul | Integrasi yang ditemukan |
| --- | --- |
| Akun | Registrasi, login/logout, profil, perubahan nama/password, forgot/reset password, dan alur verifikasi email. |
| Kelas | Daftar/detail kelas, pencarian khusus kelas, filter kategori/bahasa/tingkat, pagination, dan tampilan prasyarat. |
| Pembelajaran | Lesson, contoh kode, navigasi chapter/lesson, enrollment, pencatatan kunjungan, selesai/batalkan selesai, progres, dan lanjut belajar. |
| Dashboard pelajar | Statistik, kelas terakhir, aktivitas terakhir, dan materi untuk dilanjutkan dari `/me/dashboard`. |
| Kuis | Mengambil kuis, mengirim jawaban, menampilkan nilai, riwayat percobaan, dan review jawaban. |
| Playground | Mengambil, membuat, dan memperbarui simpanan HTML/CSS per lesson; hasil berjalan di iframe browser. |
| AI Mentor | UI untuk `lesson-question`, `lesson-summary`, `lesson-hint`, dan `explain-code`. Keberhasilan provider dipisahkan dari integrasi UI. |
| Lampiran | Unduhan lampiran dari halaman lesson. |
| Pengaturan publik/SEO | Homepage membaca site settings; `PageMeta` mengisi title, description, robots, canonical, dan Open Graph di browser. |
| Studio | Statistik; CRUD kategori/bahasa/kelas/bab/lesson, relasi bahasa, urutan, Markdown preview, dan publikasi kelas/lesson. |

## Backend tersedia, belum ada UI yang terhubung

| Kelompok | Pekerjaan yang belum terhubung |
| --- | --- |
| Studio: konten utama tersisa | Pengelolaan contoh kode tersendiri dan prasyarat kelas belum ada. CRUD kategori/bahasa/kelas/bab/lesson, posisi urutan, dan publikasi kelas/lesson sudah terhubung. |
| Studio: evaluasi | CRUD kuis, pertanyaan, opsi jawaban, coding challenge, starter code, dan test case. |
| Studio: media | Upload, library, metadata, preview, hapus media, serta pengaitan lampiran ke materi. Unduhan pelajar sudah terhubung. |
| Studio: akun | Pengelolaan pengguna, status akun, role, dan permission. Pemeriksaan hak akses API sudah ada; halaman pengelolaan belum ada. |
| Studio: AI | Generator konten, daftar/edit draf, review, approve/reject, dan penerapan hasil yang disetujui. Angka draf di dashboard belum merupakan alur review. |
| Studio: administrasi lain | Edit site settings/SEO, publikasi modul lanjutan, activity logs, roadmap/steps, serta resources/cheatsheets/glossary. Publikasi kelas/lesson sudah tersedia. |
| Bookmark dan catatan | Daftar/tambah/hapus bookmark dan CRUD catatan pribadi. Dashboard baru menampilkan jumlah bookmark. |
| Roadmap pelajar | Daftar/detail roadmap, progres, dan penyelesaian langkah. Ilustrasi roadmap di homepage bukan integrasi modul ini. |
| Coding challenge pelajar | Daftar/detail soal, editor, pengiriman solusi, hasil eksekusi test case, dan riwayat submission. Playground HTML/CSS yang ada merupakan fitur berbeda. |
| Referensi dan pencarian global | Resources, cheatsheets, glossary, serta `/search`. Pencarian kelas sudah ada. |
| Tugas AI tambahan | `explain-error`, `challenge-hint`, dan `code-review` belum ditawarkan di React. |

## Integrasi sebagian

- Dashboard menggunakan data agregat untuk statistik, aktivitas, enrollment, dan resume. Endpoint mandiri yang belum dipanggil bukan berarti fitur agregatnya tidak terhubung. Namun halaman riwayat/enrollment lengkap dengan pagination belum ada; dashboard hanya menampilkan subset terbaru.
- `recent_quiz_attempts` dan `recent_coding_submissions` dari dashboard belum ditampilkan di dashboard React. Riwayat kuis per lesson sudah tersedia.
- Playground belum mempunyai galeri workspace lintas lesson atau UI penghapusan simpanan. Editor saat ini berfokus pada HTML/CSS.
- Metadata SEO diubah oleh JavaScript browser. SSR/prerender belum diterapkan; hasil HTML awal untuk crawler perlu ditangani saat menyiapkan hosting.
- `frontend/src/learning-controls.jsx` tidak terjangkau dari entry point React pada saat audit. Pemanggilan API di file tersebut tidak dihitung sebagai fitur aktif.

## Layanan eksternal dan konfigurasi lokal

| Layanan | Hasil pemeriksaan |
| --- | --- |
| Database | Driver konfigurasi lokal MySQL. Health check sebelumnya dalam sesi audit ini berhasil dan controller menjalankan `SELECT 1`. |
| reCAPTCHA | Jalur UI dan verifikasi Laravel tersedia. Konfigurasi lokal saat audit: nonaktif, site key dan secret key belum terisi. Belum merupakan CAPTCHA aktif. |
| Email | Mailer `smtp`, host lokal, port 1025, tanpa username/password. Ini bukan bukti pengiriman ke inbox publik; koneksi SMTP dan penerimaan email belum diuji dalam audit ini. Siapkan SMTP hosting dan pengujian email verifikasi/reset sampai inbox. |
| Gemini | Uji lanjutan 7 Desember 2026: request kecil dan service berhasil. Uji web `explain-code` pertama mendapat provider 503; setelah penambahan retry terbatas, uji berikutnya berhasil HTTP 200 dengan jawaban tampil dan log sukses. Gangguan provider masih mungkin terjadi. Belum menguji seluruh tugas/key; lihat rincian terbaru di `LESSON_MENTOR.md`. |
| Google/GitHub/Discord | Tombol masih mock; tidak ditemukan route OAuth backend. Memerlukan implementasi backend dan frontend. |

## Masalah konkret: sitemap di origin frontend

Pada pemeriksaan HTTP awal dalam sesi audit:

| URL lokal | Hasil |
| --- | --- |
| `http://127.0.0.1:8000/api/v1/health` | HTTP 200, JSON status `ok`. |
| `http://127.0.0.1:5173/api/v1/health` | HTTP 200, JSON status `ok` melalui proxy Vite. |
| `http://127.0.0.1:8000/sitemap.xml` | HTTP 200, XML sitemap. |
| `http://127.0.0.1:5173/sitemap.xml` | HTTP 200, HTML aplikasi React, bukan XML. |

`frontend/vite.config.js` hanya mem-proxy `/api`. Sitemap di `backend/routes/web.php` belum diteruskan oleh origin frontend. Perlu proxy/reverse proxy yang sesuai untuk sitemap dan halaman sitemap saat deployment.

Setelah lingkungan eksekusi beralih ke pembatasan akses, percobaan ulang HTTP lokal ditolak oleh izin socket. Hasil HTTP di atas adalah hasil awal sesi, bukan keberhasilan percobaan ulang terakhir.

## Batas verifikasi tes

Percobaan suite backend dengan SQLite `:memory:` dan mailer `array` berhenti **sebelum tes dijalankan**: PHPUnit melaporkan bootstrap `vendor/autoload.php` tidak dapat dibaca. Pemeriksaan terpisah menunjukkan file ada dan bisa di-include oleh PHP, tetapi `is_readable()` bernilai false di lingkungan pemeriksaan saat ini. Tidak ada klaim suite penuh lulus dari percobaan ini; penyebab akses file perlu diselesaikan sebelum suite dapat divalidasi ulang. Database MySQL aplikasi tidak digunakan untuk percobaan suite tersebut.

## Peta kode

- Kontrak route: [`backend/routes/api.php`](../backend/routes/api.php), [`backend/routes/web.php`](../backend/routes/web.php).
- Route halaman React: [`frontend/src/app.jsx`](../frontend/src/app.jsx).
- Studio: [`frontend/src/studio.jsx`](../frontend/src/studio.jsx), [`frontend/src/studio-content.jsx`](../frontend/src/studio-content.jsx), [`frontend/src/studio-common.jsx`](../frontend/src/studio-common.jsx), dan [`docs/STUDIO_ADMIN.md`](STUDIO_ADMIN.md).
- Kelas/lesson: [`frontend/src/class-list.jsx`](../frontend/src/class-list.jsx), [`frontend/src/catalog.jsx`](../frontend/src/catalog.jsx), [`frontend/src/lesson-reader.jsx`](../frontend/src/lesson-reader.jsx).
- Dashboard: [`frontend/src/dashboard.jsx`](../frontend/src/dashboard.jsx), [`frontend/src/member-home.jsx`](../frontend/src/member-home.jsx).
- Profil: [`frontend/src/profile.jsx`](../frontend/src/profile.jsx).
- AI: [`frontend/src/lesson-mentor.jsx`](../frontend/src/lesson-mentor.jsx), [`docs/LESSON_MENTOR.md`](LESSON_MENTOR.md).
- Mock OAuth: [`frontend/src/social-auth.jsx`](../frontend/src/social-auth.jsx).
- SEO dan proxy: [`frontend/src/components.jsx`](../frontend/src/components.jsx), [`frontend/src/home.jsx`](../frontend/src/home.jsx), [`frontend/vite.config.js`](../frontend/vite.config.js).

## Urutan lanjutan yang disarankan

1. Studio lanjutan untuk media/lampiran, contoh kode, dan kuis. Pengelolaan kelas/chapter/lesson, kategori/bahasa, serta publikasinya sudah terhubung.
2. Studio untuk generate/review draf AI, pengguna, serta pengaturan situs.
3. Bookmark/catatan dan riwayat lengkap, lalu roadmap dan coding challenge pelajar.
4. Aktivasi layanan hosting: CAPTCHA, SMTP, pengujian Gemini, dan routing sitemap; jalankan ulang tes serta alur browser setelah pembatas akses terselesaikan.
