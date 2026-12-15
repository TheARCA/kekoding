# Kurikulum asli Kekoding: Elemen dan Struktur

Versi 12 Desember 2026. Kelas **Belajar HTML** menggunakan contoh jurnal belajar pribadi. Naskah, soal, petunjuk, contoh, dan proyek ditulis untuk Kekoding; screenshot platform lain menjadi referensi interaksi pada tahap desain sebelumnya.

Bab ini memiliki tiga lesson terbit, 29 aktivitas, dan dua kuis dengan total 16 soal. Proyek merupakan lesson terakhir dengan satu aktivitas HTML yang berisi empat instruksi berurutan. Enam belas lesson lama tetap draft.

| Lesson | Materi | Evaluasi |
| --- | --- | --- |
| Pengenalan HTML | Pengenalan; anatomi; body; struktur; judul; kelompok isi; atribut; paragraf/span; strong/em; br; ul; ol; gambar; alt; video dan alternatif teks; tinjauan | 8 soal, lulus 75% |
| Dokumen dan Navigasi | Kerangka; bahasa/charset; title dan h1; viewport; tautan absolut; tab baru; alamat relatif; fragmen; spasi; indentasi; komentar; tinjauan | 8 soal, lulus 75% |
| Proyek Mini: Jurnal Belajarku | Dokumen lengkap; pengenalan pribadi; daftar target; gambar dan navigasi fragmen | Pemeriksaan kode kumulatif dalam empat instruksi |

Aktivitas HTML memakai editor gelap, petunjuk dan contoh salin per instruksi, pemeriksaan di server, serta progres parsial. Satu pengiriman meluluskan paling banyak satu instruksi baru. Bacaan anatomi memakai diagram; konsep yang tidak membutuhkan berkas editor memakai pertanyaan pilihan ganda. Lesson selanjutnya mengikuti aturan penyelesaian lesson yang sudah ada. Seluruh kuis terbit pada lesson wajib lulus sesuai ambang di Studio (75% pada bab ini). Nilai terbaik dipakai agar retake gagal tidak menghilangkan kelulusan. Kuis baru dapat dimulai setelah semua aktivitas tuntas; lulus seluruh kuis otomatis menyimpan penyelesaian lesson. Rekam penyelesaian lama yang belum memenuhi kuis dipertahankan sebagai riwayat, tetapi tidak membuka lesson berikutnya.

Gambar `gambar/kegiatan.svg` merupakan aset virtual latihan yang sudah didukung pratinjau. Materi video membahas markup, kontrol, takarir, dan transkrip melalui penjelasan serta pertanyaan, tanpa menjanjikan berkas video yang tidak tersedia. Alamat relatif dinilai sebagai pemahaman konsep karena editor saat ini memakai satu berkas HTML. Tautan luar dan tab baru tetap diblokir di pratinjau; fragmen dalam halaman dapat digunakan. Title pada iframe tidak mengganti judul tab aplikasi.

## Pengelolaan dan pemasangan

Konten aktif berada dalam database dan dikelola lewat Studio: lesson → aktivitas untuk naskah/rubrik/petunjuk/kode awal, serta lesson → kuis untuk soal dan jawaban. Proyek memakai penyusun HTML yang sama, tanpa jalur khusus berdasarkan ID atau slug di React.

Source awal ada pada `backend/database/content/html-basics/kekoding-introduction.php` dan `kekoding-original.php`. File kedua mengembalikan definisi deklaratif serta contoh jawaban privat untuk pemeriksaan editorial. Hanya definisi aktivitas yang diterbitkan; jawaban dan rubrik tidak ikut API pelajar.

Pemasangan eksplisit setelah backup:

```powershell
cd backend
php artisan db:seed --class=HtmlElementsChapterSeeder
```

Seeder mempertahankan suntingan Studio dan kuis yang sudah tersedia. Perluasan lesson pertama hanya dilakukan bila struktur awal berisi empat ID yang dikenal. Draft aktivitas yang belum diterbitkan menghentikan pemasangan agar tidak tertimpa. Seeder tidak menerbitkan atau menghapus lesson lama. Gunakan backup database terbaru saat memindahkan situs: menjalankan seeder bukan pengganti ekspor konten yang sudah disunting.

Tes `HtmlElementsChapterTest` memeriksa validitas seluruh definisi, contoh jawaban, kerangka kosong, rubrik proyek negatif, penguncian lesson, penyimpanan nilai kuis, dan pemasangan ulang tanpa menimpa suntingan. Tes aktivitas yang ada tetap memeriksa retensi progres, petunjuk, serta keamanan pemeriksaan.
