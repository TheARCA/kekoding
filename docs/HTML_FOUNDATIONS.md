# Kelas Pengenalan HTML Kekoding

Kelas pertama untuk pengguna adalah **Pengenalan HTML**, dengan slug `belajar-html-dari-nol`. Naskah pembelajaran berbahasa Indonesia tersimpan di repository dan dimasukkan ke database melalui `HtmlFoundationsSeeder`.

Sejak 8 Desember 2026 seluruh 16 lesson memakai 48 aktivitas interaktif dengan pemeriksaan Laravel dan progres per langkah. [Panduan aktivitas](GUIDED_LESSONS.md) menjelaskan isi, kunci lesson, mode Studio, dan cara memperbarui instalasi yang sudah ada. Materi Markdown tetap tersedia sebagai penjelasan lengkap.

## Isi dan hasil belajar

Kelas terdiri dari **4 bab dan 16 lesson**, disusun ulang pada 7 Desember 2026. Pengguna mengenali editor dan elemen terlebih dahulu, menyusun konten, mempelajari struktur/data/formulir, lalu membangun dan memeriksa proyek profil. Setiap lesson memuat tujuan, penjelasan, contoh atau kerangka kode, latihan, dan pemeriksaan hasil. Setiap bab memiliki kuis lima soal dengan penilaian otomatis, pembahasan, dan riwayat pribadi; refleksi proyek tetap berupa pemeriksaan mandiri dan tidak menerbitkan sertifikat. Lihat [panduan kuis evaluasi](CHAPTER_QUIZZES.md) serta [editor dan penyimpanan latihan](LESSON_PLAYGROUND.md).

| Bab | File materi di `backend/database/content/html-basics/` |
| --- | --- |
| Fondasi HTML dan editor web | `web-dan-html.md`, `siapkan-folder-proyek.md`, `elemen-tag-dan-atribut.md`, `struktur-dokumen.md` |
| Teks, tautan, dan gambar | `judul-paragraf-daftar.md`, `makna-teks-dan-karakter.md`, `tautan-dan-navigasi.md`, `gambar-dan-alt.md` |
| Struktur, data, dan formulir | `struktur-semantik.md`, `tabel-data.md`, `jenis-isian-formulir.md`, `formulir-dan-label.md` |
| Proyek dan pemeriksaan halaman | `bangun-halaman-profil.md`, `uji-halaman-dengan-keyboard.md`, `periksa-perbaiki-html.md`, `evaluasi-dan-langkah-lanjut.md` |

Urutan, judul, deskripsi, dan metadata SEO awal berada dalam [`course.php`](../backend/database/content/html-basics/course.php). Contoh kode terdapat langsung di Markdown, sehingga tidak digandakan dalam `code_examples`. Latihan formulir tidak mengirim pesan; pengguna diminta memakai data latihan. Aset gambar contoh tersedia dalam lingkungan pratinjau web sebagai `gambar/kegiatan.svg`.

### Urutan lengkap

| Urutan | Lesson | Hasil yang diperiksa |
| --- | --- | --- |
| 1.1 | Web, browser, dan peran HTML | Memahami peran struktur, tampilan, browser, dan server. |
| 1.2 | Kenali editor dan jalankan kode pertamamu | Mengubah, menjalankan, dan menyimpan judul/paragraf. |
| 1.3 | Elemen, tag, dan atribut | Membedakan elemen/tag/atribut serta merapikan nesting dan ID. |
| 1.4 | Struktur dokumen dan Hello World! | Menulis dokumen dengan doctype, head, body, bahasa, dan metadata. |
| 2.1 | Judul, paragraf, dan daftar | Menyusun hierarki judul dan daftar sesuai urutannya. |
| 2.2 | Makna teks dan karakter khusus | Memakai strong/em, menampilkan tanda HTML, dan menulis komentar. |
| 2.3 | Tautan dan navigasi | Menautkan bagian melalui ID serta memilih teks tautan. |
| 2.4 | Gambar dan teks alternatif | Menambahkan gambar, alt, ukuran, dan keterangan. |
| 3.1 | Struktur semantik halaman | Mengelompokkan header, nav, main, section/article, dan footer. |
| 3.2 | Tabel untuk data | Menyusun caption, kepala kolom, dan sel data yang konsisten. |
| 3.3 | Mengenal jenis isian formulir | Mencoba teks/email/angka/checkbox, nilai awal, dan batas angka. |
| 3.4 | Formulir dan label | Menghubungkan label/isian dan memahami batas validasi browser. |
| 4.1 | Bangun halaman profilmu | Menggabungkan kebutuhan halaman menjadi proyek pribadi. |
| 4.2 | Uji halaman dengan keyboard | Mencatat hasil Tab, Shift+Tab, Enter, dan pemeriksaan fokus. |
| 4.3 | Periksa dan perbaiki HTML | Memperbaiki ID, fragmen, dan struktur berdasarkan pemeriksaan. |
| 4.4 | Evaluasi proyek dan langkah berikutnya | Merefleksikan proyek dan mengerjakan evaluasi konsep akhir bab. |

Kuis ditempatkan setelah lesson 1.4, 2.4, 3.4, dan 4.4. Masing-masing berisi lima soal; kelulusan minimal 80%. Proyek dan bacaan tetap diperiksa terpisah dari nilai kuis. Kode latihan disimpan per lesson: petunjuk proyek menjelaskan cara membuka versi lama atau menyalin ke lesson pemeriksaan.

## Memasang materi

Dari folder `backend`:

```powershell
php artisan db:seed --class=HtmlFoundationsSeeder
php artisan db:seed --class=HtmlChapterQuizSeeder
```

`DatabaseSeeder` juga memakai seeder ini untuk instalasi baru. Seeder berjalan dalam transaksi, tidak membuat akun, dan tidak mengganti materi atau deskripsi yang sudah diedit ketika slug kelas telah tersedia. Perubahan file Markdown setelah pemasangan tidak otomatis mengganti isi database; edit lesson melalui API admin yang sudah tersedia. Untuk instalasi baru, berkas sumber terbaru digunakan saat kelas pertama kali dibuat.

Saat pertama kali kelas dibuat, seeder mengarsipkan course contoh `demo-uas-html` hanya jika judul serta deskripsinya masih sama dengan data bawaan `DemoShowcaseSeeder`. Data lesson, enrollment, completion, dan riwayat course lama tetap disimpan. Course lain tidak diubah. Seeder demo tetap tersedia untuk pengujian terpisah; jangan menjalankannya untuk mengisi katalog pengguna.

### Memperbarui kelas lama dari 12 menjadi 16 lesson

```powershell
php artisan db:seed --class=HtmlCurriculumV2Seeder
```

[`HtmlCurriculumV2Seeder`](../backend/database/seeders/HtmlCurriculumV2Seeder.php) menambahkan empat lesson dan mengubah urutan tanpa membuat ulang lesson lama. ID, slug, status, tanggal publikasi, enrollment, completion, workspace, dan riwayat kuis dipertahankan. Konten/judul/deskripsi bawaan diperbarui hanya jika masih cocok dengan metadata atau hash asal dari [`curriculum-upgrade-v2.json`](../backend/database/content/html-basics/curriculum-upgrade-v2.json). Konten hasil suntingan editor tetap dipakai; lesson tambahan dipertahankan setelah urutan inti. Deskripsi kuis bawaan diselaraskan dengan nama bab tanpa mengganti pertanyaan atau hasil.

Jika seluruh empat lesson baru sudah tersedia, rerun tidak mengatur ulang materi atau posisi hasil suntingan editor. Jika lesson/bab asal telah dihapus atau dipindahkan, upgrade dibatalkan sebelum mengubah kurikulum. Seeder ini khusus untuk kelas dengan struktur asal; tidak dijalankan otomatis oleh seeder instalasi baru.

Total progres kini 16 lesson. Contohnya, satu penyelesaian lama tetap tersimpan dan ditampilkan sebagai **1/16 (6%)**. Pengguna yang pernah menyelesaikan 12 lesson lama akan melihat **12/16 (75%)** sampai empat lesson baru diselesaikan. Hasil kuis lama tetap tersimpan.

## Halaman detail dan alur belajar

Halaman `/courses/belajar-html-dari-nol` dibangun oleh [`course-detail.jsx`](../frontend/src/course-detail.jsx) dan [`course-detail.css`](../frontend/src/course-detail.css). Komponen menampilkan judul, deskripsi, bahasa, tingkat kesulitan, jumlah bab/lesson, kurikulum, prasyarat bila tersedia, serta panel enrollment. Angka, daftar lesson, dan progres berasal dari API.

Pembaruan tampilan 8 Desember 2026:

- Ringkasan kelas dengan tipografi Papernotes, metadata, dan deskripsi per paragraf; panel belajar memiliki sampul bahasa pemrograman serta jumlah bab/lesson/evaluasi dari API.
- Accordion bab memiliki empat aksen warna, tombol **Buka semua bab / Tutup semua bab**, dan indikator penyelesaian per bab untuk enrollment yang tersedia. Lesson selesai dan lesson berikutnya diberi penanda; bab untuk lesson berikutnya dibuka setelah progres dimuat.
- Efek masuk singkat, hover tombol/panah, gerak tanda kode pada sampul, serta transisi buka/tutup accordion jika browser mendukungnya. Semua animasi/transisi baru hanya aktif ketika `prefers-reduced-motion: no-preference`.
- Panel belajar berada di kanan dan sticky pada desktop dengan tinggi layar memadai; pada HP berada setelah ringkasan kelas. Layar desktop pendek memakai panel statis agar seluruh kontrol tetap dapat dijangkau.
- Verifikasi browser menggunakan API/database lokal: buka/tutup semua bab, accordion via Enter, lebar 320/390/768/1024/1440, mode gelap, reduced motion, gerbang login pengunjung, enrollment student, navigasi lesson, dan penanda lesson berikutnya. Tidak ada page error. Akun QA serta enrollment sementara dibersihkan; build produksi berhasil. Peringatan ukuran bundle utama Vite yang sudah ada masih muncul.

- Pengunjung melihat ringkasan serta judul lesson. Tombol daftar menyimpan rute kembali; isi lesson memerlukan login dan email terverifikasi.
- Student terverifikasi menekan **Ikuti kelas**: `PUT /api/v1/me/enrollments/{course}`, kemudian diarahkan ke lesson. Pembaca mencatat visit setelah enrollment tersedia.
- Student yang sudah mengikuti kelas melihat progres dari `GET /api/v1/me/enrollments/{course}`. **Lanjut belajar** mengutamakan `last_lesson_id` yang belum selesai, lalu lesson pertama belum selesai sesuai kurikulum; **Ulangi materi** membuka lesson pertama ketika seluruh lesson tuntas.
- Kunjungan dicatat oleh pembaca, termasuk saat membuka tautan lesson langsung. Kegagalan visit dapat dicoba ulang tanpa membuat enrollment baru.
- Administrator bisa membuka materi tanpa membuat enrollment student. Akun belum terverifikasi diarahkan ke verifikasi; sesi kedaluwarsa dibersihkan dan diarahkan ke login.

Pembaca lesson berada di [`lesson-reader.jsx`](../frontend/src/lesson-reader.jsx), dengan pengelolaan progres di [`lesson-learning.js`](../frontend/src/lesson-learning.js). `catalog.jsx` mengekspor komponen halaman tersebut. Penyelesaian lesson dihitung oleh backend; mengunjungi lesson saja tidak membuatnya selesai. Panduan pembaca terbaru tersedia di [LESSON_READER.md](LESSON_READER.md).

## Rujukan teknis

Penjelasan, contoh, latihan, dan brief proyek ditulis untuk kelas Kekoding. Tautan rujukan juga tersedia pada masing-masing lesson:

- [WHATWG HTML Standard](https://html.spec.whatwg.org/multipage/introduction.html)
- [MDN: struktur konten HTML](https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Structuring_content)
- [MDN: pengelolaan file](https://developer.mozilla.org/en-US/docs/Learn_web_development/Getting_started/Environment_setup/Dealing_with_files)
- [MDN: tautan](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/a), [gambar](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/img), [tabel](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/table), [input](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input)
- [W3C WAI: struktur halaman](https://www.w3.org/WAI/tutorials/page-structure/) dan [label formulir](https://www.w3.org/WAI/tutorials/forms/labels/)

## Verifikasi penyusunan ulang — 7 Desember 2026

- **23 tes backend / 447 assertions** lulus, termasuk upgrade yang menjaga ID, publikasi, progres, kode, dan snapshot hasil kuis; rerun; suntingan editor; serta pembatalan jika lesson asal hilang.
- MySQL lokal berisi empat bab dengan masing-masing empat lesson dan satu kuis. Empat lesson baru ditambahkan dan empat naskah lama diperbarui. Pemeriksaan sebelum/sesudah memastikan rekam belajar dan ID lama tetap sama.
- Browser membuka seluruh 16 lesson dan menjalankan contoh baru: atribut, karakter HTML, input angka/checkbox, dan navigasi keyboard. Penyimpanan nyata dan penyelesaian pertama menghasilkan **1/16 (6%)**. Lebar 320–1440 piksel yang diperiksa tidak mengalami overflow dokumen.
- Akun QA beserta kode dan aktivitas sementara dibersihkan. Kuis tetap terpasang di lesson terakhir tiap bab; soal, ID kuis, dan hasil lama dipertahankan.

## Verifikasi awal — 4 Desember 2026

- 20 tes backend terkait konten/learning lulus dengan 447 assertions pada SQLite in-memory, termasuk 3 tes baru untuk kurikulum, akses materi, keamanan rerun seeder, serta pengarsipan sample tanpa menghapus data.
- Browser pada Laravel/MySQL lokal lulus untuk enrollment nyata, kunjungan lesson, penyelesaian pertama, progres 1/12 (8%), dan lanjut ke lesson kedua tanpa enrollment duplikat. Akun QA beserta enrollment, completion, aktivitas, dan tokennya dibersihkan.
- Browser dengan respons API simulasi menguji course 404/503, retry enrollment, kegagalan visit setelah enrollment, progres 100%, pemulihan layanan progres, verifikasi, administrator, dan sesi kedaluwarsa.
- Tampilan 320–1440 piksel dan mode gelap diperiksa tanpa overflow. Build React berhasil; peringatan ukuran bundle utama Vite masih ada.

Halaman detail dan materi ini telah diuji secara lokal. Konfigurasi hosting, email, CAPTCHA produksi, dan perbaikan penyimpanan sesi masih mengikuti status di [`BACKEND_READINESS.md`](BACKEND_READINESS.md).
