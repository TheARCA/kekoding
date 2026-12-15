# Operasional rilis Kekoding

Diperbarui 12 Desember 2026. Situs aktif di https://kekoding.my.id. Rilis aktif: Belajar HTML dengan tiga lesson, 29 aktivitas, dua kuis wajib lulus dan proyek mini; editor sesuai bahasa aktivitas, progres berurutan, profil, AI Mentor dan Studio. Gaya comic tetap dipakai. Modul backend lain tidak otomatis berarti sudah memiliki halaman pengguna.

## Bagian yang disiapkan

| Kebutuhan | Implementasi |
| --- | --- |
| Sesi browser | Sanctum stateful + cookie HttpOnly, SameSite=lax, Secure di produksi; CSRF pada seluruh perubahan. Login web tidak menerbitkan PAT. |
| Postman | Login tanpa header X-Kekoding-Client:web tetap menghasilkan Bearer token. Jangan memakai akun admin pada environment yang dibagikan. |
| Media | Studio → Media, upload privat PDF/PNG/JPEG, metadata, preview gambar, unduh dan hapus; lesson → Media & lampiran. |
| Kuis | Lesson → Evaluasi bab, soal/pilihan/pembahasan, nilai lulus, publikasi; riwayat jawaban pelajar tetap terpisah. |
| AI Studio | Generasi lesson/kuis/contoh/ringkasan/SEO, perbaikan draf, persetujuan/penolakan. Lesson/kuis yang disetujui dapat dijadikan konten draft secara idempoten. Ringkasan, contoh dan SEO disalin ke editor agar tidak menimpa materi otomatis. |
| Pengelolaan akun | Studio → Pengguna: pencarian, nama, peran, penangguhan. Backend menjaga minimal satu admin aktif dan relasi saat penghapusan. |
| Situs | Studio → Pengaturan dan Log aktivitas. Secret SMTP/CAPTCHA/AI tetap konfigurasi server. |
| SEO | HTML awal halaman publik memiliki metadata Laravel. Sitemap hanya memuat halaman publik/kelas. Halaman privat noindex; alamat tidak dikenal dan Studio tanpa izin mendapat 404 generik. |
| Informasi pengguna | /privacy dan /terms; email bantuan dari APP_CONTACT_EMAIL. |
| Shared hosting | Satu origin React + Laravel, source/media/.env di luar public_html. Runner Node server dinonaktifkan; latihan HTML/CSS tetap berjalan di browser. |

## File utama

- backend/app/Http/Controllers/Api/AuthController.php, PasswordController.php, config/sanctum.php: sesi dan autentikasi API.
- frontend/src/api.js, session.js, app.jsx: CSRF/cookie, pemulihan sesi dan routing.
- frontend/src/studio-learning-admin.jsx, studio-release.css: media, lampiran, kuis.
- frontend/src/studio-operations.jsx: pengguna/pengaturan/log.
- frontend/src/studio-ai.jsx; backend/app/Http/Controllers/Api/Admin/ApplyAiDraftController.php: generasi/tinjauan/penerapan AI.
- backend/app/Http/Controllers/SpaController.php, SitemapController.php; backend/app/Http/Middleware/SecurityHeaders.php: HTML awal, sitemap dan header keamanan.
- backend/app/Console/Commands/CheckEnvironment.php, ContentSnapshot.php, CreateProductionAdmin.php: pemeriksaan produksi, pemindahan konten dan pembuatan admin.
- deploy/build-release.ps1, stage-release.cjs, rumahweb/: pembuatan paket dan template hosting.
- docs/postman/: koleksi dan environment untuk API.

## Batas verifikasi

Uji lokal memakai akun sementara dan database pengujian terpisah. Koneksi akun hosting, SSL, penerimaan email, CAPTCHA hostname produksi, kapasitas hosting dan keberhasilan provider AI live harus diperiksa saat deploy. SMTP kini tersedia dan autentikasinya telah diuji di lokal tanpa mengirim pesan. reCAPTCHA v2 domain produksi sudah dipasang pada 12 Desember 2026. Preflight sengaja menolak produksi sampai nilainya lengkap. Audit dependensi adalah pemeriksaan advisori tercatat, bukan jaminan tanpa kerentanan.

## Backup sebelum pembaruan berikutnya

1. Aktifkan maintenance melalui `php artisan down`; backup database produksi lewat cPanel/phpMyAdmin dan simpan di luar public_html. Snapshot konten JSON bukan backup akun/progres.
2. Backup backend/.env, storage/app/private/media, source rilis dan public_html (termasuk blok PHP handler cPanel). Jaga akses backup karena berisi secret/data.
3. Simpan tanggal, versi PHP, checksum paket dan versi migrasi. Jangan menjalankan migrate:fresh atau seeder demo di produksi.
4. Unggah source/aset baru; jalankan `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan config:cache`; uji saat maintenance dengan akses operator. Setelah lulus, `php artisan up`.
5. Rollback: maintenance, pulihkan source/aset serta DB dan media dari backup yang cocok, hapus cache konfigurasi lalu bangun ulang. Rollback database dapat kehilangan aktivitas setelah waktu backup; putuskan pemulihan dengan memperhatikan data terbaru. Jangan mengandalkan migrate:rollback untuk semua perubahan skema.

## Perawatan hosting

- Pantau error 5xx, kegagalan email/AI dan disk; jangan memuat secret atau isi percakapan ke log.
- Jadwalkan backup cPanel dan uji restore di database terpisah. Simpan backup terenkripsi di perangkat pemilik.
- Session file memakai garbage collection Laravel; atur cron `php artisan auth:clear-resets` harian untuk token reset yang kedaluwarsa. Gunakan path PHP/artisan absolut akun hosting.
- Periksa pembaruan PHP, Composer/npm audit dan dependency lock secara berkala. Lakukan pembaruan di lokal, uji, lalu buat paket baru.
- Rotasi key yang pernah terekspos; penyimpanan dalam ZIP privat tidak menggantikan pembatasan key dan pengamanan akun penyedia.

Rujukan autentikasi: [Laravel Sanctum](https://laravel.com/docs/12.x/sanctum), [session Laravel](https://laravel.com/docs/12.x/session).
