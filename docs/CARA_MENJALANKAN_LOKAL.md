# Menjalankan Kekoding dari GitHub

Gunakan **Command Prompt (CMD)** pada Windows. Contoh lokasi proyek:
`C:\xampp\htdocs\kekoding`. Sesuaikan dengan hasil clone atau ekstraksi ZIP.

## 1. Persiapan

Siapkan PHP 8.2+, Composer 2, Node.js 24, dan MySQL. Nyalakan MySQL XAMPP.
Aktifkan PDO MySQL pada PHP; tes backend juga memerlukan PDO SQLite.

```bat
set "PATH=C:\xampp\php;%PATH%"
php -v
composer --version
node -v
npm -v
```

## 2. Pasang backend dan isi konfigurasi lokal

```bat
cd /d C:\xampp\htdocs\kekoding\backend
composer install
copy .env.example .env
notepad .env
```

Salin `.env.example` hanya jika `.env` belum ada. Sesuaikan:

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://127.0.0.1:5173
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kekoding
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
RECAPTCHA_ENABLED=false
GOOGLE_LOGIN_ENABLED=false
GITHUB_LOGIN_ENABLED=false
```

Contoh root tanpa password mengikuti bawaan MySQL XAMPP lokal. Gunakan
port, username, dan password layanan sendiri jika berbeda.

## 3. Buat database kosong dan impor materi

```bat
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS kekoding CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Tambahkan `-p` sebelum `-e` jika MySQL memiliki password. Dari folder `backend`:

```bat
php artisan key:generate
php artisan config:clear
php artisan migrate
php artisan app:content-snapshot ../docs/database/konten-belajar.json --import
```

Snapshot hanya berisi konten belajar; akun dan progres tidak disertakan.
Jangan menjalankan `db:seed` sebelum impor karena importer menolak tabel
konten yang sudah berisi data. Instalasi yang telah memiliki data tidak
perlu mengulang impor atau mengganti `APP_KEY`.

## 4. Pasang frontend dan runner lokal

```bat
cd /d C:\xampp\htdocs\kekoding\frontend
npm ci
```

Opsional, untuk penilaian tantangan JavaScript lokal:

```bat
cd /d C:\xampp\htdocs\kekoding\backend\runner
npm ci --ignore-scripts
```

## 5. Jalankan backend — CMD pertama

```bat
set "PATH=C:\xampp\php;%PATH%"
cd /d C:\xampp\htdocs\kekoding\backend
php artisan serve --host=127.0.0.1 --port=8000
```

Biarkan CMD ini terbuka.

## 6. Jalankan frontend — CMD kedua

```bat
cd /d C:\xampp\htdocs\kekoding\frontend
npm run dev
```

Buka **http://127.0.0.1:5173**. Vite meneruskan API ke backend port 8000.
Gunakan alamat yang sama saat mendaftar, memverifikasi email, dan masuk.

## 7. Akun dan email lokal

Daftar melalui aplikasi. Pada `MAIL_MAILER=log`, email tidak dikirim ke
internet: isinya masuk ke `backend/storage/logs/laravel-*.log`. Buka log
terbaru, cari email verifikasi, lalu buka tautan lengkapnya di browser.
OTP juga dicatat di log jika diperlukan. Jangan membagikan log akun.
Gunakan konfigurasi SMTP sendiri jika ingin menerima email sungguhan.

## 8. Administrator lokal — opsional

Isi `DEMO_ADMIN_EMAIL` dan `DEMO_ADMIN_PASSWORD` pada `backend/.env` dengan
email sendiri serta password baru minimal 12 karakter. Dari folder `backend`:

```bat
php artisan config:clear
php artisan db:seed --class=DemoAdminSeeder
```

Masuk melalui aplikasi dan selesaikan verifikasi email. Perintah
`app:create-admin` ditujukan untuk produksi; lingkungan lokal menggunakan
`DemoAdminSeeder`.

## 9. Pemakaian berikutnya

Cukup nyalakan MySQL dan jalankan nomor 5 serta 6. Hentikan server dengan
`Ctrl+C` pada masing-masing CMD. Pemasangan dependensi dan impor tidak
perlu diulang setiap kali membuka aplikasi.

## 10. Kendala umum

| Kondisi | Pemeriksaan |
| --- | --- |
| Perintah tidak dikenali | Periksa instalasi/PATH dan buka CMD baru. |
| `could not find driver` | Aktifkan PDO yang sesuai pada PHP CLI. |
| `Connection refused` | Nyalakan MySQL dan cocokkan host/port. |
| `Access denied` | Cocokkan username/password database. |
| `Unknown database` | Buat database sesuai `DB_DATABASE`. |
| `vendor/autoload.php` tidak ditemukan | Jalankan `composer install` di backend. |
| `vite` tidak ditemukan | Jalankan `npm ci` di frontend. |
| Importer menolak data yang ada | Gunakan database kosong untuk demo baru. |
| Email tidak diterima dalam mode log | Baca tautan/OTP di log lokal. |
| Bantuan AI tidak tersedia | Isi key Gemini sendiri; fitur inti tetap tersedia. |
| Google/GitHub tidak tampil | Daftarkan OAuth client dan callback lokal sendiri. |
