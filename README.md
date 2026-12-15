# Kekoding

**Belajar. Ngoding. Berkembang.**

Platform pembelajaran pemrograman berbasis web untuk membaca materi,
menulis kode, mengerjakan kuis, dan mencatat progres belajar.
Proyek mata kuliah **Pemrograman Web**.

**Website:** [kekoding.my.id](https://kekoding.my.id)

## Mulai meninjau proyek

| Kebutuhan | Lokasi |
| --- | --- |
| Menjalankan dari hasil clone/ZIP | [Panduan CMD lokal](docs/CARA_MENJALANKAN_LOKAL.md) |
| Backend dan REST API | [backend/app](backend/app), [routes/api.php](backend/routes/api.php) |
| Frontend React | [frontend/src](frontend/src) |
| Database dan relasi | [ERD](docs/ERD.md), [migration](backend/database/migrations) |
| Pengujian API | [Postman](docs/postman) |
| Materi dan kuis HTML | [Kurikulum](docs/HTML_ELEMENTS_CURRICULUM.md), [snapshot](docs/database/konten-belajar.json) |
| Integrasi dan batas AI | [Dokumentasi modul](docs/INTEGRASI_MODUL_2026-12-13.md) |
| Pemasangan dan verifikasi produksi | [Catatan hosting](docs/HOSTING_UPDATE_2026-12-13.md) |

## Fitur

**Pelajar:** katalog kelas dengan pencarian/filter, materi interaktif, editor
HTML/CSS dan pratinjau, progres berurutan, kuis sebagai syarat kelulusan,
dashboard, bookmark, catatan, playground tersimpan, jalur belajar, referensi,
glosarium, pencarian lintas modul, serta tantangan JavaScript dan riwayat jawaban.

**Kekoding Studio:** pengelolaan kelas/bab/materi/aktivitas, contoh kode,
prasyarat kelas, kuis, media privat, lampiran, referensi, jalur, tantangan,
pengguna, izin peran, publikasi, pengaturan situs, dan log aktivitas.

**AI:** pertanyaan materi, petunjuk, penjelasan kode dan error, tinjauan kode,
serta penyusunan dan peninjauan draf Studio. Kode pengguna tidak otomatis
diganti oleh hasil penjelasan AI.

**Akun:** sesi Sanctum, verifikasi email, OTP login, pemulihan password,
reCAPTCHA produksi, serta OAuth Google dan GitHub. API menerapkan validasi,
otorisasi peran, CSRF untuk browser, dan pembatasan permintaan.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Frontend | React 19, Vite, React Router, Zustand, CodeMirror |
| Backend | PHP 8.2+, Laravel 12, Sanctum, Socialite, Eloquent |
| Database | MySQL; SQLite terisolasi untuk tes |
| AI | Gemini melalui backend |
| Runner tantangan | Node.js 24 dan QuickJS |
| Pengujian | PHPUnit dan koleksi Postman |

Lockfile Composer/npm disertakan agar dependensi dapat dipasang dengan
`composer install` dan `npm ci`.

## Menjalankan secara lokal

Siapkan PHP 8.2+, Composer 2, Node.js 24, dan MySQL. Clone repositori atau
unduh **Code → Download ZIP**. Ikuti [urutan CMD lengkap](docs/CARA_MENJALANKAN_LOKAL.md)
untuk membuat database, mengisi `.env`, menjalankan server, dan membuat akun.

Dari direktori proyek pada CMD:

```bat
cd backend
composer install
copy .env.example .env
notepad .env
```

Isi koneksi MySQL sendiri. Gunakan `MAIL_MAILER=log` untuk demonstrasi lokal
tanpa SMTP; tautan verifikasi dan OTP ditulis ke log lokal.

Setelah database kosong dibuat dan `.env` diisi:

```bat
php artisan key:generate
php artisan migrate
php artisan app:content-snapshot ../docs/database/konten-belajar.json --import
php artisan serve --host=127.0.0.1 --port=8000
```

Di CMD kedua, dari direktori proyek:

```bat
cd frontend
npm ci
npm run dev
```

Buka **http://127.0.0.1:5173**. Impor hanya ke tabel konten yang kosong;
jangan menjalankan seeder konten sebelum impor. Snapshot menyediakan kelas
**Belajar HTML**, dua kuis, dan proyek mini, tanpa akun atau progres pengguna.

## Fitur opsional

- AI memerlukan `GEMINI_API_KEYS` milik sendiri pada `backend/.env`.
  Fitur inti yang tidak memakai AI tetap dapat digunakan tanpa key.
- SMTP, reCAPTCHA, Google, dan GitHub memerlukan konfigurasi sendiri.
  OAuth dan CAPTCHA localhost nonaktif secara bawaan pada `.env.example`.
- Untuk penilaian JavaScript lokal, jalankan `npm ci --ignore-scripts` dari
  `backend/runner`, dengan Node.js 24. Runner server tetap nonaktif pada
  shared hosting; pengaktifan memerlukan lingkungan terisolasi yang diaudit.
- Katalog tambahan dapat diisi lewat Studio. Data QA tidak disalin menjadi
  konten atau akun pengguna.

### Batas AI bawaan

| Batas | Nilai |
| --- | --- |
| Satu akun | 2 permintaan/menit; 20 permintaan/24 jam |
| Seluruh situs | 8 permintaan/menit; 100 permintaan/24 jam |
| Jeda satu akun | 15 detik |
| Proses bersamaan | Maksimal 2 |

Batas diterapkan backend pada fitur pelajar dan Studio. Jendela harian
berlangsung 86.400 detik. Kuota serta ketersediaan provider tetap berlaku.

## Pengujian dan build

Dari direktori proyek:

```bat
cd backend
php artisan test
```

```bat
cd frontend
npm run build
```

Tes menggunakan SQLite `:memory:` pada [phpunit.xml](backend/phpunit.xml).
Aktifkan ekstensi `pdo_sqlite`. Provider AI dalam pengujian menggunakan
respons tiruan.

Verifikasi lokal pada 13 Desember 2026 mencatat **199 tes dan 3.447 asersi**
lulus, build frontend berhasil, serta pemeriksaan browser melalui 138
permintaan API. Hasil dan batas pemeriksaan produksi tersedia di
[catatan hosting](docs/HOSTING_UPDATE_2026-12-13.md). Angka tersebut adalah
hasil pada tanggal itu, bukan hasil GitHub Actions otomatis.

## Struktur direktori

```text
backend/app/            Controller, model, middleware, dan service
backend/config/         Konfigurasi aplikasi
backend/database/       Migration, factory, seeder, dan definisi materi
backend/resources/      Template email dan tampilan server
backend/routes/         Rute web dan REST API
backend/runner/         Runtime penilaian JavaScript
backend/tests/          Pengujian backend
frontend/public/        Ikon, font, dan aset publik
frontend/src/           Komponen, halaman, state, dan stylesheet
docs/database/          Snapshot konten tanpa akun/progres
docs/postman/           Koleksi dan contoh environment Postman
deploy/                 Template dan alat pemasangan hosting
```

## Tentang salinan public

Repositori memuat sumber, lockfile, dokumentasi, dan konfigurasi **contoh**.
`.env` asli, API key, client secret OAuth, akun, token, log, cadangan
database, ZIP kelompok/hosting, `vendor`, `node_modules`, dan build hasil
kompilasi tidak disertakan. Snapshot belajar bukan backup database produksi.

## Tim pengembang

- Lalu Ardhika Wibawa
- Gede Yoga Saputra
- I Kadek Gilang Indrawan
- Godric Abel Simanjuntak

Program Studi Teknologi Rekayasa Perangkat Lunak, Universitas Pendidikan Ganesha.
