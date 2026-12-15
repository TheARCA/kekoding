# Login Google Kekoding

Implementasi lokal 12 Desember 2026. OAuth client Web telah dibuat pemilik pada proyek kekoding-login; callback dan origin pada unduhan JSON telah cocok. Kredensial disimpan privat, tidak dicetak atau ditaruh di frontend. Belum diterapkan dan belum diuji dengan Google sungguhan pada domain produksi.

## Alur

POST /api/v1/auth/google memakai CSRF browser, state satu kali (10 menit) dan PKCE S256. Callback server menukar authorization code lalu mengambil profil melalui Laravel Socialite. Hanya scope openid/profile/email; access token sementara tidak disimpan atau dikirim ke React. Cookie sesi Kekoding diregenerasi; login Google yang sukses langsung masuk tanpa OTP email tambahan. Login password mempertahankan aturan OTP yang ada.

Akun baru mendapat peran student dan password acak yang tidak dibagikan. Gmail/Workspace yang authoritative dapat diverifikasi dari provider; email pihak ketiga menjalani verifikasi email Kekoding. Akun lokal terverifikasi dengan Gmail/Workspace yang sama dapat dihubungkan tanpa mengubah id/peran/password/progres. Akun lokal belum terverifikasi, email pihak ketiga yang telah terdaftar, sub yang bertabrakan dan akun ditangguhkan tidak diam-diam ditautkan. Pengguna dapat login/verifikasi/pulihkan password melalui jalur biasa. google_id disimpan unik dan disembunyikan dari resource akun.

Google completion lazy-loaded, memakai hasil callback sekali pakai dalam sesi dan tujuan navigasi hanya path internal. Tombol memakai ikon G resmi dari https://developers.google.com/static/identity/images/g-logo.png, label Indonesia Lanjut dengan Google, satu bingkai penuh, serta warna terang/gelap. Informasi privasi diperbarui. Kebutuhan secret: GOOGLE_LOGIN_ENABLED=true, GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI=https://kekoding.my.id/auth/google/callback.

## Validasi

- Suite lengkap: 177 tes / 3139 assertions lulus sebelum penyesuaian preflight; regresi setelahnya 24 tes / 254 assertions lulus.
- Browser lokal dengan provider simulasi: login code/callback/sesi asli aplikasi, cookie HttpOnly, pemulihan tab baru, pembatalan/expired callback, tampilan mobile/gelap lulus. Tidak memakai akun Google nyata.
- Build frontend lulus; tambahan callback dipecah menjadi chunk terpisah.
- Composer menambahkan Socialite 5.33.0 beserta dependensi; audit saat pemasangan tidak menemukan advisori.
- Perbaikan /auth/session dan favicon dari paket tertunda ikut dimasukkan pada pembaruan ini.

## Pemasangan cPanel oleh pemilik

1. Unggah kekoding-google-login.zip ke /home/keka9787 (HOME), bukan public_html.
2. Ekstrak ke /home/keka9787/google-login. Pastikan apply.php dan manifest.json langsung di folder google-login.
3. Jalankan php google-login/apply.php dari Terminal cPanel. Installer mengecek baseline/checksum, mencadangkan file serta .env privat, memakai maintenance, mengganti source/aset/vendor produksi, menggabungkan hanya konfigurasi Google ke .env, migrasi aditif google_id, preflight, cache, lalu up. Tidak mengimpor konten atau mengganti akun/progres.
4. Jika ada pesan Server file changed, berhenti; jangan paksa overwrite. Jika proses berhenti saat maintenance, laporkan output agar diperiksa sebelum up.
5. Buka halaman masuk produksi di jendela baru; pilih Google dan selesaikan login sendiri. Pastikan progres/peran akun lama tetap ada dan tab baru mengenali sesi.
6. Di Google Auth Platform, periksa Audience. Saat Testing tambahkan akun penguji bila diminta; publikasi aplikasi/branding dan verifikasi domain mengikuti formulir Google. Jangan mengaktifkan billing untuk login ini.

Paket mengandung secret Google privat. Simpan di HOME server dan perangkat pemilik, jangan dibagikan atau diunggah ke repositori. ZIP ini paket pembaruan aplikasi, bukan cadangan database produksi. Backup database sebelum pembaruan tetap lewat cPanel.


Pembaruan tampilan CAPTCHA: ukuran normal/horizontal ketika lebar area minimal 304px, compact hanya jika lebih sempit. Ruang widget disediakan sebelum termuat. Build dan uji browser lokal lebar 320/390/1440 pada daftar, login dan lupa password lolos; perubahan ukuran/tema membatalkan token lama. Belum dipasang ke hosting.


Paket terbaru: kekoding-google-login-v3.zip. Termasuk CAPTCHA responsif serta tombol Google yang dirapikan. Browser lokal login provider simulasi dan tema gelap lulus. Belum dipasang ke hosting.
