# Login GitHub Kekoding

Disiapkan pada 12 Desember 2026. OAuth App dan callback `https://kekoding.my.id/auth/github/callback` sudah dikonfigurasi pemilik. Kredensial hanya disimpan pada konfigurasi privat dan paket pemasangan privat. Belum diuji dengan GitHub sungguhan di produksi.

## Perilaku

- Login memakai sesi cookie, CSRF, state sekali pakai (10 menit), dan PKCE S256. State GitHub terpisah dari Google.
- Scope hanya `user:email`, tanpa akses repositori. Token provider sementara tidak dikirim ke frontend atau disimpan sebagai token akun.
- Akun baru menjalani verifikasi email Kekoding. Hanya email utama GitHub yang terverifikasi diterima.
- Untuk akun Kekoding yang sudah ada, masuk melalui metode lama, buka Profil → Keamanan akun → Hubungkan GitHub. Email utama GitHub harus sama. Identitas akun, peran, password, dan progres tetap dipertahankan.
- Akun yang telah terhubung dapat langsung masuk melalui GitHub. Login password dan Google tetap tersedia.

## Validasi lokal

- Seluruh 188 tes backend / 3334 assertions lulus.
- Build frontend lulus.
- Browser lokal dengan provider simulasi lulus: login Google, menghubungkan GitHub dari profil, keluar, masuk kembali dengan GitHub ke ID akun yang sama, pemulihan sesi tab baru, serta tampilan mobile dan gelap.
- Uji lokal memakai provider simulasi; otorisasi GitHub dan pengiriman email produksi perlu dicoba pemilik setelah pemasangan.

## Pemasangan cPanel

Pembaruan Google/Socialite sebelumnya harus sudah terpasang.

1. Unggah `kekoding-github-login.zip` ke HOME `/home/keka9787`, lalu ekstrak. Folder akhirnya harus `/home/keka9787/github-login`, dengan `apply.php` langsung di dalamnya.
2. Dari Terminal cPanel di HOME, jalankan `php github-login/apply.php`.
3. Installer memeriksa checksum dan versi berkas, membuat cadangan privat, memasang source/aset, menambah kolom identitas GitHub, menggabungkan konfigurasi GitHub ke `.env`, menjalankan preflight dan cache, lalu mengakhiri maintenance. Database akun/progres tidak diimpor ulang.
4. Jika installer berhenti, simpan output error untuk diperiksa. Jangan memaksa overwrite berkas yang ditandai berubah.
5. Setelah pesan selesai, muat ulang halaman masuk dan uji otorisasi GitHub sendiri. Untuk akun lama, hubungkan lewat Profil terlebih dahulu.

Paket mengandung client secret. Simpan di HOME privat, bukan `public_html` atau repositori publik. Berkas database, SMTP, dan secret Google tidak disertakan.
