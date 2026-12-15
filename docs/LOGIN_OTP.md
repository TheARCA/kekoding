# Login dua langkah — OTP email Kekoding

Diperbarui 8 Desember 2026. Akun harus terverifikasi sebelum menerima sesi/token. Login pertama akun baru setelah verifikasi email tidak meminta OTP; login berikutnya, baik pelajar/admin maupun browser/Postman, harus menyelesaikan password dan OTP. Lihat [alur pendaftaran](REGISTRATION_VERIFICATION.md). OTP email adalah verifikasi login tambahan yang bergantung pada keamanan inbox; fitur ini tidak dinyatakan sebagai MFA setara authenticator/passkey atau sesuai NIST AAL2.

## Alur pengguna

Pengecualian lokal untuk akun uji: backend/.env kini mengisi LOCAL_TEST_LOGIN_EMAILS=tester@kekoding.test. Alamat harus cocok persis, berakhiran .test, akun aktif dan terverifikasi, APP_ENV=local, serta request berasal dari loopback 127.0.0.1/::1. Akun tersebut cukup memakai password pada setiap login; challenge OTP lama dibersihkan ketika login berhasil. Daftar kosong menonaktifkan pengecualian. Produksi, staging, alamat biasa dan request non-loopback tetap memakai alur OTP; field skip_otp dari klien diabaikan. Jika halaman masih menyimpan challenge sebelumnya, kembali ke form password terlebih dahulu.

1. Isi email, password dan CAPTCHA pada halaman Masuk.
2. Akun yang belum terverifikasi diarahkan ke halaman tunggu verifikasi. Login pertama akun baru terverifikasi langsung selesai; pada login berikutnya, kode 6 digit dikirim ke alamat email akun dan pengguna belum terautentikasi.
3. Masukkan atau tempel kode. OTP benar menghasilkan cookie HttpOnly untuk web atau Bearer token untuk API.
4. Kode salah dapat diperbaiki. Kirim ulang tersedia setelah 60 detik; hanya kode terbaru yang berlaku.
5. Setelah kedaluwarsa atau terkunci, mulai login kembali. Akun dengan alamat .test tidak dapat menerima email sungguhan; gunakan alamat aktif saat mencoba di aplikasi biasa.

Verifikasi alamat email dilakukan sebelum login. Tautan email dapat digunakan tanpa sesi login dan halaman tunggu otomatis berpindah ke halaman masuk. Sesi/token yang sudah terbit sebelum fitur ini tidak dicabut massal. Paket rilis pertama tidak membawa akun atau sesi lokal; untuk pembaruan sistem aktif, rencanakan pencabutan sesi/token lama saat maintenance.

## Aturan server

- Kode dibuat dengan random_int, 6 digit termasuk kemungkinan nol di depan; bukan nilai tetap untuk development.
- Kode disimpan sebagai hash bcrypt; challenge 256-bit hanya disimpan sebagai SHA-256. Tidak ada OTP pada respons API, log, query URL, atau subjek email.
- Masa berlaku 5 menit sejak awal challenge; kirim ulang tidak memperpanjangnya.
- Maksimal 5 jawaban salah, termasuk setelah kirim ulang/mengirim password lagi dalam jendela challenge yang sama.
- Maksimal 3 pengiriman pada jendela 5 menit dan 10 percobaan pengiriman per akun per jam; endpoint juga dibatasi per IP.
- Challenge web terikat sesi browser yang memulai login; challenge API tidak dapat ditukar menjadi sesi web.
- Password/email/status akun diperiksa kembali sebelum OTP diterima. Kode tidak berlaku setelah password berubah atau akun ditangguhkan.
- Keberhasilan menghapus challenge secara atomik bersama penerbitan token. Replay tidak menghasilkan token kedua.
- Transport log/failover ditolak untuk OTP. SMTP dipakai untuk operasional; array hanya diterima dalam lingkungan local/testing. Kegagalan SMTP tidak menghasilkan sesi/token. Resend yang gagal mempertahankan kode sebelumnya, karena perubahan database di-rollback.
- Hapus data kedaluwarsa dengan `php artisan app:prune-login-otp`; tambahkan ke cron harian bersama pembersihan reset password.

## Kontrak API

| Endpoint | Data | Hasil |
| --- | --- | --- |
| POST /api/v1/auth/login | email, password, captcha_token bila aktif | requires_verification + token pending untuk akun belum terverifikasi; sesi/token untuk login pertama akun baru; atau requires_otp + challenge_token untuk login berikutnya. OTP tidak dikirim dalam respons. |
| POST /api/v1/auth/login/otp | challenge_token, code sebagai string 6 digit | Sesi browser atau token API setelah lolos OTP. |
| POST /api/v1/auth/login/otp/resend | challenge_token | Challenge yang sama, jadwal kirim ulang baru; masa kedaluwarsa tetap. |

HTTP 422: format/kode tidak cocok. HTTP 401: challenge/binding/akun berubah atau sudah digunakan. HTTP 410: kedaluwarsa. HTTP 429: batas percobaan/pengiriman; hormati Retry-After. HTTP 503: pengiriman/layanan bermasalah. Seluruh respons challenge bersifat privat/no-store.

Postman: Login student/admin → isi environment otp_code dari email → folder Login OTP → Verify login OTP. Token disimpan ke admin_token/student_token sesuai peran sebenarnya. Untuk kirim ulang, tunggu cooldown lalu jalankan Resend login OTP dan gunakan email terbaru. Runner demo lama tidak dapat menyelesaikan OTP secara otomatis.

## Peta kode

- backend/app/Services/LoginOtp.php: penerbitan, pemeriksaan, pengikatan browser, hash, cooldown dan batas percobaan.
- backend/app/Services/LoginSession.php: penerbitan cookie/token sesudah OTP diterima.
- backend/app/Http/Controllers/Api/AuthController.php dan LoginOtpController.php: endpoint autentikasi.
- backend/app/Notifications/LoginOtpNotification.php dan app/Mail/AccountMail.php: notifikasi dan teks email.
- backend/resources/views/mail/account.blade.php dan account-text.blade.php: HTML/text OTP sejalan dengan desain verifikasi/reset.
- backend/database/migrations/2026_12_08_000048_create_login_otp_challenges.php: penyimpanan challenge, satu per akun, cascade delete.
- frontend/src/login-otp.jsx dan login-otp.css: input satu field dengan paste/autofill, countdown, resend, error dan pemulihan refresh; kode/password tidak disimpan pada sessionStorage.
- frontend/src/account.jsx: perpindahan password → OTP → akun aktif.
- backend/tests/Feature/LoginOtpTest.php: batas percobaan, replay, expiry, resend, perubahan akun, kegagalan pengiriman dan cleanup.
- backend/config/security.php dan tests/Feature/LocalTestLoginTest.php: allowlist akun uji lokal dan pengujian batas pengecualian. Suite backend setelah perubahan ini: 150 tes lulus, 2.575 assertions, tanpa pengiriman SMTP.

## Deploy dan pengujian

Jalankan `php artisan migrate --force` sebelum membuka versi frontend ini. Konfigurasi SMTP wajib aktif, karena password saja tidak menerbitkan akses. Helper browser di .phase1-setup menggunakan server loopback terisolasi dengan transport array; tidak ikut paket produksi dan tidak menyediakan bypass OTP.

Hasil gabungan: **136 tes / 2.437 assertions lulus**. Browser nyata membuktikan password → OTP → sesi HttpOnly, penolakan sebelum OTP, binding browser lain, pemulihan refresh, kode salah, cooldown/resend, invalidasi kode lama dan kedaluwarsa. Tampilan terang/gelap dan HP lolos tanpa page error.

Verifikasi lokal memakai email dalam memori. Sertifikat/autentikasi SMTP pernah lulus terpisah; penerimaan kode ke inbox nyata tetap perlu diuji pada alamat milik penguji sebelum rilis. Tidak ada pengiriman SMTP dalam pengujian otomatis OTP.

Rujukan: [OWASP MFA](https://cheatsheetseries.owasp.org/cheatsheets/Multifactor_Authentication_Cheat_Sheet.html), [NIST SP 800-63B](https://pages.nist.gov/800-63-4/sp800-63b.html).
