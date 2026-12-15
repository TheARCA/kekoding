# Pindah Kekoding ke Laptop Lain — ZIP Ringan

Paket ini menyertakan source code, `.git`, file `.env` dan key yang sudah tersimpan, backup SQL database, media unggahan, Postman, dokumentasi, PDF referensi, serta font. Akun, progres, dan isi kelas dipulihkan dari SQL. APP_KEY dan key layanan tetap memakai nilai lama.

Folder yang bisa dipasang/dibuat ulang melalui command tidak dimasukkan: `vendor`, `node_modules`, build `frontend/dist`, cache, log, dan runtime/setup sementara. MySQL fisik juga diganti backup SQL agar paket ringan.

## 1. Siapkan laptop tujuan

Pasang PHP 8.2+ (pdo_mysql, mbstring, fileinfo, openssl, curl, zip), Composer, Node.js 24/npm, dan MySQL 8.4. Backup berasal dari MySQL 8.4; MySQL dan MariaDB bukan server yang sama. Pastikan command `php`, `composer`, `node`, dan `npm.cmd` tersedia di terminal.

Ekstrak ZIP, misalnya ke `C:\Kekoding`. Buka folder `kekoding` yang berisi `backend`, `frontend`, `docs`, `.env` di dalam backend, dan `INSTALL-DEPS.cmd`.

## 2. Pasang dependensi

Klik dua kali **INSTALL-DEPS.cmd**, atau jalankan dari folder utama:

```powershell
composer install --working-dir=backend
npm.cmd ci --prefix frontend
npm.cmd ci --prefix backend/runner --ignore-scripts
```

Lockfile yang disertakan menjaga versi dependensi. Build produksi dapat dibuat ulang dengan `npm.cmd run build --prefix frontend`; untuk pengembangan cukup gunakan Vite di langkah 5.

## 3. Pulihkan database lama

Jalankan MySQL tujuan. Impor `transfer/database/kekoding.sql` ke server tersebut melalui klien MySQL atau phpMyAdmin. Gunakan database kosong untuk pemulihan karena dump memuat pembuatan database serta penggantian tabel.

Contoh memakai klien MySQL (masukkan password server laptop baru ketika diminta):

```powershell
mysql -h 127.0.0.1 -P 3306 -u root -p
```

Di dalam klien MySQL:

```sql
SOURCE C:/Kekoding/kekoding/transfer/database/kekoding.sql;
```

Sesuaikan jalur dengan lokasi hasil ekstraksi. Backup membawa 42 tabel, termasuk akun, password hash, token, progres, konten, dan pengaturan aplikasi. `transfer/database/manifest.json` mencatat jumlah baris setiap tabel saat backup.

## 4. Sesuaikan koneksi database

File **backend/.env sudah disertakan**. Jangan menggantinya dengan `.env.example`. Sesuaikan hanya koneksi database dengan server laptop baru:

- `DB_HOST`, `DB_PORT`, dan `DB_DATABASE` (database bawaan: `kekoding`).
- `DB_USERNAME` dan `DB_PASSWORD` milik MySQL pada laptop baru.

Kredensial server MySQL tidak otomatis dibuat oleh dump database aplikasi. Jika memakai akun MySQL baru, sesuaikan `.env` dengan akun tersebut. Password admin MySQL portable komputer lama disertakan sebagai arsip di `.phase1-setup/mysql-admin-password`.

Pertahankan **APP_KEY**, key Gemini, CAPTCHA, email, dan konfigurasi layanan lainnya. Tidak perlu menjalankan `key:generate`, `migrate:fresh`, reset, atau seed ulang untuk melanjutkan data lama. Konfigurasi yang sebelumnya kosong tetap kosong.

## 5. Jalankan backend dan frontend

Untuk folder pengembangan yang masih memiliki MySQL portable beserta `.phase1-setup/mysql-data`, klik **JALANKAN-KEKODING.cmd**. Launcher menjalankan database Kekoding di 3307, Laravel di 8000, dan frontend di 5173; layanan yang sudah aktif dari folder yang sama dipakai kembali. Runtime portable diutamakan; jika folder `portable/php`/`portable/node` tidak ada, launcher memakai PHP dan Node yang terpasang (termasuk PHP XAMPP). **HENTIKAN-KEKODING.cmd** menghentikan layanan milik proyek ini. MySQL XAMPP di 3306 bukan pengganti otomatis database Kekoding di 3307. Paket ZIP ringan tanpa server/data MySQL portable tetap mengikuti langkah manual berikut.

Terminal pertama, dari folder utama:

```powershell
Set-Location backend
php artisan config:clear
php artisan view:clear
php artisan app:check-environment --database
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal kedua, dari folder utama:

```powershell
npm.cmd run dev --prefix frontend
```

Buka [Kekoding](http://127.0.0.1:5173) dan [kelas HTML](http://127.0.0.1:5173/courses/belajar-html-dari-nol). Akun/password aplikasi tetap sama setelah SQL dipulihkan. Biarkan kedua terminal berjalan dan pastikan MySQL tetap aktif.

Kelas yang sekarang diterbitkan adalah **Dasar HTML: Bangun Halaman Web Pertamamu**, dengan 4 bab dan 12 lesson. Jika halaman menampilkan gagal mengambil kelas/filter, cek apakah Laravel port 8000 dan MySQL aktif. Periksa [health API](http://127.0.0.1:8000/api/v1/health).

## 6. Dokumen dan Postman

Panduan fitur/kode, PDF, dan file Postman tetap berada di `docs`. Impor collection dan environment dalam `docs/postman`, pilih **Kekoding Local**, lalu kirim **Health check**. Gunakan akun aplikasi yang dipulihkan untuk login.

Backup SQL telah diuji dengan pemulihan ke salinan database di folder lain; jumlah baris seluruh 42 tabel cocok. Paket ringan mempertahankan `.env` byte demi byte. Konfigurasi hosting/domain/email/CAPTCHA produksi tetap mengikuti `docs/BACKEND_READINESS.md`.
