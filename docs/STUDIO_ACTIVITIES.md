# Panduan Penyusun Aktivitas di Kekoding Studio

**12 Desember 2026:** seluruh bab Elemen dan Struktur sudah memakai konten asli dengan 29 aktivitas, dua kuis, dan proyek jurnal. Katalog pemeriksaan kini mencakup h3–h6, span, br, class, width/height, target, serta rel. Proyek memakai form HTML dan pemetaan instruksi yang sama. [Kurikulum aktif](HTML_ELEMENTS_CURRICULUM.md).

Pembaruan 9 Desember 2026. Admin dapat membuat dan mengubah aktivitas lewat form pada **Studio → Kelas → Bab → Lesson → Aktivitas interaktif**. Fitur ini mendukung pilihan ganda, latihan HTML dengan pemeriksaan otomatis, serta penjelasan visual dengan konfirmasi baca. Tidak perlu mengedit file PHP atau JSON. Isi materi dan contoh HTML tetap perlu ditinjau orang yang memahami topiknya.

## Menambahkan penjelasan visual

Pilih **Tambah penjelasan visual**, lalu isi judul, penjelasan Markdown, instruksi membaca, **Tag pada diagram**, dan **Isi elemen pada diagram**. Diagram elemen HTML dibentuk langsung dari data tersebut; gunakan pasangan tag seperti p atau h1. Gambar, input dan meta tidak tersedia karena tidak memakai tag penutup. Isi diagram diperlakukan sebagai teks, bukan kode yang dijalankan.

Pelajar melihat materi dan diagram tanpa editor. **Sudah saya baca** menyimpan konfirmasi baca setelah langkah sebelumnya selesai. Ini tidak membuktikan pemahaman; gunakan kuis atau latihan HTML untuk penilaian. Pratinjau Studio menyediakan tombol yang sama tanpa menulis progres student. Perubahan penjelasan, instruksi atau diagram setelah publikasi memerlukan konfirmasi baca ulang; hasil latihan kode dengan aturan yang sama tetap dipertahankan.

## Mulai dari template

File yang tampil kepada pelajar diatur pada **Kode awal dan ringkasan lesson → File editor pelajar**. index.html selalu tersedia; aktifkan **Sertakan style.css untuk latihan CSS** jika diperlukan. Aktivitas tanpa konfigurasi eksplisit menggunakan HTML saja, kecuali materi/contoh kode lesson memuat CSS. Tombol Jalankan tetap mendukung Ctrl+Enter tanpa badge shortcut. Tombol Simpan latihan tidak ditampilkan pada panel pelajar; draf browser tetap tersedia saat reload tab yang sama.

Untuk latihan yang harus mulai dari kode berbeda, aktifkan **Gunakan kode awal khusus langkah ini** pada langkah HTML. Kosongkan kolom **Kode awal HTML langkah ini** untuk editor kosong. Draf langkah tersebut terpisah dari latihan lain dan tetap tersedia saat kembali/reload; Reset mengembalikannya ke kode awal langkah. Nonaktifkan pilihan untuk memakai workspace lesson bersama. Pratinjau Studio mengikuti kode awal langkah yang dipilih. Penjelasan langkah mendukung Markdown, termasuk backtick untuk istilah kode dan blok berpagar tiga backtick untuk contoh; HTML mentah ditampilkan sebagai teks.

1. Masuk dengan akun admin aktif dan email terverifikasi. Buka lesson yang ingin dikelola. Untuk lesson baru, isi judul dan simpan sebagai draft terlebih dahulu.
2. Pilih tab **Aktivitas interaktif**. Jika belum ada aktivitas, tekan **Gunakan template judul HTML**. Template menyediakan pertanyaan tentang h1, jawaban benar, kode awal, dan latihan mengubah teks menjadi Hello World!.
3. Pilih langkah pada daftar sebelah kiri. Ubah judul, penjelasan singkat, dan contoh jika diperlukan. **Kode awal dan ringkasan lesson** mengatur isi awal editor dan pesan ketika semua langkah tuntas.
4. Pada pilihan ganda, isi pertanyaan serta pilihan jawabannya. Tandai satu jawaban benar melalui radio di sebelah pilihan. Maksimal enam pilihan; teks pilihan harus berbeda sebelum publikasi.
5. Pada latihan HTML, isi instruksi, satu instruksi per baris. Pilih pemeriksaan melalui form dan isi keterangan checklist yang akan dibaca pelajar.
6. Tekan **Pratinjau pelajar** untuk menguji susunan saat ini, termasuk perubahan yang belum disimpan. Uji jawaban yang benar dan yang salah. Tombol **Jalankan pratinjau** memperlihatkan HTML, sedangkan **Periksa langkah** memakai grader Laravel yang sama dengan pelajar.
7. Tekan **Simpan draft aktivitas**. Draft boleh belum lengkap dan belum mengganti versi pelajar. Setelah lengkap, pilih **Terbitkan aktivitas**.
8. Untuk lesson baru yang masih draft, buka tab **Materi & informasi**, lalu **Terbitkan**. Kelas induk juga harus terbit. Publikasi aktivitas dan publikasi lesson adalah dua pengaturan berbeda.

Materi Markdown pada tab Materi & informasi menjadi penjelasan tambahan. Lesson dengan aktivitas valid dapat diterbitkan tanpa menulis ulang penjelasan sebagai Markdown. Lesson bacaan biasa tetap memerlukan materi. AI Mentor memakai penjelasan aktivitas sebagai konteks bila materi referensi kosong.

## Pengantar sebelum pertanyaan dan praktik

Buka **Pengantar sebelum aktivitas (opsional)**, lalu isi **Judul pengantar** dan **Isi pengantar**. Pisahkan paragraf dengan baris kosong. Pada halaman belajar, pengantar tampil lebih dulu; **Lanjut ke aktivitas** membuka pertanyaan atau praktik. **Baca pengantar** membuka kembali bacaan. Keduanya tidak mengubah progres penilaian. Pengantar dapat diuji melalui Pratinjau pelajar sebelum menyimpan draft. Kosongkan kedua isian untuk menonaktifkan; pengantar yang diterbitkan memerlukan judul dan isi lengkap.

Thumbnail kelas diatur terpisah pada **Studio → Kelas → Informasi kelas → Thumbnail kelas**. Isikan URL gambar dan deskripsinya; URL dapat berupa HTTP/HTTPS atau path aset lokal seperti `/images/html5.webp`. Logo kelas dan materi lesson disimpan sebagai data, sehingga tidak perlu mengubah komponen React.

## Membuat pemeriksaan HTML

Instruksi HTML kini disunting per kotak melalui **Teks instruksi 1**, **Teks instruksi 2**, dan seterusnya. **Tambah instruksi** menambah kotak baru; isi Markdown dapat memuat tag dengan backtick, blok kode berpagar untuk disalin, serta catatan di bawahnya. Tidak perlu menggabungkan semuanya dalam satu baris.

Setiap kotak mempunyai bagian **Petunjuk instruksi N** dengan kolom teks dan contoh kode sendiri. Petunjuk tampil sebagai accordion tepat di bawah instruksi terkait; petunjuk berikutnya tersedia setelah instruksinya terbuka. Kosongkan teks dan kode untuk menonaktifkan petunjuk nomor tersebut. Menambah/menghapus instruksi ikut menambah/menghapus pengaturan petunjuk yang sesuai. Aktivitas HTML lama tanpa pengaturan khusus memakai petunjuk lama pada instruksi pertama. Petunjuk umum tetap dipakai untuk pilihan ganda dan bacaan. Mengubah petunjuk tidak menghapus progres.

Aktifkan **Periksa instruksi satu per satu**, lalu pilih pemeriksaan untuk masing-masing instruksi. Semua pemeriksaan harus digunakan dan setiap instruksi harus memiliki sedikitnya satu pemeriksaan. Misalnya: instruksi pertama memeriksa body, instruksi kedua memeriksa paragraf di dalam body. Pelajar menjalankan instruksi pertama agar instruksi kedua terbuka; satu request hanya memeriksa satu instruksi baru. Instruksi terkunci tampil redup dengan tombol salin nonaktif. Pemeriksaan instruksi selanjutnya juga menguji kembali syarat sebelumnya pada snapshot kode yang sama.

Progres per instruksi tersimpan di backend dan dipulihkan setelah reload. Preview Studio mengikuti urutan yang sama tanpa menyimpan progres student. Perubahan aturan atau pemetaan pemeriksaan saat publikasi dapat meminta pengerjaan ulang aktivitas terkait; perbaikan teks instruksi HTML tidak menghapus progres yang syaratnya sama. Untuk deployment, jalankan migrasi `2026_12_09_000051_add_instruction_progress_to_lesson_activity_progress.php` bersama migrasi lain.

Misalnya tugasnya: “Tambahkan judul Profil Saya.”

| Form | Isi |
| --- | --- |
| Jenis pemeriksaan | Elemen HTML |
| Checklist untuk pelajar | Ada judul utama dengan teks Profil Saya. |
| Elemen yang diperiksa | h1 |
| Syarat isi teks | Teks harus sama persis |
| Teks yang harus sama | Profil Saya |

Untuk paragraf perkenalan, pilih elemen p, syarat Minimal panjang teks, lalu isi 10. Untuk gambar, pilih img, buka **Syarat tambahan**, tambahkan atribut src bernilai `gambar/kegiatan.svg`, serta atribut alt yang wajib terisi.

Syarat tambahan juga menyediakan induk langsung dan minimal jumlah elemen. Contoh: dua butir daftar memakai elemen li, induk langsung ul, dan minimal jumlah 2. Beberapa atribut pada pemeriksaan yang sama harus ada pada elemen yang sama. Semua pemeriksaan sebuah langkah harus lulus.

DOCTYPE tersedia sebagai jenis pemeriksaan tersendiri. Elemen dan atribut dipilih dari daftar yang didukung. Tidak ada kolom kode pemeriksaan JavaScript/PHP/XPath. Pemeriksaan otomatis menilai target struktur yang dipilih, bukan seluruh standar HTML, desain visual, atau aksesibilitas halaman.

## Mengatur langkah

- **Tambah pilihan ganda / Tambah latihan HTML / Tambah penjelasan visual** membuat langkah baru, maksimal 20 per lesson.
- Panah naik/turun mengubah urutan. Tombol duplikasi membuat salinan dengan identitas langkah baru. Hapus hanya mengubah draft sampai diterbitkan.
- Petunjuk dan pesan berhasil/coba lagi dapat diatur per langkah. Contoh kode opsional. Pertanyaan, penjelasan, instruksi dan pemeriksaan yang diperlukan harus lengkap sebelum publikasi.
- Pratinjau menyediakan pilihan semua langkah untuk admin. Ini tidak melewati aturan urutan bagi pelajar dan tidak membuat enrollment, nilai, atau progres student.
- **Buang draft tersimpan** membuang draft beserta perubahan lokal setelah konfirmasi; versi terbit dan riwayat belajar tetap disimpan.

## Draft, konflik edit dan progres pelajar

Aktivitas terbit tetap digunakan selama admin menyunting draft. Form menyimpan perubahan lokal pada sessionStorage per akun/lesson serta menyimpan draft server setelah tombol Simpan ditekan. Draf lokal yang cocok dengan revisi server dipulihkan setelah refresh, termasuk langkah yang dipilih. Draf dari revisi lama ditawarkan untuk ditinjau, bukan diterapkan otomatis.

Setiap save/publish/discard memerlukan nomor revisi yang terakhir dibaca. Jika tab atau admin lain telah menyimpan perubahan, API mengembalikan 409. **Muat status server** mengambil keadaan terbaru; draf lokal tetap tersedia untuk ditinjau. Kegagalan jaringan/5xx dianggap belum pasti, sehingga tombol tulis dikunci sampai status server dimuat. Request tidak diulang otomatis.

Publikasi membuat versi baru bila definisinya berubah. Langkah dengan ID dan syarat kelulusan yang sama mempertahankan progres. Perubahan target HTML, pertanyaan, pilihan, atau jawaban benar membuat langkah tersebut perlu dikerjakan lagi. Perbaikan penjelasan, judul, hint atau label checklist tidak menghapus hasil yang masih sesuai. Salinan langkah mempunyai ID baru dan perlu dikerjakan.

Catatan progres lama dan penyelesaian lesson tidak dihapus. Pengguna yang sudah pernah menyelesaikan lesson tetap memiliki riwayat dan akses ulang. Pengguna yang belum selesai melanjutkan pada langkah yang masih perlu dikerjakan. Status belajar diturunkan melalui rantai versi secara baca-saja; publikasi tidak menulis ulang semua baris progres pengguna. UI menampilkan sepuluh rilis terakhir; arsip versi tetap disimpan untuk keterkaitan progres.

## Peta file

| File | Peran |
| --- | --- |
| `frontend/src/studio-activities.jsx` | Form aktivitas, template, pilihan jawaban, pemeriksaan, urutan/salin/hapus, draft lokal, konflik, publikasi, dan dialog pratinjau. |
| `frontend/src/studio-activities.css` | Desain comic, daftar langkah, form, modal tiga panel, tab HP, dan tema. |
| `frontend/src/studio-content.jsx` | Tab aktivitas dan materi pada halaman edit lesson. |
| `frontend/src/learning-code-editor.jsx` | CodeMirror untuk editor HTML dalam pratinjau. |
| `frontend/src/playground-preview.js` | Dokumen iframe dengan sandbox/CSP dan pembatasan jaringan/script. |
| `backend/app/Services/ActivitySchema.php` | Validasi draft dan publikasi, daftar elemen/atribut, serta perbandingan syarat kelulusan. |
| `backend/app/Services/ActivityAuthoring.php` | Revisi, save/discard, publikasi transaksional dan arsip rilis. |
| `backend/app/Services/LessonActivities.php` | Grader bersama serta pembacaan progres melalui rantai versi. |
| `backend/app/Models/LessonActivityRelease.php` | Cast snapshot definisi dan daftar langkah yang progresnya dapat diteruskan. |
| `backend/app/Http/Controllers/Api/Admin/LessonActivityController.php` | Endpoint khusus penyusun aktivitas. |
| `backend/database/migrations/2026_12_08_000045_add_activity_authoring.php` | Draft/revisi pada lessons dan tabel arsip versi. |
| `backend/app/Support/ContentWrite.php` | Lesson interaktif valid dapat terbit tanpa duplikasi Markdown. |
| `backend/app/Http/Controllers/Api/Student/AiTutorController.php` | Fallback konteks aktivitas untuk AI Mentor. |

React useState mengelola form, langkah aktif, modal dan feedback. useEffect menangani penyimpanan lokal, peringatan perubahan, status request dan pembersihan. useRef mengelola fokus/modal; hook request bersama membatalkan operasi saat komponen ditutup. Context Studio menyediakan sesi, notifikasi dan auth error. Sesi aplikasi tetap memakai Zustand; tema memakai Context yang ada.

## API dan batas data

Semua endpoint berikut memerlukan token admin, akun aktif, email terverifikasi dan izin `content.manage`:

| Metode | Endpoint | Tujuan |
| --- | --- | --- |
| GET | `/api/v1/admin/lessons/{lesson}/activity` | Definisi penuh, draft, revisi, katalog elemen/atribut dan riwayat. |
| PUT | `/api/v1/admin/lessons/{lesson}/activity` | Simpan draft; body `revision` dan `activity`. |
| POST | `/api/v1/admin/lessons/{lesson}/activity/preview` | Uji snapshot draft dengan `step_id` dan `option_id` atau `html`. |
| POST | `/api/v1/admin/lessons/{lesson}/activity/publish` | Publikasikan draft tersimpan berdasarkan `revision`. |
| POST | `/api/v1/admin/lessons/{lesson}/activity/discard` | Buang draft berdasarkan `revision`. |

GET admin memuat jawaban benar/rubric untuk pengeditan. Respons lesson pelajar tetap menyembunyikan jawaban, rubric dan draft. Payload dibatasi 300 KB total, 20 langkah, enam pilihan per soal dan 20 pemeriksaan per latihan; kode awal/contoh/HTML maksimal 20.000 karakter. Pratinjau dibatasi 30 pemeriksaan/menit/pengguna. Draft tidak harus lengkap, tetapi bentuk data, identitas, batas ukuran dan daftar pemeriksaan tetap divalidasi.

Tabel `lessons` menambah JSON `activity_draft` dan integer `activity_revision`. Tabel `lesson_activity_releases` berelasi ke lesson dengan versi unik, snapshot definisi, versi sebelumnya dan ID langkah yang dapat meneruskan progres. Tidak ada penghapusan progres saat publikasi. Aksi admin mengikuti pencatatan aktivitas yang sudah ada, tanpa merekam isi pertanyaan/kode dalam log audit.

Pada laptop/hosting lain, jalankan `php artisan migrate` dari backend untuk migration 45. Data kelas yang sudah ada tidak perlu di-seed ulang atau di-reset. Postman menyediakan folder **Studio Activity Builder**; GET editor mengisi variabel revisi dan draft untuk request berikutnya.

## Verifikasi

**57 tes / 1.669 assertions** lulus pada suite backend terkait menggunakan SQLite in-memory. Tes mencakup isolasi draft, otorisasi, validasi, pratinjau tanpa mutasi, perubahan target/retensi progres lintas versi, konflik revisi, no-op publication dan lesson tanpa Markdown. Pemeriksaan browser dengan MySQL memakai akun/course QA sementara untuk template, form pilihan, syarat HTML, urutan/salin/hapus, whitespace kode, save/reload, pratinjau grader/iframe, publikasi, pengerjaan student, pemulihan draft, konflik tab dan pembuangan draft. Kegagalan respons setelah commit juga disimulasikan untuk memastikan Muat status server memulihkan hasil tanpa pengiriman ulang otomatis. Data QA dibersihkan. Lebar 320/390/768/1024/1280/1440 serta tema gelap dan pratinjau layar pendek diperiksa. Peringatan ukuran bundle Vite masih ada; editor tetap lazy-loaded.
