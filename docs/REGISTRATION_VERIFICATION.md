# Daftar, verifikasi email, lalu login

Alur terbaru 8 Desember 2026:

1. **Daftar** membuat akun belum terverifikasi, mengirim email dan membuka halaman **Verifikasi email**. Tidak ada sesi atau token login yang diterbitkan.
2. Halaman tersebut memeriksa status otomatis setiap 5 detik saat terlihat, dan memeriksa kembali saat tab dibuka/difokuskan.
3. **Klik Verifikasi email dari inbox**. Tautan bertanda tangan mengonfirmasi alamat email tanpa harus login terlebih dahulu, kemudian browser diarahkan ke halaman login.
4. Halaman tunggu asal juga otomatis berpindah ke halaman login setelah status terverifikasi.
5. **Login pertama akun baru** cukup email/password setelah verifikasi. Pengecualian OTP dikonsumsi sekali di server.
6. **Login berikutnya** tetap memakai OTP email. Verifikasi ulang tautan, perubahan profil dan reset password tidak mengaktifkan kembali pengecualian tersebut.

Akun lama tidak memperoleh pengecualian OTP secara otomatis. Akun baru yang dibuat melalui pendaftaran maupun perintah admin produksi disiapkan untuk alur pertama tersebut. Login dengan password benar tetapi email belum terverifikasi mengembalikan halaman tunggu, tanpa akses login dan tanpa mengirim OTP login.

Akun uji tester@kekoding.test memiliki pengecualian terpisah yang hanya aktif pada lingkungan lokal dan request loopback; password, status aktif dan verifikasi email tetap wajib. Detail konfigurasi dan batasnya ada di [panduan OTP](LOGIN_OTP.md).

## Halaman tunggu dan pemulihan

Token pending acak 256-bit diberikan setelah pendaftaran atau password akun belum terverifikasi benar. Token ini hanya untuk memeriksa status dan meminta email lagi, bukan untuk login atau menandai akun terverifikasi. Database hanya menyimpan hash SHA-256; masa berlaku 24 jam. Beberapa tab dapat memiliki token pending sendiri tanpa membatalkan halaman tunggu yang lain.

Email verifikasi memakai signed URL yang berlaku 60 menit. Token pending tidak dapat menggantikan signed URL. Pengiriman ulang dibatasi satu per menit dan enam per jam per akun, beserta batas per IP. Saat token pending kedaluwarsa, pengguna dapat membuka login, memasukkan password, lalu meminta email verifikasi baru. Kegagalan pengiriman tetap menampilkan halaman tunggu dengan opsi kirim ulang.

URL verifikasi memakai Referrer-Policy no-referrer. Respons autentikasi/status/resend bersifat private/no-store. Signed URL yang kedaluwarsa, hash email yang tidak sesuai, perubahan query atau akun tidak aktif ditolak. Verifikasi tidak membuat sesi login atau token API.

Verifikasi juga tidak mengeluarkan sesi yang sudah login. Endpoint signed link, status dan resend guest tidak memulai sesi atau mengirim Set-Cookie, sehingga respons tab lama tidak menimpa cookie login. Permintaan guest tersebut memakai credentials omit. Permintaan API sesi memakai referrerPolicy origin agar Sanctum tetap mengenali frontend sesudah halaman verifikasi berpolicy no-referrer; query/signature tidak ikut dikirim dalam Referer. Membuka ulang tautan verifikasi saat sudah login mempertahankan sesi yang ada.

## API

| Endpoint | Kegunaan |
| --- | --- |
| POST /api/v1/auth/register | data pengguna dan objek top-level verification berisi token pending, email, expires_at, resend_available_at, email_sent. |
| POST /api/v1/auth/login | Jika belum terverifikasi: requires_verification + verification, tanpa token login. Jika login pertama akun baru terverifikasi: sesi/token. Sesudahnya: challenge OTP. |
| GET /api/v1/auth/email/verify/{id}/{hash}?expires=…&signature=… | Verifikasi guest menggunakan signed URL dari email. Tidak memerlukan Bearer token dan tidak menerbitkan akses. |
| POST /api/v1/auth/email/verification/status | verification_token pending → email_verified dan jadwal kirim ulang. |
| POST /api/v1/auth/email/verification/resend | verification_token pending → kirim ulang, tetap tanpa login. |

Postman menyimpan token pending pada registration_verification_token, terpisah dari token login. Folder **Registration Verification** memuat request status/resend. Tautan/signature harus diambil dari email. Respons login pertama yang langsung mengandung token tetap ditangani skrip Postman; login berikutnya dilanjutkan melalui folder Login OTP.

## File

- backend/database/migrations/2026_12_08_000049_add_registration_verification_flow.php: flag sekali pakai, first_login_at dan email_verification_requests.
- backend/app/Services/AccountRegistration.php: mengaktifkan eligibility untuk akun yang baru dibuat, bukan dari field input klien.
- backend/app/Services/PendingEmailVerification.php: token pending, status dan pembatasan kirim ulang.
- backend/app/Http/Controllers/Api/PendingVerificationController.php dan EmailVerificationController.php: pemeriksaan guest serta signed URL.
- backend/app/Http/Controllers/Api/AuthController.php dan Services/LoginSession.php: memblokir login sebelum verifikasi dan mengonsumsi pengecualian pertama dalam transaksi akun.
- frontend/src/register.jsx, verify-email.jsx, verification-state.js, account.jsx: perpindahan halaman, polling dan pemulihan refresh.
- backend/tests/Feature/RegistrationFlowTest.php: alur akun baru, satu pengecualian OTP, pending ticket, resend dan kegagalan email.

## Status verifikasi

Migration 49 diterapkan pada database lokal. Uji browser dengan email dalam memori lulus untuk pendaftaran → halaman tunggu guest, login sebelum verifikasi, klik email di browser terpisah, redirect otomatis tab asal, login pertama tanpa OTP dan login kedua dengan OTP. Akun pengujian sementara dibersihkan. Tidak ada email SMTP yang dikirim dalam uji otomatis.

Pemeriksaan akhir: seluruh 145 tes backend lulus (2.540 assertions), build frontend berhasil, dan JSON koleksi/environment Postman valid. Tampilan halaman verifikasi diperiksa pada desktop dan ponsel tanpa overflow horizontal. Regresi browser juga memeriksa login pertama dan login OTP sesudah membuka signed link, membuka ulang link pada tab lain yang berbagi cookie, refresh, dan memastikan sesi tetap aktif tanpa request logout selain tombol Keluar.

Gunakan php artisan migrate --force sebelum membuka versi frontend ini pada hosting. Perintah app:prune-login-otp juga membersihkan token pending verifikasi kedaluwarsa. ZIP baseline sebelumnya harus dibangun ulang setelah polishing selesai.
