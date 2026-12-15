# Pembaruan hosting Kekoding — 13 Desember 2026

Status: **terpasang dan aktif** di https://kekoding.my.id.

Rilis `library-20261213` dipasang setelah pembaruan GitHub dan performa yang
sebelumnya belum tersedia pada server. Tidak ada penggantian `.env` produksi
dengan `.env` lokal, seeder contoh, pengosongan database, atau perubahan data
konten dan progres oleh paket library.

## Urutan pemasangan yang telah selesai

1. Cadangan database produksi diunduh dan diverifikasi sebagai arsip gzip SQL
   yang berisi 46 tabel. Cadangan disimpan secara privat di perangkat pemilik.
2. Tiga ZIP diunggah ke `/home/keka9787`, di luar `public_html`.
3. SHA-256 ketiga ZIP pada server dicocokkan dengan paket lokal.
4. Pembaruan GitHub dipasang. Migrasi tambahan identitas GitHub selesai;
   konfigurasi OAuth digabungkan ke konfigurasi privat yang sudah ada.
5. Pembaruan performa dipasang dan aturan cache aset dipertahankan.
6. Pemeriksaan library lolos: 49 berkas valid dan konfigurasi produksi valid.
7. Pembaruan library dipasang, cache konfigurasi serta tampilan dibangun,
   enam batas AI diverifikasi, rute batas AI diperiksa tetap terlindungi,
   checksum berkas terpasang dicocokkan, lalu maintenance dinonaktifkan.
8. Berkas kredensial GitHub dan ZIP yang memuatnya dibatasi ke izin `0600`.

Cadangan sumber dan konfigurasi library berada di:
`/home/keka9787/.kekoding-backups/library-20261213-145129-06b96e`.
Cadangan ini bersifat privat dan tidak boleh diletakkan di `public_html`.

## Batas AI aktif

| Batas | Nilai |
| --- | --- |
| Permintaan per akun per menit | 2 |
| Permintaan seluruh situs per menit | 8 |
| Permintaan per akun dalam jendela 24 jam | 20 |
| Permintaan seluruh situs dalam jendela 24 jam | 100 |
| Jeda antarpermintaan satu akun | 15 detik |
| Proses bersamaan seluruh situs | 2 |

Batas mencakup bantuan pelajar dan generasi Studio. Kuota membatasi permintaan
aplikasi; kuota atau biaya yang ditetapkan provider tetap berlaku.

## Pemeriksaan produksi

Tujuh belas pemeriksaan HTTP/aset lolos pada 13 Desember 2026 sekitar pukul
22.54 WITA, disusul pemeriksaan konfigurasi publik autentikasi:

- Beranda, kelas, jalur belajar, tantangan, pencarian, dan login merespons 200.
- API kelas tetap memuat satu kelas; API jalur dan tantangan memuat daftar kosong
  karena belum ada konten yang diterbitkan.
- Sesi pengunjung normal mengembalikan 200 dengan `data: null`.
- API batas AI dan referensi menolak pengunjung tanpa akun dengan 401.
- Studio tanpa akun serta alamat tidak dikenal mengembalikan 404.
- JavaScript dan CSS produksi identik dengan build lokal terbaru.
- Aset bernama hash memakai `public, max-age=31536000, immutable`.
- Konfigurasi publik menunjukkan Google, GitHub, dan CAPTCHA aktif.
- Beranda, katalog kelas, dan jalur belajar dirender di Chrome; tidak ada galat
  konsol aplikasi yang terlihat dalam pemeriksaan tersebut.

## Batas verifikasi

Tidak ada pemanggilan provider AI langsung dalam pemeriksaan produksi ini.
Login hingga selesai, pengiriman email, dan interaksi fitur setelah masuk
belum diuji ulang dengan akun produksi. Uji lokal sebelumnya telah lulus
199 kasus backend dengan 3.447 asersi dan pemeriksaan integrasi browser.

Runner penilaian JavaScript server tetap dinonaktifkan pada shared hosting.
Pengaktifan memerlukan runtime terisolasi yang diaudit; paket ini tidak
mengaktifkannya. Editor serta pratinjau HTML/CSS di browser tetap tersedia.

ZIP kelompok, laporan Word/PDF, dan lampiran kode adalah artefak pengiriman
lokal terpisah; pemasangan hosting ini tidak membangun ulang artefak tersebut.
