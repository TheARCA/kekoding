# Kelas Pengenalan HTML Interaktif

**Kurikulum aktif — 12 Desember 2026:** bab Elemen dan Struktur kini memakai materi asli Kekoding: Pengenalan HTML (16 aktivitas), Dokumen dan Navigasi (12), serta Proyek Mini: Jurnal Belajarku (1 aktivitas, 4 instruksi). Dua kuis memuat 16 soal. Progres empat aktivitas awal dipertahankan; 16 lesson lama tetap draft. [Daftar materi dan pengelolaan](HTML_ELEMENTS_CURRICULUM.md). Catatan bertanggal sebelumnya di bawah adalah riwayat implementasi.

**Materi terbaru — 9 Desember 2026:** Pengenalan HTML kini memuat empat aktivitas: judul, Anatomi HTML, body, serta Struktur dan Hubungan Elemen. Materi struktur menjelaskan induk, anak, saudara dan turunan; editor berisi div kosong untuk satu tugas paragraf sebagai anak langsungnya. Source awal: `backend/database/content/html-basics/kekoding-structure.php`. Data serta rubrik div dapat diedit di Studio. Aktivitas ini baru terbuka setelah body tuntas; ketiga aktivitas sebelumnya mempertahankan progres saat publikasi. Bagian bertanggal sebelumnya di bawah mencatat riwayat implementasi.

**Instruksi terbaru — 9 Desember 2026:** latihan body mempunyai dua instruksi bertahap. Instruksi pertama menulis dan menjalankan body; instruksi kedua menambahkan potongan paragraf dari materi, dilengkapi salin kode dan catatan. Instruksi kedua redup/nonaktif sampai body lulus. Backend memilih instruksi yang dinilai, menyimpan progres parsial dan memeriksa syarat kumulatif saat melanjutkan. Satu pengiriman tidak meluluskan dua instruksi sekaligus. Pemetaan `instruction_checks` dikelola lewat Studio dan tidak ikut definisi publik; pelajar hanya menerima flag `sequential_instructions`. Respons progres menyediakan `completed_instructions` dan penyimpanannya memakai migrasi 51. Dua aktivitas sebelumnya serta riwayat lama dipertahankan; latihan body diperbarui karena target pemeriksaannya berubah.

**Navigasi terbaru — 9 Desember 2026:** nama bab pada header membuka daftar materi. Panel samping memuat deskripsi/topik kelas, lesson terbit, dan aktivitas lesson aktif beserta status selesai/terkunci. Sesuai arahan terakhir, garis progres, hitungan, garis vertikal daftar dan penyebutan “langkah” di navigasi dihapus. Pemilihan aktivitas mengikuti pemeriksaan urutan yang sama dengan footer. Data konten tetap berasal dari API/Studio; panel tidak memuat durasi atau XP buatan. Logo tetap tautan ke beranda, sedangkan nama bab membuka panel. Escape, backdrop dan tombol tutup mengembalikan fokus ke pemicu.

**Implementasi terbaru — 9 Desember 2026, langkah ketiga:** Pengenalan HTML kini mempunyai tiga langkah: latihan judul, Anatomi HTML, dan Isi Halaman dengan body. Latihan ketiga dimulai dengan editor kosong dan meminta body berisi h1 serta paragraf bebas. Field opsional `steps[].starter_html` dapat diatur melalui Studio; string kosong berarti editor kosong, tanpa field berarti workspace lesson bersama. Draf langkah khusus terpisah dan Reset memakai kode awal langkah. Penjelasan HTML mendukung Markdown dan contoh kode gelap. Progres dua langkah sebelumnya dipertahankan saat publikasi. Catatan di bawah mencatat tahap sebelumnya.

**Implementasi terbaru — 9 Desember 2026:** lesson Pengenalan HTML mempunyai dua langkah: latihan judul dan **Anatomi HTML**. Langkah kedua terbuka setelah tugas pertama lulus. Materi tampil di kiri, diagram tag pembuka–isi–tag penutup di kanan; editor tidak ditampilkan. Tombol **Sudah saya baca** menyimpan konfirmasi baca, bukan penilaian pemahaman. Setelah itu **Selesai** menyimpan completion lesson. Kembali ke langkah pertama mempertahankan kode latihan. Definisi `type: reading` dan `visual: {type: html-element, tag, content}` dapat diedit melalui Studio; submit memakai `acknowledged: true`. Naskah awal ada pada `backend/database/content/html-basics/kekoding-anatomy.php`. Satu lesson tetap terbit dan 16 lesson lama tetap draft. Catatan bertanggal sebelumnya di bawah adalah riwayat implementasi.

**Implementasi terbaru — 8 Desember 2026:** pengguna mengizinkan pembuatan contoh pertama. Belajar HTML kini menerbitkan satu lesson baru, Pengenalan HTML, pada bab Elemen dan Struktur. Satu aktivitas HTML berisi tugas judul bebas, minimal dua karakter. Naskah awal berada di `backend/database/content/html-basics/kekoding-introduction.php`; perubahan berikutnya melalui Studio. Enam belas lesson lama tetap draft dan progres lama tidak dihapus.

Pengantar dan instruksi berada di panel yang sama. Jalankan mengirim snapshot HTML yang ditampilkan ke grader Laravel. Jawaban kosong atau tanpa h1 belum lulus. Selesai menyimpan completion lalu kembali ke kelas; jika ada lesson berikutnya, tombol menjadi Berikutnya. Penyimpanan completion bersifat idempoten, sehingga mengulangnya tidak membatalkan penyelesaian. Hanya satu langkah tersedia saat ini; daftar 16 langkah pada referensi bukan langkah yang sudah diterbitkan. Bagian berikut mencatat tahap-tahap implementasi sebelumnya.

**Status terbaru — 8 Desember 2026:** nama kelas menjadi **Belajar HTML**, menyesuaikan Learn HTML. Semua 16 lesson lama kini draft, sehingga halaman kelas belum menampilkan lesson. Materi akan disusun kembali dengan Codecademy sebagai referensi. Slug tetap `belajar-html-dari-nol`; progres dan riwayat lama dipertahankan. Rincian di bawah mencatat implementasi dan inventaris sebelumnya, bukan materi yang sedang diterbitkan.

Pembaruan 8 Desember 2026. Kelas pertama bernama **Pengenalan HTML**, tetap memakai slug `belajar-html-dari-nol`. Untuk peninjauan bertahap, database kerja sekarang hanya menerbitkan **lesson pertama**. Lima belas lesson lainnya disimpan sebagai draft; ID, URL, aktivitas, enrollment dan progres lama dipertahankan. Bab kosong dan kuis untuk lesson draft tidak ditampilkan kepada pelajar.

Materi lengkap sebelumnya tetap tersedia sebagai bahan pengembangan: empat bab, 16 lesson, 48 aktivitas dan empat kuis evaluasi. Tabel di bawah merupakan inventaris tersebut, bukan daftar lesson yang sedang terbit. Lesson berikutnya diterbitkan melalui Studio setelah dirapikan.

Lesson pertama memakai instruksi singkat: satu pertanyaan konsep, mengubah judul, lalu menambahkan paragraf. Penjelasan, instruksi, contoh, petunjuk dan aturan pemeriksaan disimpan melalui penyusun aktivitas Studio. Tidak ada pengecualian slug/ID atau teks materi khusus di React. Contoh kode latihan dapat dibuka saat diperlukan; nomor langkah ditampilkan ringkas. Pratinjau Studio dan halaman belajar memakai komponen instruksi yang sama.

## Cara belajar

Jika pengantar lesson diisi, pelajar membaca penjelasan terlebih dahulu dan memilih **Lanjut ke aktivitas**. Pertanyaan belum ditampilkan pada pengantar. **Baca pengantar** membuka kembali penjelasan tanpa mengubah jawaban atau progres. Pengantar merupakan bahan bacaan, bukan syarat penilaian baru. Membuka ulang lesson menampilkan pengantar; setelah lanjut, aktivitas kembali ke langkah yang belum tuntas.

1. Ikuti kelas. Baca konsep singkat, pilih jawaban, lalu tekan Periksa jawaban. Jawaban yang belum tepat tidak membuka langkah berikutnya; petunjuk dapat dibuka tanpa memakai AI.
2. Setelah jawaban benar, pilih Langkah berikutnya. Kerjakan tugas pada index.html dan Jalankan untuk melihat hasil.
3. Gunakan Periksa aktivitas dari editor. Backend memeriksa snapshot HTML saat itu dan mengembalikan checklist, termasuk target yang belum terpenuhi. Pada HP, Buka editor memindahkan fokus ke panel kode. Contoh kode dan petunjuk tersedia sesuai kebutuhan.
4. Langkah yang lulus disimpan ke akun. Saat lesson dibuka lagi, pembaca memilih langkah pertama yang belum tuntas. Langkah sebelumnya tetap dapat diulang.
5. Setelah semua aktivitas lulus, Tandai selesai dapat dipakai. Lesson berikutnya kemudian terbuka. Menjalankan atau memeriksa kode tidak otomatis menandai lesson selesai.
6. Simpan latihan menyimpan kode ke akun. Progres aktivitas dan penyimpanan kode adalah dua operasi berbeda; draf yang belum disimpan hanya berada pada tab browser. Baca penjelasan lengkap membuka materi Markdown tambahan.

## Isi aktivitas

| Lesson | Praktik yang diperiksa |
| --- | --- |
| Pengenalan HTML | Fungsi HTML; h1 Profil Saya; paragraf perkenalan. |
| Kenali editor | Mengubah judul catatan; menulis dua paragraf. |
| Elemen, tag, atribut | href tautan; src dan alt gambar latihan. |
| Struktur dokumen | DOCTYPE, html/lang, head/body, title, charset dan viewport. |
| Judul, paragraf, daftar | h1/h2, paragraf dan dua li dalam ul. |
| Makna teks dan karakter | strong/em serta teks literal memakai entity HTML. |
| Tautan dan navigasi | URL lengkap; fragmen dan id tujuannya. |
| Gambar dan alt | Gambar bermakna dengan alt; judul serta konteks galeri. |
| Struktur semantik | main/section, header, nav dan footer. |
| Tabel data | caption, header scope col, tbody, baris dan sel data. |
| Jenis isian | Input email, number, nilai awal dan checkbox berlabel. |
| Formulir dan label | Pasangan for/id, name dan tombol submit. |
| Proyek profil | Struktur profil, bagian perkenalan, navigasi dan footer. |
| Keyboard | Kontrol native, tautan, input berlabel; percobaan fokus dilakukan sendiri. |
| Perbaikan HTML | Melengkapi alt, memperbaiki href dan hubungan label/input. |
| Evaluasi proyek | Menggabungkan dokumen, semantik, navigasi dan isian berlabel. |

Pemeriksaan otomatis menilai target struktur yang disebutkan. Ini bukan validator seluruh standar HTML, audit aksesibilitas lengkap, atau penilaian desain visual. Browser dapat memperbaiki markup tertentu. Percobaan keyboard dan pemeriksaan isi tetap dilakukan pelajar. Kuis menyimpan nilai serta riwayat tersendiri. Seluruh kuis terbit kini wajib lulus sebelum lesson berikutnya terbuka; lulus semua kuis otomatis menyimpan penyelesaian lesson. Nilai terbaik mempertahankan kelulusan ketika mencoba ulang.

## Pengaturan Studio

Pada form edit kelas, **Alur belajar → Belajar berurutan** mengatur penguncian lesson. API dan frontend memeriksa urutan chapter/lesson yang terbit. Pelajar hanya dapat membuka lesson bila seluruh lesson sebelumnya selesai; lesson yang sudah pernah selesai tetap dapat dibaca ulang. Menonaktifkan mode berurutan mengizinkan pemilihan lesson, tetapi aktivitas pada tiap lesson tetap harus lulus sebelum completion baru.

Penyusun aktivitas visual tersedia pada tab **Aktivitas interaktif** di halaman lesson Studio. Admin dapat mengubah pertanyaan, kode awal, instruksi, petunjuk, checklist dan urutan melalui form, lalu menyimpan draft, mempratinjau dan menerbitkan. Materi awal dari repository tetap menjadi sumber pemasangan pertama; seeder menjaga aktivitas hasil edit. Editor Markdown menjadi referensi tambahan. [Panduan penyusun](STUDIO_ACTIVITIES.md) menjelaskan alur dan retensi progres antarversi.

Bagian **Pengantar sebelum aktivitas (opsional)** menyediakan Judul pengantar dan Isi pengantar. Pisahkan paragraf dengan baris kosong. Kosongkan keduanya untuk menghilangkan pengantar. Saat penerbitan, pengantar yang diaktifkan wajib mempunyai judul dan isi. Pratinjau menampilkan pengantar yang sedang diedit. Field `activity.introduction` disimpan dalam data aktivitas; perubahan pengantar mempertahankan progres langkah dengan aturan penilaian yang sama.

## Peta kode

| File | Tanggung jawab |
| --- | --- |
| `backend/database/content/html-basics/interactive-course.php` | Definisi topik, pertanyaan, pilihan, kode awal, tugas, hint, summary dan rubric untuk 16 lesson. `_solution` adalah fixture verifikasi yang tidak dimasukkan ke database/API. |
| `backend/database/content/html-basics/introduction-activity.php` | Definisi pilot pengenalan HTML; ID langkah dan version lama dipertahankan. |
| `backend/database/seeders/HtmlInteractiveCourseSeeder.php` | Mengisi aktivitas yang belum ada, mengganti nama kelas asal dan mengaktifkan urutan pada pemasangan awal. Rerun menjaga aktivitas hasil edit serta mode kelas. |
| `backend/database/migrations/2026_12_08_000044_add_guided_lesson_activities.php` | `courses.sequential_learning`, `lessons.activity` dan tabel progres per user/lesson/version. |
| `backend/app/Services/LessonActivities.php` | Definisi aman untuk client, status, urutan langkah, validasi jawaban dan pemeriksaan DOM HTML tanpa eksekusi. |
| `backend/app/Services/LessonAccess.php` | Aturan akses lesson berurutan. Dipakai pada materi, progres, kuis, konteks AI dan lampiran. |
| `backend/app/Services/StudentLearning.php` | Completion memerlukan semua aktivitas lulus; continue learning mengikuti urutan kelas. |
| `backend/app/Http/Controllers/Api/Student/LessonActivityController.php` | Endpoint progres dan pemeriksaan aktivitas. |
| `frontend/src/guided-lesson.jsx`, `guided-lesson.css` | Tampilan comic aktivitas, langkah terkunci, feedback, hint, resume, dan fokus/scroll. |
| `frontend/src/activity-instructions.jsx`, `activity-instructions.css` | Penjelasan, tugas dan contoh dari data aktivitas; digunakan bersama oleh pelajar dan pratinjau Studio. |
| `frontend/src/learning-editor-theme.css` | Palet gelap editor yang juga berlaku pada pratinjau Studio. |
| `frontend/src/lesson-access.js` | Indikator kunci pada kurikulum dan halaman kelas. Backend tetap menjadi penentu akses. |
| `frontend/src/lesson-playground.jsx` | Kode awal aktivitas, editor/pratinjau, penyimpanan kode serta tombol Periksa aktivitas. |
| `frontend/src/studio-content.jsx` | Checkbox mode berurutan dan keterangan editor referensi untuk aktivitas. |

React `useState` menyimpan langkah yang dipilih, jawaban, hint dan feedback. `useRef` memegang snapshot editor, kunci pengiriman, AbortController dan elemen fokus. `useEffect` mengambil progres, meneruskan status ke pembaca, memulihkan langkah dan menggulir feedback. Zustand mengelola sesi; tema tetap memakai Context aplikasi.

## API dan aturan data

| Operasi | Endpoint |
| --- | --- |
| Definisi aktivitas aman | `GET /api/v1/courses/{course}/chapters/{chapter}/lessons/{lesson}` → `data.activity` |
| Progres aktivitas sendiri | `GET /api/v1/me/lessons/{lesson}/activity` |
| Periksa jawaban/kode | `POST /api/v1/me/lessons/{lesson}/activity/check` |
| Mode urutan kelas | `PATCH /api/v1/admin/courses/{course}` dengan `sequential_learning: true/false` |

POST memakai `version`, `step_id`, serta `option_id` untuk pilihan atau `html` untuk tugas kode. HTML dibatasi 20.000 karakter oleh validasi Laravel; rate limit 30 pemeriksaan/menit/pengguna. Respons 200 berisi `passed`, checklist, feedback dan progres. Jawaban salah merupakan respons 200 dengan `passed: false`. Versi yang tidak sesuai, langkah yang dilompati, lesson terkunci atau completion terlalu awal menghasilkan 422. Session aktif, verifikasi email, permission learning, publikasi dan enrollment diperiksa.

`lesson_activity_progress` unik untuk user/lesson/version dan hanya menyimpan ID langkah yang sudah lulus. Setelah publikasi melalui Studio, status dapat meneruskan langkah yang syaratnya sama dari versi sebelumnya melalui `lesson_activity_releases`; catatan lama tidak dihapus. Correct option serta rubric tidak ikut respons lesson. Parser PHP DOM memakai NONET, tanpa entity substitution/DTD loading, dan membuang elemen inert sebelum pemeriksaan. Rubric bersifat deklaratif: elemen yang diizinkan, hubungan induk langsung, teks, atribut, jumlah elemen dan DOCTYPE. Tidak ada evaluasi PHP/JavaScript/XPath dari jawaban pengguna. Pratinjau tetap memakai iframe sandbox dan CSP sebelumnya. PHP DOM diperlukan pada hosting.

## Instalasi atau pindah laptop

Gunakan database yang sudah dipindahkan, lalu jalankan di folder backend:

```powershell
php artisan migrate
php artisan db:seed --class=HtmlCurriculumV2Seeder
php artisan db:seed --class=HtmlInteractiveCourseSeeder
```

Untuk instalasi baru, `php artisan db:seed` memasang materi, kuis dan aktivitas. Tidak perlu migrate:fresh. Pemasangan lokal kali ini menyimpan backup konten sebelum perubahan dalam folder QA yang diabaikan Git dan mempertahankan 16 lesson serta rekam belajar yang sudah ada.

Postman tersedia pada folder **Guided Lesson — Pengenalan HTML** di [collection](postman/Kekoding.postman_collection.json). Isi `guided_lesson_id` dengan ID lesson pertama dan enroll menggunakan `student_token`. Request contoh mengikuti tiga langkah intro. Lesson lain memiliki `version` dan ID langkah dari respons definisinya.

## Verifikasi

- **48 tes / 1.573 assertions** pada suite terkait lulus dengan SQLite in-memory. Alur 16/16 lesson menguji seluruh 48 aktivitas sampai progres 100%, starter yang belum memenuhi target, privasi jawaban, version, pencegahan skip/completion terlalu awal, role dan mode kelas.
- Chrome dengan MySQL lokal menguji pilihan salah/benar, hint, HTML dan checklist, resume, simpan kode, mobile editor/hasil/periksa, kunci URL langsung serta unlock/relock. Lebar 320/390/768/1100/1440 diperiksa; data QA dibersihkan.
- Browser tambahan dengan MySQL menguji tugas dokumen, tabel, formulir dan proyek akhir, perpindahan kuis tanpa kehilangan state, serta checkbox berurutan Studio yang disimpan melalui API. Akun/konten QA dibersihkan.
- Build Vite lulus. Peringatan ukuran chunk utama dan CodeMirror masih ada; editor tetap dimuat melalui lazy import.
