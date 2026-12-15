# Integrasi modul Kekoding

Tanggal: 13 Desember 2026. Status: source lokal dan build frontend selesai; pembaruan telah dipasang pada hosting. Hasil pemasangan dan batas pemeriksaannya tersedia di [catatan hosting](HOSTING_UPDATE_2026-12-13.md).

## Fitur pelajar

| Modul | Halaman dan perilaku |
| --- | --- |
| Jalur belajar | `/roadmaps`: katalog, detail, progres tersimpan, tandai selesai dan buka kembali. |
| Referensi | `/resources`, `/cheatsheets`, `/glossary`: pencarian, daftar, dan detail referensi. |
| Tantangan | `/challenges`: detail soal, contoh kasus publik, kirim jawaban JavaScript ke runner backend, dan hasil penilaian. Kasus privat tetap di server. |
| Riwayat jawaban | `/submissions`: daftar dan detail hasil penilaian. |
| Pencarian | `/search`: pencarian lintas modul, filter jenis, dan paginasi. |
| Bookmark | `/bookmarks`: daftar dan hapus; simpan/batalkan dari halaman kelas dan materi. |
| Catatan | `/notes`: tambah, baca, ubah, dan hapus catatan yang terhubung dengan lesson. |
| Playground | `/playgrounds`: simpan, ubah, hapus, dan pratinjau HTML/CSS dalam iframe terisolasi. Tombol simpan tidak ditambahkan kembali pada editor latihan lesson. |
| Bantuan kode | Jelaskan kode, jelaskan error, tinjau kode, serta petunjuk tantangan. Pilihan teks editor menjadi cuplikan penjelasan; hasil AI tidak mengganti kode sumber. |

Halaman pribadi tetap memerlukan akun dan mengikuti otorisasi backend. Modul yang memerlukan verifikasi tetap menggunakan verifikasi akun. Detail yang tidak ditemukan mengembalikan status yang sesuai saat dibuka ulang. Halaman pribadi tidak diindeks mesin pencari.

## Pengelolaan di Studio

- Kelola jalur belajar beserta urutan dan relasi kelas.
- Kelola referensi, lembar ringkas, dan glosarium.
- Kelola tantangan, kasus uji publik/privat, draf, penerbitan, dan pembatalan penerbitan.
- Ubah izin peran, buat akun pengguna, dan atur prasyarat kelas.
- Kelola contoh kode per lesson dan lihat daftar publikasi lintas modul.
- Buat dan tinjau draf tantangan melalui AI. Penerapan otomatis tetap mengikuti kemampuan API: lesson dan kuis dapat diterapkan; hasil jenis lain disalin dan ditinjau manual.

Semua halaman memakai warna, tipografi, kartu kertas, garis, dan bayangan yang telah digunakan aplikasi. Navigasi ponsel/tablet disesuaikan. Modul baru dimuat melalui rute lazy tanpa dependensi npm tambahan.

## Batas pemakaian AI

| Batas | Nilai |
| --- | --- |
| Per akun | 2 permintaan per menit; 20 permintaan per 24 jam |
| Seluruh aplikasi | 8 permintaan per menit; 100 permintaan per 24 jam |
| Jeda antarpermintaan akun | 15 detik, dibagi oleh seluruh tugas AI |
| Permintaan serentak aplikasi | Maksimal 2 |
| Keluaran bantuan pelajar | Maksimal 2.048 token |
| Keluaran pembuatan konten panjang | Maksimal 8.192 token |

Nilai berasal dari `backend/config/gemini.php` dan variabel `AI_*` pada `.env`. Batas berlaku di server, termasuk ketika API dipanggil di luar UI. Cache aplikasi menyimpan penghitung dan lock; gunakan penyimpanan cache bersama jika aplikasi kelak dijalankan pada beberapa server. Jendela harian berjalan selama 86.400 detik, bukan reset otomatis pada tengah malam. Permintaan yang sudah masuk tahap provider dapat menghabiskan kuota meskipun provider gagal. Kegagalan validasi tidak menghabiskan kuota harian provider.

Frontend mencegah klik ganda dan membagikan status tunggu antara lesson, tantangan, dan Studio. Respons `429`, `Retry-After`, dan `X-AI-Cooldown` ditangani dengan hitung mundur. `GET /api/v1/me/ai-limits` menyediakan informasi batas tanpa mengekspos key. Batas jumlah permintaan dan token mengendalikan pemakaian; jumlah biaya sebenarnya tetap mengikuti model dan tarif provider.

## Verifikasi

- Build produksi frontend berhasil, 307 modul, tanpa paket baru.
- Seluruh 199 tes backend lulus dengan 3.447 assertions, menggunakan SQLite terisolasi dan provider AI tiruan.
- Uji browser utama melintasi 138 permintaan API tanpa kegagalan respons atau exception browser. Mencakup alur pelajar dan admin, CRUD, publikasi, progres, dan penilaian tantangan melalui runner JavaScript sebenarnya.
- Uji editor memeriksa seleksi kode, penjelasan error, tinjauan kode, kode sumber tidak berubah, jeda bersama, serta tampilan ponsel.
- Pengujian dilakukan dengan provider Gemini tiruan dan tidak menguji ketersediaan atau biaya panggilan Gemini langsung.
- Data pengujian berada pada database QA terpisah dan tidak disalin menjadi konten atau akun pengguna sebenarnya.

Tidak diperlukan migration baru untuk perubahan library ini. Snapshot konten paket tetap memakai konten pengguna sebelumnya. Katalog tambahan dapat diisi melalui Studio; data QA tidak ikut paket. Runner JavaScript server tetap nonaktif pada shared hosting.

## Cakupan yang sengaja tidak digandakan

Ringkasan riwayat, statistik, dan lanjut belajar tetap memakai `/me/dashboard`; tidak ada permintaan terpisah hanya untuk menaikkan jumlah endpoint yang dipanggil. Endpoint kesehatan, callback OAuth, CSRF, dan alur verifikasi tetap mengikuti kebutuhan infrastrukturnya. Laporan Word/PDF telah direvisi pada 13 Desember 2026 dan memuat integrasi ini. Hasil PageSpeed dan benchmark optimasi sebelumnya tetap diberi konteks historis; pemasangan hosting dan pemeriksaan publik telah dikonfirmasi dalam catatan hosting.
