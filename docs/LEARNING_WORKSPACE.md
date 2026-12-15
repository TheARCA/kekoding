# Ruang Belajar Kekoding

Pembaruan 8 Desember 2026. Route lesson memakai workspace penuh untuk membaca, menulis HTML/CSS, melihat hasil, dan memakai AI Mentor. Susunan belajarnya mengambil referensi Codecademy; tampilannya tetap comic Kekoding dengan Papernotes, warna pastel, garis tegas, shadow, dan kode monospace. Homepage, halaman kelas, dan Studio tidak diganti menjadi workspace ini.

## Penggunaan

1. Buka lesson setelah login dan verifikasi email. Gunakan Daftar materi untuk berpindah lesson atau membuka evaluasi bab.
2. Baca materi di kiri, lalu tulis kode di tengah. Contoh Coba di web dapat dikirim ke editor; draf yang berbeda meminta konfirmasi penggantian.
3. Jalankan memperbarui iframe hasil HTML/CSS yang terisolasi. Di HP, panel Hasil terbuka setelah menjalankan kode. Mengetik tidak otomatis menjalankan kode.
4. Simpan latihan menyimpan HTML/CSS ke akun melalui Laravel. sessionStorage mempertahankan draf lokal per pengguna dan lesson. Hasil iframe dan undo berada di memori selama lesson terbuka.
5. AI Mentor menggantikan panel Hasil. Tanya AI tentang kode melampirkan snapshot file aktif; pengguna tetap harus menekan kirim. Jawaban AI tidak mengubah kode.
6. Tandai selesai menyimpan penyelesaian melalui API; dapat dibatalkan. Menjalankan kode dan membuka lesson berikutnya tidak mengubah progres penyelesaian.

## Panel dan keyboard

Desktop minimal 1100 piksel menampilkan materi, editor, dan hasil/AI sekaligus. Area materi, editor, dan AI memiliki gulir sendiri. Pemisah panel dapat ditarik; panah kiri/kanan mengubah ukuran ketika pemisah difokuskan, Home memulihkan ukuran awal. Ukuran disimpan dalam `localStorage` dengan kunci `kekoding-learning-columns`.

Layar lebih kecil menampilkan satu panel melalui Materi/Kode/Hasil/AI Mentor. Mengganti panel mempertahankan draf, hasil, kuis, dan riwayat jawaban selama lesson sama. Tab Materi/Evaluasi/Lampiran hanya muncul bila isinya tersedia. Panah, Home, dan End memindahkan tab isi, file, serta hasil/AI. Kurikulum memakai dialog native yang dapat ditutup dengan Escape dan mengembalikan fokus. Pada layar pendek, panel AI memakai satu area gulir agar form dan tombol kirim tetap terjangkau.

CodeMirror 6 menyediakan nomor baris, syntax highlighting HTML/CSS, auto-close tag/bracket, undo per file, dan wrap. Tab menambah indentasi dua spasi; Shift+Tab mengurangi indentasi. Escape kemudian Tab/Shift+Tab keluar dari editor. Ctrl+Enter/Cmd+Enter menjalankan hasil. Kelas Pengenalan HTML memakai pemeriksaan otomatis untuk target struktur pada aktivitas. Rubric dan keterbatasannya dijelaskan dalam [aktivitas interaktif](GUIDED_LESSONS.md). Kuis tetap mempunyai penilaian backend terpisah.

Sesuai preferensi terbaru, editor kode selalu memakai palet biru gelap seperti versi sebelumnya, baik situs dalam mode terang maupun gelap. Warna syntax, gutter, seleksi dan baris aktif tetap konsisten. Pergantian tema situs tidak membuat ulang editor, sehingga kode, posisi dan undo per file tetap ada. Font kode tetap monospace; teks UI memakai Papernotes. Di layar HP pendek, panel editor dapat digulir agar area kode serta tombol di bawahnya tetap terjangkau.

## Peta implementasi

| File | Fungsi |
| --- | --- |
| `frontend/src/lesson-reader.jsx` | Komposisi workspace, panel aktif, drawer kurikulum, ukuran panel, materi, evaluasi, lampiran, dan navigasi lesson. |
| `frontend/src/learning-workspace.css` | Desain comic, panel penuh viewport, header ringkas, tampilan HP, tema gelap, hover dan reduced motion. |
| `frontend/src/learning-comic.css` | Penyelarasan dengan beranda: editor biru gelap, header panel pastel, langkah aktivitas, tombol merah Jalankan, preview/AI, scrollbar serta efek dan layar pendek. |
| `frontend/src/learning-code-editor.jsx` | Integrasi CodeMirror, state per file, syntax, shortcut, wrap, dan sinkronisasi nilai React. |
| `frontend/src/lesson-playground.jsx` | Draf, file HTML/CSS, load/save API, Jalankan, pemulihan kode, dan snapshot ke AI. Editor dimuat melalui lazy import. |
| `frontend/src/playground-preview.js` | Dokumen iframe dan CSP. JavaScript, navigasi luar, formulir, serta aset jaringan dinonaktifkan. |
| `frontend/src/lesson-mentor.jsx` | Panel AI tertanam, pertanyaan, snapshot, jawaban, abort, validasi respons, dan cooldown. |
| `frontend/src/lesson-learning.js` | Enrollment, visit, progres, penyelesaian, dan pembatalan melalui Laravel. |
| `frontend/src/chapter-quiz.jsx` | Soal, jawaban, penilaian backend, pembahasan dan riwayat kuis. |

React `useState` menyimpan tab dan ukuran panel. `useRef` menyimpan instance editor, riwayat file, elemen fokus, dan snapshot. `useLayoutEffect` menyinkronkan CodeMirror sebelum paint; `useEffect` menangani media query, localStorage, dialog, dan request. Context menghubungkan Coba di web dengan playground; Zustand tetap menyimpan sesi pengguna, dan Context tema aplikasi tetap digunakan.

Overhaul tata letak awal tidak memerlukan migration. Pembaruan aktivitas berikutnya memakai migration 44 serta endpoint baru; lihat [Aktivitas Interaktif](GUIDED_LESSONS.md). Rincian endpoint, batas penyimpanan, dan status provider tersedia di [pembaca lesson](LESSON_READER.md), [playground](LESSON_PLAYGROUND.md), dan [AI Mentor](LESSON_MENTOR.md).

## Verifikasi

Chrome headless dengan akun student QA sementara dan MySQL lokal memverifikasi enrollment, selesai/batal selesai (1/16 = 6%), kurikulum, HTML/CSS dan hasil iframe, simpan/muat ulang dari akun, undo per file, Tab/Shift+Tab/Escape+Tab, Ctrl+Enter, resize panel via keyboard, tab HP, Jalankan membuka Hasil di HP, form AI pada tinggi 500 piksel, drawer/fokus, kuis, tema gelap, serta hash kuis valid/tidak valid. Lebar 320/390/768/1024/1100/1280/1440 piksel diperiksa tanpa overflow halaman atau error JavaScript. Respons AI pada tes layout menggunakan simulasi di browser, sehingga tidak menguji ketersediaan Gemini saat itu. Akun dan data QA dibersihkan setelah pengujian.

Build Vite memisahkan editor sebagai chunk lazy. Peringatan ukuran chunk utama dan CodeMirror masih ada. Pengujian ini tidak menyatakan kompatibilitas semua browser atau kesiapan hosting produksi.

Penyelarasan visual 8 Desember 2026 diuji kembali dengan akun sementara: latihan pertama diperiksa sampai tiga langkah lolos, HTML/CSS dijalankan dan disimpan, tema diganti saat mengedit kedua file, undo/redo tetap berfungsi, Tab/Shift+Tab/Escape berfungsi, hasil tersimpan dimuat ulang, panel diubah ukurannya, drawer dan form AI dibuka. Lebar 320/390/768/1024/1100/1440/2560 serta HP 390×500 diperiksa. Tema hasil iframe tetap mengikuti HTML/CSS pengguna. Uji desain ini tidak memanggil provider AI.

## Referensi

- [Codecademy — Updates to our Learning Environment](https://help.codecademy.com/hc/en-us/articles/1260803449210-Updates-to-our-Learning-Environment): organisasi kurikulum, editor, dan navigasi belajar.
- [CodeMirror — Tab handling](https://codemirror.net/examples/tab/): indentasi serta cara keluar dari editor memakai keyboard.
- [CodeMirror — Basic setup](https://codemirror.net/examples/basic/): fasilitas editor dan bahasa.
