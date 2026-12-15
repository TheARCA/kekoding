# Deploy Kekoding — Rumahweb Unlimited M

Target **https://kekoding.my.id**, cPanel/shared hosting. Paket ini disiapkan lokal; belum ada unggahan, perubahan DNS atau database hosting.

Pembaruan 12 Desember: bab aktif kini tiga lesson, 29 aktivitas dan dua kuis wajib lulus. Nilai terbaik menentukan kelulusan dan membuka proyek. Dependensi produksi diperbarui ke Laravel 12.77.0, Guzzle 7.18.0/PSR-7 2.13.7 dan Carbon 3.15.2 setelah audit. Paket mulai dalam maintenance mode.

Untuk pemasangan pertama melalui cPanel, ekstrak ke folder privat baru `~/launch`, lalu jalankan `php launch/deploy.php inspect` dan `php launch/deploy.php prepare` dari HOME. Perintah prepare mencadangkan public_html secara privat, memasang source di luar web root, dan mempertahankan blok handler PHP cPanel. Lengkapi `~/kekoding/backend/.env` secara privat, lalu jalankan `php launch/deploy.php install`. Installer menolak instalasi privat yang berbeda dan tidak menghapus database. Setelah preflight, migrasi, impor konten kosong, serta cache lulus, maintenance dibuka. Jangan menjalankan metode ini untuk pembaruan website aktif tanpa meninjau backup dan strategi migrasi.

## 1. Paket yang diunggah

Jalankan dari root proyek bila ingin membuat ulang paket:

```powershell
powershell -ExecutionPolicy Bypass -File deploy/build-release.ps1
```

Paket bertanggal berada di `transfer/releases/`. Build menyertakan aset React, vendor Composer produksi, source Laravel, media privat, snapshot konten, panduan dan manifest SHA-256. Tidak menyertakan node_modules, akun, password akun, token, sesi, progres, log lokal atau cache konfigurasi lokal. APP_KEY dan konfigurasi Gemini yang sudah diizinkan pemilik dibawa pada **kekoding/backend/.env privat**; konfigurasi DB/SMTP/CAPTCHA produksi masih harus diisi. Jangan bagikan ZIP ini.

**Ekstrak ZIP di HOME akun cPanel, bukan di public_html.** Jika ada website lama, backup dahulu dan periksa gabungan .htaccess sebelum menimpa. Struktur standar:

```text
/home/CPANEL_USER/
  kekoding/backend/       source, vendor, .env, storage privat
  private-data/content.json
  public_html/            index.php, index.html, .htaccess, assets, fonts
```

Document root harus tepat. `public_html/index.php` memakai `../kekoding/backend`. Jika berbeda, sesuaikan path tersebut dan SPA_INDEX_PATH absolut ke index.html publik. Jangan menaruh Laravel atau private-data di document root.

## 2. Periksa hosting dan database

Terminal pengguna sebelumnya melaporkan PHP CLI 8.4.28 dan Composer global belum tersedia. Samakan PHP website dengan versi yang cocok untuk lockfile, minimal PHP 8.2; periksa ekstensi cURL, fileinfo, mbstring, OpenSSL, PDO MySQL, DOM, XML, XMLWriter dan session. Paket sudah membawa vendor produksi. PHAR Composer di root paket dapat dipakai bila dibutuhkan:

```bash
cd ~/kekoding/backend
php ~/composer.phar check-platform-reqs --no-dev
```

Buat database **baru yang kosong** dan user melalui MySQL Database Wizard; berikan izin pada database tersebut. Isi nama berprefix cPanel, user dan password sebenarnya dalam .env. Jangan gunakan kredensial MySQL lokal. Tidak perlu Vite, artisan serve atau proses Node server.

## 3. Lengkapi .env privat

- APP_ENV=production; APP_DEBUG=false; APP_URL dan FRONTEND_URL=https://kekoding.my.id.
- APP_KEY yang sudah terbawa dipertahankan. Jangan menyalin/menampilkan key ke chat atau web.
- DB_HOST/PORT/DATABASE/USERNAME/PASSWORD sesuai cPanel.
- SANCTUM_STATEFUL_DOMAINS=kekoding.my.id; CORS_ALLOWED_ORIGINS=https://kekoding.my.id.
- SESSION_DRIVER=file; SESSION_SECURE_COOKIE=true; SESSION_HTTP_ONLY=true; SESSION_DOMAIN=null; SESSION_SAME_SITE=lax. Cookie __Host-kekoding_session memerlukan HTTPS.
- Buat alamat email bantuan dan isi APP_CONTACT_EMAIL. Alamat pengirim yang diberikan pemilik: **no-reply@kekoding.my.id**. Gunakan alamat ini pada MAIL_FROM_ADDRESS, dan MAIL_USERNAME jika kredensial SMTP memakai akun tersebut. Gunakan hostname/port/SSL sesuai **Email Accounts → Connect Devices**. Host yang diberikan cPanel: mail.kekoding.my.id, port 465 dengan smtps. Password hanya diisi pada .env privat. Tidak memakai mailer log pada produksi.
- Buat reCAPTCHA **v2 Checkbox** untuk hostname kekoding.my.id. Isi site key, secret key, RECAPTCHA_ENABLED=true dan RECAPTCHA_HOSTNAMES=kekoding.my.id. Key lokal berbeda dari hostname produksi. Secret hanya .env backend.
- Pertahankan konfigurasi Gemini privat dan periksa model/key pada akun penyedia. UI menerima kegagalan provider dengan pesan aman; tidak menjanjikan layanan AI tanpa gangguan.
- CHALLENGE_RUNNER_ENABLED=false. Preview/latihan HTML/CSS berjalan di iframe browser. Runner Node untuk challenge server tidak diaktifkan pada shared hosting ini.

SMTP telah dikonfigurasi secara privat di lokal untuk no-reply@kekoding.my.id; TLS dan autentikasi server lulus tanpa mengirim email. Pasangan key reCAPTCHA belum tersedia. Pengiriman sampai inbox dan konfigurasi server hosting tetap wajib diuji sebelum membuka situs. Paket baseline lama belum membawa konfigurasi SMTP terbaru.

## 4. Pasang data dan admin

Pastikan SSL sudah valid, lalu gunakan rewrite HTTPS pada template. Pertahankan blok PHP handler cPanel di .htaccess. Atur .env mode 600; folder storage/bootstrap/cache harus dapat ditulis user hosting, hindari 777.

```bash
cd ~/kekoding/backend
php artisan optimize:clear
php artisan migrate --force
php artisan app:content-snapshot ~/private-data/content.json --import
php artisan app:create-admin
```

Impor hanya untuk tabel konten kosong dan mempertahankan ID/slug/urutan kelas, aktivitas dan kuis. Tidak membawa akun tester/admin lokal. Media fisik sudah ada di storage/app/private/media. Jangan jalankan impor lagi pada database aktif; perintah akan menolak konten yang sudah terisi. Jangan jalankan seeder demo, migrate:fresh atau reset data.

`app:create-admin` meminta nama, email aktif dan password secara privat di terminal. Password tidak diberikan sebagai argumen shell. Admin belum terverifikasi; masuk melalui situs lalu kirim dan buka email verifikasi. Jangan menandai verified secara manual untuk melewati uji pengiriman email.

Jika database hosting sudah berisi data sungguhan, **lewati impor snapshot**, backup lalu migrasikan source/skema saja. Snapshot rilis pertama bukan alat sinkronisasi database aktif.

## 5. Preflight dan pemeriksaan nyata

```bash
php artisan app:check-environment --production --database
php artisan config:cache
```

Pemeriksaan harus exit 0. Kegagalan menyebut nama konfigurasi, tanpa mencetak secret. Jika .env berubah, jalankan optimize:clear dan bangun cache lagi. Preflight hanya memeriksa konfigurasi/koneksi; tidak membuktikan email sampai atau CAPTCHA berfungsi.

Versi terbaru: daftar → verifikasi email tanpa login → login pertama akun baru tanpa OTP → login berikutnya wajib OTP. Setelah `migrate --force`, pastikan migration 48 dan 49 ada serta SMTP aktif. Signed link mengarah ke login dan halaman tunggu memperbarui status otomatis. Akun contoh .test tidak dapat menerima email sungguhan. Lihat REGISTRATION_VERIFICATION.md dan LOGIN_OTP.md.

Uji sebelum mengajak pengguna:

1. /api/v1/health → HTTP 200 JSON; /sitemap.xml → XML domain produksi, tanpa URL lesson privat.
2. Buka sumber HTML halaman kelas: title/description/canonical/OG sudah ada sebelum JavaScript. Refresh deep link kelas/lesson berfungsi.
3. URL acak dan /studio sebagai tamu/pelajar → 404 generik; .env, .git, vendor, storage dan private-data tidak terbuka.
4. Registrasi memakai CAPTCHA valid; CAPTCHA kosong/palsu ditolak. Verifikasi email benar-benar diterima. Uji lupa/reset password dengan inbox nyata.
5. Login membuat cookie HttpOnly/Secure; perubahan tanpa CSRF ditolak. Logout dan perubahan password mengakhiri sesi yang relevan.
6. Ikuti Pengenalan HTML: lesson terkunci sesuai urutan, aktivitas diperiksa, kode berjalan di browser, progres tersimpan, kuis dan riwayat jawaban benar.
7. Studio: perubahan draft, publikasi aktivitas, upload/attachment/download dan kuis bekerja. Pelajar tidak mendapat akses API admin.
8. Jalankan satu bantuan AI dan tangani kegagalan/limit dengan pesan yang sesuai. Hasil AI admin tetap membutuhkan tinjauan.
9. Profil nama/password, halaman informasi privasi/ketentuan dan email bantuan sesuai pemilik.

Hapus ZIP dan private-data setelah tersimpan aman di perangkat pemilik dan deploy terverifikasi; jangan menaruh backup di public_html. Gunakan panduan RELEASE_OPERATIONS.md untuk backup, pembaruan dan rollback.
