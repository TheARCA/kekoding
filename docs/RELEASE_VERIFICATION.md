# Hasil verifikasi rilis — 8 Desember 2026

## Verifikasi hosting — 12 Desember 2026

Browser produksi terisolasi: beranda, detail kelas dan login pada lebar 390/1440 px tanpa error JavaScript atau overflow; font comic siap, CAPTCHA login muncul. POST web tanpa CSRF mendapat 419. Pengukuran mobile satu kali per halaman (Chrome headless, cache mati, CPU 4x, latensi 80 ms, unduh 200.000 byte/detik): beranda FCP 1.784 ms/LCP 2.020 ms/CLS teramati 0; detail kelas FCP 1.516 ms/LCP 2.352 ms/CLS 0,0076. Angka ini pengamatan lab, bukan skor Lighthouse atau data lapangan. Bukti: .phase1-setup/live-browser-smoke.json dan live-mobile-performance.json.


Aplikasi aktif pada https://kekoding.my.id sejak sekitar 17.39 WITA. Bukti HTTP disimpan di .phase1-setup/live-release-smoke.json dan live-performance-and-auth.json (artefak lokal privat, bukan untuk publik). API health/katalog, tiga lesson terbit/dua kuis, metadata/canonical/sitemap, HTTP dan www ke HTTPS utama, 404 alamat tidak dikenal/Studio pengunjung/aset hilang, 403 berkas privat, cookie __Host Secure/HttpOnly/SameSite=lax, serta penolakan pendaftaran tanpa CAPTCHA lolos. JS awal 139.425 byte dan CSS 24.019 byte ditransfer dengan Brotli serta Cache-Control 7 hari. Satu pengukuran permintaan berurutan dari komputer pengembang: beranda 225 ms, health 66 ms, detail kelas 83 ms. Ini waktu HTTP sesaat, bukan skor Lighthouse atau Core Web Vitals. Pemilik kemudian mengonfirmasi akun admin, email verifikasi dan login produksi berhasil. Uji HTTP/browser dilakukan oleh agen; uji email/login admin dikonfirmasi pemilik. Reset password produksi dan seluruh progres belajar dengan akun produksi belum diuji terpisah; regresi belajar/kuis lulus pada suite lokal dan browser QA.

Pembaruan 12 Desember 2026: seluruh suite backend lulus 163 tes / 2.954 assertions sesudah pembaruan dependensi keamanan. Audit Composer --no-dev dan npm --omit=dev tidak menemukan advisori. Browser QA kuis kelulusan lulus: aktivitas belum tuntas menolak kuis, gagal menahan lesson, 75% menyelesaikan lesson sekali, percobaan gagal berikutnya tetap memakai nilai terbaik, reload mempertahankan akses, kedua kuis membuka proyek. Paket berisi 6.738 berkas dengan manifest SHA-256 yang diverifikasi, snapshot konten tanpa akun/token, tiga lesson aktif serta mode maintenance awal. Ini bukti lokal; hasil hosting dicatat terpisah setelah deploy.

Verifikasi dilakukan di lokal. Tidak ada deployment atau pengujian akun hosting dalam pekerjaan ini.

- Suite gabungan backend: **121 tes lulus, 2.299 assertions**, durasi 13,79 detik.
- Audit Composer produksi: tidak ada advisori/abandoned package yang dilaporkan.
- Audit npm produksi: 0 kerentanan yang dilaporkan.
- Build Vite: berhasil. Chunk awal sekitar 478 kB; editor CodeMirror sekitar 568 kB dimuat saat diperlukan, masih memberi peringatan ukuran chunk.
- Browser auth: cookie login, CSRF, pemulihan tab, logout dan invalidasi dua sesi setelah perubahan password lulus.
- Browser Studio: media/lampiran/kuis serta halaman operasional dan layout mobile lulus.
- Browser activity builder: alur authoring sampai pelajar, draft recovery, stale conflict dan progress retention lulus.
- Browser bundle produksi: halaman akun/privasi/editor dan CSP lulus.
- Gemini live: HTTP 201 untuk satu draf SEO tervalidasi.

Paket: kekoding-20261208-ready.zip, sekitar 12,4 MiB. Manifest awal memverifikasi 6.703 file; folder publik berisi 12 file yang dipindai tanpa menemukan APP_KEY/key AI. Vendor produksi memuat 78 paket dan tidak menyertakan PHPUnit/paket dev. Snapshot memuat tiga kelas (dua draft lama dan Pengenalan HTML terbit), total 19 lesson; kelas terbit mempunyai 16 lesson. Tidak ada tabel akun/token/progres di snapshot.

Smoke test menggunakan vendor dalam paket, database SQLite memory kosong, migrasi baru dan impor snapshot: lulus. HTML awal kelas dari controller produksi beserta SEO/CSP: lulus. Preflight menolak konfigurasi SMTP/CAPTCHA/email bantuan yang belum lengkap sesuai harapan. Manifest di arsip adalah daftar final setelah panduan ini diperbarui.

SMTP, CAPTCHA hostname produksi, SSL, kemampuan host dan kapasitas beban belum dapat diverifikasi di lokal. Lihat daftar langkah wajib deployment pada RELEASE_READINESS.md.
