# Pembaruan performa 12 Desember 2026

Laporan pemilik menunjukkan mobile Performance 96, Accessibility 100, Best Practices 100, dan SEO 100. LCP 1,8 detik, TBT 0 ms, CLS 0,008, dan Speed Index 4,9 detik. Angka tersebut berasal dari tangkapan layar produksi sebelum pembaruan ini.

## Perubahan

- Laravel menyertakan data pengaturan situs dan hasil guard cookie pada HTML privat. Data memakai resource akun yang sama dengan endpoint sesi; tidak berisi password, token, atau identitas provider. JSON tidak executable dan karakter HTML di-escape. HTML tetap `private, no-store`.
- Browser tidak lagi perlu meminta `/auth/session` lalu `/site-settings` sebelum beranda produksi tampil. Pengaturan tetap berasal dari database. Vite atau server lama tanpa data HTML tetap memakai API fallback.
- Halaman akun, kelas, detail kelas, profil, dashboard, dan halaman informasi dimuat sesuai navigasi. Guard akun kecil tetap tersedia di awal; editor dan Studio tetap dimuat terpisah.
- Judul, deskripsi hero, dan contoh kode langsung terlihat. Animasi interaksi, pergantian hasil, dan hover tetap tersedia.
- Aset JS/CSS dengan nama berisi hash mendapat cache satu tahun dan `immutable`. Font/nama aset tanpa hash mempertahankan kebijakan sebelumnya. HTML, respons API, dan data akun tidak memakai cache publik tersebut.

## Validasi

- Build frontend lulus. JavaScript awal gzip sekitar 148 → 126 KB; CSS awal gzip sekitar 25 → 9,5 KB, dibanding build GitHub sebelumnya.
- Seluruh 192 tes backend / 3378 assertions lulus. Termasuk sesi guest/aktif/suspended, token API yang tidak boleh menjadi cookie, data HTML yang aman dari penutupan script, dan pembatasan akun belum terverifikasi.
- Browser dengan server Laravel lokal dan provider simulasi: Google masuk, GitHub dihubungkan melalui profil, keluar lalu masuk dengan GitHub ke ID akun yang sama, serta pemulihan tab baru lulus.
- Browser perbandingan build produksi: navigasi kelas/login, tampilan comic dan gelap, interaksi contoh kode, layout mobile/desktop, stale cookie, bootstrap member, Content Security Policy, dan fallback tanpa bootstrap lulus; tidak ada runtime error.
- Simulasi terkontrol lokal sekali per build: viewport 390×844, cache kosong, gzip, CPU 4×, latency 80 ms, unduh 200 KB/s. Endpoint sesi dan settings simulasi masing-masing ditunda 900 ms. Judul tampil 2840 → 1416 ms, LCP teramati 2660 → 1376 ms. Ini bukan skor Lighthouse atau hasil produksi. Data lengkap tersimpan di `.phase1-setup/performance-comparison.json`.
- Installer lolos lint PHP dan pemeriksaan checksum paket. Installer belum dijalankan pada hosting.

## Pemasangan melalui cPanel

1. Jika memasang pembaruan GitHub juga, pasang paket GitHub terlebih dahulu, kemudian paket performa ini. Jangan memasang paket GitHub lama setelah paket performa.
2. Unggah `kekoding-performance-update.zip` ke HOME `/home/keka9787`, lalu ekstrak. Folder akhirnya `/home/keka9787/performance-update`, dengan `apply.php` langsung di dalamnya.
3. Dari Terminal cPanel di HOME, jalankan `php performance-update/apply.php`.
4. Installer memeriksa versi/checksum, membuat backup privat, memakai maintenance selama pemasangan, mengganti source/aset, menambahkan aturan cache tanpa mengganti handler PHP cPanel, menjalankan preflight lalu mengakhiri maintenance. Tidak ada migrasi database, penggantian konfigurasi privat, atau impor ulang akun/progres.
5. Jika ada `Server file changed` atau error lainnya, simpan output untuk diperiksa; jangan paksa overwrite. Backup tersimpan di `.kekoding-backups/performance-<waktu UTC>`.
6. Setelah selesai, muat ulang situs dan uji PageSpeed mobile/desktop beberapa kali. Pastikan beranda, masuk/keluar, kelas, dan lesson berfungsi. Skor dapat berubah antar pengujian; jangan menganggap skor 100 terjamin.

Paket ini tidak mengandung secret OAuth atau `.env`. Backend dan frontend diperbarui bersama agar data awal HTML dapat digunakan.
