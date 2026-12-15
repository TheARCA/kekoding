# Kekoding — kesiapan rilis ke Rumahweb

Pembaruan 12 Desember 2026: bab aktif Belajar HTML memuat tiga lesson, 29 aktivitas dan dua kuis wajib lulus. Nilai terbaik (ambang 75%) menyelesaikan lesson otomatis dan membuka materi berikutnya; proyek memerlukan kedua kuis. Seluruh 163 tes / 2.954 assertions lulus setelah pembaruan keamanan Laravel 12.77.0, Guzzle 7.18.0/PSR-7 2.13.7, Carbon 3.15.2. Audit Composer produksi dan npm produksi bersih. Browser menguji gagal/lulus, retake, reload, penguncian server, seluler, dan tema gelap. Key reCAPTCHA v2 untuk domain produksi telah dibuat pada akun pemilik dan disimpan privat; pemasangan berhasil; endpoint produksi mengaktifkan CAPTCHA dan menolak pendaftaran tanpa token, dan pemilik mengonfirmasi login produksi berhasil. Paket final konfigurasi tersedia privat di transfer/releases/kekoding-20261212-final-configured.zip; paket production.zip sebelumnya memerlukan unggahan .env final terpisah (sudah dilakukan saat deploy).

Target: https://kekoding.my.id, Rumahweb Unlimited M/cPanel. Status 12 Desember 2026, 17.39 WITA: aplikasi telah aktif di domain produksi. Installer CLI menyelesaikan migrasi, impor konten, preflight dan cache. DNS/HTTPS, API health, katalog tiga lesson/dua kuis, metadata, sitemap, redirect HTTPS, 404 generik, cookie aman dan pemblokiran berkas privat sudah diperiksa dari jaringan publik. Pemilik mengonfirmasi akun admin, penerimaan email verifikasi dan login produksi berhasil.

## Persiapan aplikasi

- [x] Sesi browser Sanctum cookie HttpOnly/CSRF; token API Postman tetap didukung.
- [x] Media Library Studio dan pengelolaan lampiran lesson.
- [x] Pengelolaan kuis evaluasi bab melalui Studio.
- [x] Pengguna, status/peran akun, pengaturan situs dan log admin.
- [x] Generasi/edit/review AI pada Studio; penerapan idempoten lesson/kuis sebagai draft.
- [x] Alur akun, kelas, lesson, dashboard/profile, error state dan pemulihan sesi diperiksa. Mock OAuth hanya untuk development.
- [x] Deployment satu origin; metadata HTML awal, sitemap publik, storage privat, CSRF dan header keamanan.
- [x] Build produksi, suite backend, browser smoke dan audit dependency produksi.
- [x] Skrip paket upload cPanel beserta vendor produksi, snapshot konten tanpa akun, manifest dan panduan deploy/backup/rollback.

Rilis aktif berfokus pada **Belajar HTML**: tiga lesson terbit, 29 aktivitas, dua kuis wajib lulus dan proyek mini, editor sesuai bahasa aktivitas, progres berurutan dan authoring Studio. Enam belas lesson lama disimpan sebagai draft. Roadmap/referensi/global search, pengelolaan bookmark/catatan mandiri, konfigurasi permission di UI, prasyarat/contoh kode sebagai editor tersendiri dan challenge server belum menjadi antarmuka rilis ini. Endpoint backend yang tersedia bukan klaim bahwa seluruh roadmap sudah memiliki UI. Runner Node server dinonaktifkan di produksi shared hosting; HTML/CSS di browser tetap berjalan.

## Bukti pengujian

- Suite backend terbaru: **163 tes / 2.954 assertions lulus**, termasuk impor kuis AI dan roundtrip snapshot konten. Rincian pada RELEASE_VERIFICATION.md.
- Browser: login cookie tanpa PAT, HttpOnly, pemulihan tab baru, CSRF ditolak, logout; ganti password membatalkan sesi dua browser.
- Studio: upload/preview media privat, pengaitan lampiran, soal/pilihan/penilaian/publikasi kuis, halaman pengguna/pengaturan/log/AI, seluler tanpa overflow.
- Penyusun aktivitas: template, aturan HTML, pilihan benar, order/copy/delete, preview grader, publikasi, progres pelajar, recovery dan konflik tab lulus regresi.
- Bundle produksi: mock OAuth disembunyikan, halaman privasi dan editor lazy bekerja dengan CSP produksi, tanpa page error/pelanggaran CSP pada alur yang diuji.
- Gemini live: satu generasi draf SEO berhasil HTTP 201 dan lolos validasi. Keberhasilan ini tidak menjamin ketersediaan provider pada permintaan berikutnya.
- Composer audit --no-dev dan npm audit --omit=dev tidak menemukan advisori tercatat pada dependency terkunci saat diperiksa.

## Pembaruan OTP login

Pembaruan alur: akun diverifikasi sebelum login, login pertama akun baru melewati OTP sekali, dan login berikutnya memakai OTP. Migration 48/49 sudah diterapkan lokal; produksi perlu migrate --force dan SMTP aktif. Rincian aturan, batas email sebagai faktor tambahan, hasil uji terbaru dan Postman ada di [Login OTP](LOGIN_OTP.md). Arsip baseline di atas belum membawa fitur ini.

## Wajib saat deployment

- [x] Database/user cPanel dibuat; PHP CLI 8.4.28 dan ekstensi installer lolos; aplikasi web serta koneksi database berfungsi.
- [x] HTTPS domain benar-benar aktif.
- [x] SMTP pengirim/alamat bantuan tersedia; pemilik mengonfirmasi email verifikasi diterima. Pengiriman reset password terpisah belum diuji di produksi.
- [x] reCAPTCHA v2 Checkbox domain produksi aktif; pendaftaran tanpa token ditolak; pemilik berhasil login melalui browser produksi.
- [x] Admin produksi dibuat melalui terminal; pemilik mengonfirmasi verifikasi email/login berhasil.
- [x] Installer menyelesaikan preflight, migrasi, impor, cache dan membuka maintenance; smoke test hosting publik lulus.

Pembaruan SMTP: akun no-reply@kekoding.my.id sudah dikonfigurasi privat di lokal dan pada paket server; sertifikat TLS dan autentikasi ke mail.kekoding.my.id:465 lulus tanpa mengirim email. Pemilik mengonfirmasi email verifikasi diterima dan login admin berhasil. Pasangan key reCAPTCHA v2 untuk kekoding.my.id sudah dibuat dan diunggah ke konfigurasi privat server. Preflight sengaja menolak produksi sampai konfigurasi lengkap. Secret diisi pada .env privat; bukan di chat atau frontend. Paket privat memuat APP_KEY/Gemini yang telah diizinkan pemilik; tidak memuat akun/token/progres lokal.

Lanjutkan dengan [Deploy Rumahweb](DEPLOY_RUMAHWEB.md) dan [Operasional rilis](RELEASE_OPERATIONS.md). Dokumen/panduan lama merupakan catatan versi sebelumnya.
