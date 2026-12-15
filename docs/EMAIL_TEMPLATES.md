# Email akun Kekoding

Diperbarui 8 Desember 2026. Email verifikasi dan reset password menggunakan desain comic ringan: terminal wordmark, panel pastel, garis gelap, tombol merah dan bayangan tegas. Layout memakai tabel dan CSS inline. Tidak ada gambar eksternal, webfont, script atau tracking pixel.

Tautan verifikasi kini dapat diselesaikan sebelum login dan mengarahkan ke halaman masuk. Halaman tunggu asal ikut berpindah otomatis; lihat [alur pendaftaran](REGISTRATION_VERIFICATION.md).

## Template yang aktif

| Email | Subjek | Tombol | Masa berlaku |
| --- | --- | --- | --- |
| Verifikasi | Verifikasi emailmu — Kekoding | Verifikasi email | auth.verification.expire, default 60 menit; sama dengan masa berlaku signed URL. |
| OTP login | Kode login Kekoding | Kode 6 digit, tanpa tombol konfirmasi | Sisa jendela login 5 menit; kirim ulang tidak memperpanjangnya. |
| Reset password | Atur ulang passwordmu — Kekoding | Atur ulang password | auth.passwords pada broker aktif, default 60 menit. |

Email verifikasi/reset mempunyai sapaan nama yang di-escape pada HTML, preheader, tautan cadangan, konteks keamanan dan versi text/plain. HTML dan teks dikirim sebagai multipart melalui notifikasi Laravel yang sudah ada. Nama/alamat pengirim mengikuti konfigurasi mail backend. Alamat bantuan hanya tampil jika APP_CONTACT_EMAIL valid; no-reply tidak otomatis dijadikan kontak bantuan.

## Lokasi kode

- backend/app/Mail/AccountMail.php: teks, varian desain, masa berlaku, reset URL dan data tampilan.
- backend/resources/views/mail/account.blade.php: HTML email bersama, layout fluid maksimum 600px, dukungan padding Outlook dan media query HP.
- backend/resources/views/mail/account-text.blade.php: teks biasa, termasuk URL dengan query string utuh.
- backend/app/Providers/AppServiceProvider.php: toMailUsing untuk VerifyEmail dan ResetPassword. Tipe notifikasi serta route keamanan yang sudah ada tetap digunakan.
- backend/tests/Feature/AccountMailTest.php: signed URL, expiry, MIME multipart, escaping, teks biasa dan kontak bantuan opsional.
- deploy/stage-release.cjs: resources/views ikut paket backend privat berikutnya.

## Pratinjau lokal

Buka [galeri pratinjau](email-preview/index.html), [verifikasi](email-preview/verification.html) atau [reset password](email-preview/password-reset.html). Tersedia PNG desktop/mobile, versi .txt dan .eml pada folder yang sama. Semua memakai penerima fiktif preview@example.invalid dan tautan contoh yang tidak dapat dipakai mengakses akun nyata. Tidak ada email yang dikirim saat membuat pratinjau.

Pratinjau tambahan: [OTP login](email-preview/login-otp.html). Kode 012345 pada contoh ini bukan kode akun nyata. Detail alur ada pada [Login OTP](LOGIN_OTP.md).

Render ulang dengan `php .phase1-setup/home-preview/render-account-mail.php`. Helper hanya berjalan di local dan memakai mail transport array dalam memori.

## Verifikasi tampilan dan batasnya

Suite gabungan setelah perubahan email: **124 tes lulus / 2.327 assertions**. Semua pengujian notifikasi memakai transport in-memory, tanpa pengiriman SMTP.

Uji browser pada lebar 320, 390 dan 900px: tidak overflow; tombol minimal 44px; nama 255 karakter dan URL panjang tetap membungkus. Layout juga diuji tanpa blok style, sehingga isi utama tetap terbaca ketika klien email menghapus media query. Tidak ada request aset eksternal pada pratinjau.

Pratinjau browser bukan pengujian inbox Gmail/Outlook yang sesungguhnya. Sebelum rilis, periksa email di inbox nyata termasuk link, wrapping, folder spam, mode gelap aplikasi email dan perbedaan font/shadow. Tampilan fallback mengutamakan teks dan tombol yang tetap terbaca.

Rujukan implementasi: [Laravel notifications](https://laravel.com/docs/12.x/notifications), [dukungan CSS Gmail](https://developers.google.com/workspace/gmail/design/css).
