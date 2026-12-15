# Latihan HTML/CSS di Dalam Kekoding

Pembaruan 8 Desember 2026. Setiap lesson memiliki panel **Editor kode**. Pengguna dapat menulis HTML/CSS dan melihat hasil tanpa membuat file di laptop atau memasang editor tambahan.

Pada [kelas Pengenalan HTML interaktif](GUIDED_LESSONS.md), kode awal berasal dari aktivitas. Tombol Periksa aktivitas mengirim snapshot HTML ke Laravel untuk memeriksa target langkah; Jalankan hanya membuat pratinjau dan Simpan latihan tetap menyimpan kode.

## Cara memakai

1. Tekan **Coba di web** pada contoh HTML/CSS. Contoh dipindahkan ke editor pada lesson yang sama.
2. Ubah kode di tab **index.html** atau **style.css**.
3. Tekan **Jalankan**, atau Ctrl+Enter dari editor, untuk memperbarui panel **Hasil**. Mengetik saja tidak mengganti pratinjau terakhir.
4. Gunakan **Sisipkan gambar latihan** untuk menambahkan aset `gambar/kegiatan.svg`. Gambar ini tersedia di lingkungan pratinjau tanpa unggahan file.
5. Tekan **Simpan latihan** untuk menyimpan kode ke akun. Latihan yang disimpan dimuat kembali saat membuka lesson di perangkat lain.
6. **Pulihkan HTML/CSS** mengembalikan tab tersebut ke kode yang terakhir dimuat/disimpan. Penggantian kode yang belum disimpan meminta konfirmasi di panel editor.

Draf sementara di tab browser menggunakan `sessionStorage` dengan kunci berdasarkan ID pengguna dan lesson. Draf tetap tersedia ketika berpindah lesson atau memuat ulang tab; penyimpanan ke akun memerlukan tombol **Simpan latihan**. Perubahan yang belum dikirim tetap diberi status belum disimpan. Hasil latihan tidak otomatis menandai lesson selesai.

Pratinjau saat ini untuk **HTML dan CSS**. JavaScript tidak dijalankan. Tautan antarbagian seperti `#tentang` dapat dipakai, sedangkan tautan luar, pengiriman formulir, dan pemuatan aset dari jaringan dinonaktifkan. Aset gambar latihan disediakan sebagai data gambar di dalam pratinjau.

Editor berada di panel tengah dan hasil/AI di kanan pada desktop minimal 1100 piksel. Di layar lebih kecil, tab Kode/Hasil/AI Mentor memilih panel yang tampil; draf dan hasil tidak hilang saat berganti panel. Jalankan pada layar kecil langsung membuka Hasil. Lebar panel desktop dapat diubah melalui pemisah. Lihat [panduan ruang belajar](LEARNING_WORKSPACE.md).

## Peta kode

| File | Tanggung jawab |
| --- | --- |
| [`lesson-playground.jsx`](../frontend/src/lesson-playground.jsx) | Editor, tab keyboard, Jalankan, status pratinjau, penyimpanan/pemulihan akun, draf sementara, dan konfirmasi penggantian kode. |
| [`learning-code-editor.jsx`](../frontend/src/learning-code-editor.jsx) | CodeMirror 6, syntax highlighting, nomor baris, auto-close bracket/tag, undo per file, batas dokumen, dan shortcut. |
| [`learning-workspace.css`](../frontend/src/learning-workspace.css) | Tampilan comic workspace, panel editor/hasil/AI, layout desktop/HP, dan mode gelap. |
| [`lesson-playground.css`](../frontend/src/lesson-playground.css) | Gaya dasar komponen playground. |
| [`playground-preview.js`](../frontend/src/playground-preview.js) | Menyiapkan dokumen pratinjau, aset gambar, batas navigasi, dan CSP. Kode sumber di editor tetap utuh. |
| [`lesson-reader.jsx`](../frontend/src/lesson-reader.jsx) | Tombol Coba di web pada contoh dan pemasangan editor di lesson. |
| [`PlaygroundController.php`](../backend/app/Http/Controllers/Api/Student/PlaygroundController.php) | CRUD workspace milik pengguna serta filter berdasarkan lesson. |
| [`2026_12_07_000042_link_playgrounds_to_lessons.php`](../backend/database/migrations/2026_12_07_000042_link_playgrounds_to_lessons.php) | Relasi lesson opsional, indeks unik pengguna/lesson, dan pemeliharaan kode jika lesson dihapus. |

Editor menggunakan **CodeMirror 6** dan paket bahasa HTML/CSS. Editor dimuat melalui lazy import. Tiap file mempertahankan selection dan riwayat undo selama lesson terbuka. Panah/Home/End memindahkan tab file. **Tab** menambah indentasi dua spasi; **Shift+Tab** mengurangi indentasi; **Escape lalu Tab/Shift+Tab** keluar dari editor; **Ctrl+Enter** (Cmd+Enter di macOS) menjalankan hasil. **Ctrl+Z/Ctrl+Shift+Z** mengelola undo/redo. Tombol **Bungkus baris** mengubah wrap. Editor membatasi dokumen hingga 20.000 unit karakter JavaScript. Implementasi mengikuti [panduan Tab CodeMirror](https://codemirror.net/examples/tab/). Helper textarea `code-editor.js` masih dipakai Studio admin.

Pemeriksaan browser untuk keyboard mencakup posisi kursor/pilihan, beberapa baris, undo, HTML/CSS, batas 20.000 karakter, keluar fokus dua arah, Ctrl+Enter, dan payload simpan yang mempertahankan spasi. API pada pemeriksaan keyboard ini menggunakan respons terkontrol karena database lokal tidak tersedia; tidak mengklaim pengujian penyimpanan MySQL baru dari pemeriksaan tersebut.

## API dan penyimpanan

Tombol **Tanya AI tentang kode** membuka panel mentor dengan snapshot HTML/CSS yang sedang diedit. Pengguna menekan **Jelaskan kode** untuk mengirimnya, dan dapat memilih cuplikan maksimal 12.000 karakter. Mengedit cuplikan dalam panel tidak mengubah kode playground. Lihat [LESSON_MENTOR.md](LESSON_MENTOR.md) untuk batas, data yang dikirim, serta kondisi layanan.

- `GET /api/v1/me/playgrounds?lesson_id={id}` memuat workspace pengguna untuk lesson itu, termasuk HTML/CSS. Daftar umum tanpa filter lesson tetap berupa ringkasan tanpa kode sumber.
- `POST /api/v1/me/playgrounds` menerima `title`, `lesson_id`, `html`, dan `css`. Lesson harus diterbitkan bersama course-nya. Satu pengguna memiliki satu workspace per lesson; penyimpanan awal berulang memperbarui workspace yang sama.
- `PATCH /api/v1/me/playgrounds/{id}` memperbarui kode milik pengguna. Hubungan lesson tidak dapat diganti melalui PATCH.
- HTML/CSS masing-masing dibatasi 20.000 karakter. API playground lama tetap mendukung field JavaScript sebagai penyimpanan sumber; editor lesson HTML tidak menjalankannya.
- Query selalu dibatasi ke pemilik workspace. Pengguna lain tidak dapat membaca/mengubah workspace tersebut.

Migration sudah dijalankan pada database lokal. Setelah mengambil kode ini pada database versi lama, jalankan `php artisan migrate` dari folder backend.

## Petunjuk materi

Kelas saat ini memuat 16 lesson; urutan dan upgrade kelas lama tersedia pada [panduan kelas HTML](HTML_FOUNDATIONS.md). Pembaruan petunjuk browser awal ditujukan pada 12 lesson lama dan deskripsi course. Untuk database yang masih memakai naskah awal, jalankan:

```powershell
php artisan db:seed --class=HtmlBrowserExercisesSeeder
```

Seeder membandingkan hash naskah awal dari `browser-upgrade.json`. Hanya naskah asli yang belum diedit yang diganti. Materi/deskripsi yang telah disunting editor dipertahankan. ID, slug, tanggal publikasi, enrollment, dan completion tetap sama. Instalasi baru melalui `HtmlFoundationsSeeder` langsung memakai naskah terbaru.

## Isolasi pratinjau

Hasil ditampilkan di iframe dengan sandbox tanpa izin script atau same-origin. CSP membatasi sumber jaringan, formulir, frame, dan objek. Salinan HTML untuk pratinjau menghapus script, event handler, refresh metadata, template, serta elemen embed; navigasi hanya mengizinkan fragmen dokumen. CSS dari tab disisipkan sebagai teks dengan escape untuk batas elemen style. Kode sumber asli yang disimpan tidak dimodifikasi oleh penyiapan pratinjau.

Rujukan: [MDN iframe/srcdoc dan sandbox](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/iframe), [MDN Content Security Policy](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy).

## Pemeriksaan lokal

Browser dengan MySQL nyata memeriksa HTML/CSS, warna hasil, navigasi fragmen dalam frame, isolasi origin, simpan/update tanpa workspace duplikat, pemulihan dari server setelah draf tab dibersihkan, lebar 320–1440 piksel, dan mode gelap. Pengujian tambahan memeriksa percobaan script/refresh/frame/permintaan jaringan, konfirmasi draf, kegagalan simpan lalu retry, dan aset gambar.

Tes backend mencakup workspace per lesson, pemisahan pemilik, kode utuh, lesson terbit, hubungan yang tidak dapat dipindah, pemeliharaan API lama, serta upgrade materi yang menjaga suntingan editor. Akun QA dan workspace percobaan dibersihkan setelah pengujian.

Hasil pemeriksaan terkait: **17 tes backend / 271 assertions** lulus. Build produksi React berhasil dengan peringatan ukuran bundle utama yang masih ada.
