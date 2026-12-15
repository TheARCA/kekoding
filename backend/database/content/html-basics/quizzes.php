<?php

return [
    'mulai-dari-dokumen-html' => [
        'lesson' => 'struktur-dokumen',
        'title' => 'Evaluasi Bab 1: Dokumen HTML',
        'questions' => [
            ['prompt' => 'Apa peran utama HTML pada halaman web?', 'options' => ['Mengatur koneksi database.', 'Memberi struktur dan makna pada konten.', 'Mengubah semua gambar menjadi animasi.', 'Menentukan alamat IP server.'], 'correct' => 1, 'explanation' => 'HTML menandai peran konten, seperti judul, paragraf, daftar, dan tautan.'],
            ['prompt' => 'Bagian mana yang memuat judul dokumen dan metadata encoding?', 'options' => ['`<body>`', '`<footer>`', '`<head>`', '`<main>`'], 'correct' => 2, 'explanation' => 'Elemen head berisi metadata, termasuk title dan meta charset. Konten halaman berada di body.'],
            ['prompt' => 'Apa fungsi `lang="id"` pada elemen `<html>`?', 'options' => ['Menunjukkan bahasa utama dokumen adalah Indonesia.', 'Membuat ID unik untuk semua paragraf.', 'Mengatur dokumen menjadi hanya bisa dibuka di Indonesia.', 'Mengubah encoding dokumen menjadi gambar.'], 'correct' => 0, 'explanation' => 'Atribut lang menyatakan bahasa konten. Nilai id merupakan kode bahasa Indonesia.'],
            ['prompt' => 'Deklarasi apa yang digunakan di awal dokumen HTML modern?', 'options' => ['`<doctype css>`', '`<html version="latest">`', '`<?html start?>`', '`<!doctype html>`'], 'correct' => 3, 'explanation' => 'Deklarasi doctype HTML ditempatkan sebelum elemen html pada kerangka dokumen.'],
            ['prompt' => 'Pernyataan mana yang tepat tentang `<title>` dan `<h1>`?', 'options' => ['Keduanya harus selalu berisi teks yang sama.', 'Title memberi nama dokumen; h1 merupakan judul utama pada isi halaman.', 'H1 hanya boleh ditulis di dalam head.', 'Title digunakan untuk membuat paragraf pertama.'], 'correct' => 1, 'explanation' => 'Title adalah metadata dokumen. H1 menandai judul utama konten pada body.'],
        ],
    ],
    'menyusun-konten' => [
        'lesson' => 'gambar-dan-alt',
        'title' => 'Evaluasi Bab 2: Konten dan Navigasi',
        'questions' => [
            ['prompt' => 'Bagaimana menentukan tingkat judul h1, h2, dan h3?', 'options' => ['Berdasarkan warna yang diinginkan.', 'Selalu gunakan h1 untuk setiap teks besar.', 'Berdasarkan hubungan topik dan subtopik dalam dokumen.', 'Berdasarkan urutan huruf pada judul.'], 'correct' => 2, 'explanation' => 'Tingkat heading menunjukkan struktur topik. Ukuran dan warna dapat diatur melalui CSS.'],
            ['prompt' => 'Elemen daftar mana yang sesuai untuk urutan langkah yang harus diikuti?', 'options' => ['`<ol>` dengan butir `<li>`.', '`<ul>` tanpa butir.', '`<p>` dengan spasi berulang.', '`<table>` untuk setiap kalimat.'], 'correct' => 0, 'explanation' => 'Ol menyatakan daftar berurutan. Setiap langkah berada dalam elemen li.'],
            ['prompt' => 'Tautan `<a href="#kontak">Kontak</a>` memerlukan tujuan yang mana?', 'options' => ['Elemen dengan class kontak.', 'File bernama kontak.txt.', 'Elemen dengan name href.', 'Elemen dengan `id="kontak"`.'], 'correct' => 3, 'explanation' => 'Fragmen #kontak menunjuk ke elemen dengan ID kontak dalam dokumen.'],
            ['prompt' => 'Bagaimana menulis alt untuk gambar yang murni dekoratif?', 'options' => ['Selalu isi nama file.', 'Gunakan `alt=""`.', 'Hapus semua atribut gambar.', 'Gunakan alt yang sama dengan seluruh isi halaman.'], 'correct' => 1, 'explanation' => 'Alt kosong memberi tahu teknologi bantu bahwa gambar dekoratif dapat dilewati. Gambar informatif memerlukan alternatif sesuai konteks.'],
            ['prompt' => 'Mengapa teks tautan "Baca catatan HTML" lebih jelas daripada "Klik di sini"?', 'options' => ['Teksnya menjelaskan tujuan tautan.', 'Teksnya membuat server lebih cepat.', 'Teksnya mengganti fungsi href.', 'Teksnya otomatis membuka tab baru.'], 'correct' => 0, 'explanation' => 'Teks tautan sebaiknya menjelaskan tujuan sehingga pembaca dapat memahami fungsinya tanpa menebak.'],
        ],
    ],
    'halaman-yang-mudah-digunakan' => [
        'lesson' => 'formulir-dan-label',
        'title' => 'Evaluasi Bab 3: Struktur dan Formulir',
        'questions' => [
            ['prompt' => 'Elemen apa yang digunakan untuk isi utama pada halaman profil di kelas ini?', 'options' => ['`<footer>`', '`<meta>`', '`<nav>`', '`<main>`'], 'correct' => 3, 'explanation' => 'Main membungkus isi utama halaman. Navigasi dan penutup memiliki peran berbeda.'],
            ['prompt' => 'Apa fungsi `<caption>` di dalam tabel data?', 'options' => ['Menggabungkan semua sel.', 'Menjelaskan topik atau tujuan tabel.', 'Menggantikan semua kepala kolom.', 'Mengatur posisi menu situs.'], 'correct' => 1, 'explanation' => 'Caption memberi keterangan tentang tabel. Kepala kolom tetap ditulis menggunakan th.'],
            ['prompt' => 'Apa makna `scope="col"` pada elemen `<th>`?', 'options' => ['Sel tersebut merupakan gambar.', 'Tabel wajib mempunyai satu kolom.', 'Sel kepala berlaku untuk kolomnya.', 'Semua baris tabel harus digabung.'], 'correct' => 2, 'explanation' => 'Scope col menjelaskan hubungan kepala tabel dengan sel-sel pada kolom tersebut.'],
            ['prompt' => 'Pasangan label dan isian mana yang terhubung secara eksplisit?', 'options' => ['`<label for="email">Email</label>` dan `<input id="email">`.', '`<label name="email">Email</label>` dan `<input class="email">`.', '`<label id="email">Email</label>` dan `<input name="kontak">`.', 'Placeholder saja tanpa elemen label.'], 'correct' => 0, 'explanation' => 'Nilai for pada label harus sesuai dengan ID isian. Placeholder tidak menggantikan label yang terlihat.'],
            ['prompt' => 'Mengapa aplikasi nyata tetap memvalidasi formulir di server?', 'options' => ['Karena label tidak dapat ditampilkan browser.', 'Karena semua atribut HTML tidak memiliki fungsi.', 'Karena type email otomatis mengenkripsi pesan.', 'Karena pemeriksaan di browser saja tidak cukup untuk memvalidasi data yang diterima server.'], 'correct' => 3, 'explanation' => 'Validasi browser membantu pengisian, sedangkan server harus memeriksa data yang benar-benar diterima.'],
        ],
    ],
    'proyek-halaman-profil' => [
        'lesson' => 'evaluasi-dan-langkah-lanjut',
        'title' => 'Evaluasi Bab 4: Meninjau Proyek HTML',
        'questions' => [
            ['prompt' => 'Halaman terlihat baik di browser. Apakah itu membuktikan markup sudah benar?', 'options' => ['Ya, browser selalu menolak setiap kesalahan HTML.', 'Belum; browser dapat memulihkan sebagian markup yang bermasalah.', 'Ya, selama ada gambar pada halaman.', 'Belum, karena setiap halaman harus memiliki JavaScript.'], 'correct' => 1, 'explanation' => 'Browser dapat tetap menampilkan dokumen bermasalah. Struktur, atribut, dan hasil pemeriksaan markup tetap perlu ditinjau.'],
            ['prompt' => 'Dua bagian dalam dokumen memakai `id="catatan"`. Perbaikan apa yang sesuai?', 'options' => ['Hapus semua judul bagian.', 'Ganti seluruh ID menjadi class tanpa memeriksa tautan.', 'Berikan ID unik dan sesuaikan tautan fragmen yang mengarah ke bagian tersebut.', 'Tambahkan satu ID catatan lagi agar jumlahnya ganjil.'], 'correct' => 2, 'explanation' => 'ID harus unik dalam satu dokumen. Tautan fragmen juga perlu diarahkan ke ID yang tepat.'],
            ['prompt' => 'Tombol formulir latihan belum terhubung ke server. Keterangan mana yang tepat?', 'options' => ['Jelaskan bahwa formulir belum mengirim atau menyimpan pesan.', 'Tampilkan pesan berhasil dikirim setiap kali tombol ditekan.', 'Sembunyikan semua label agar pengguna tidak mengisi.', 'Anggap data sudah tersimpan karena isian terlihat di layar.'], 'correct' => 0, 'explanation' => 'Antarmuka harus menjelaskan perilaku yang benar. Keberadaan isian dan tombol tidak berarti pengiriman sudah diterapkan.'],
            ['prompt' => 'Bagaimana memeriksa navigasi halaman tanpa mengandalkan mouse?', 'options' => ['Hapus seluruh elemen a.', 'Ubah semua judul menjadi gambar.', 'Gunakan tabel untuk membungkus setiap tombol.', 'Coba berpindah dengan Tab dan mengaktifkan tautan dengan Enter.'], 'correct' => 3, 'explanation' => 'Pemeriksaan keyboard membantu memastikan tautan dapat dicapai dan digunakan dengan urutan yang masuk akal.'],
            ['prompt' => 'Setelah struktur HTML proyek diperiksa, apa tujuan belajar CSS berikutnya?', 'options' => ['Mengganti semua elemen semantik dengan spasi.', 'Mengatur tampilan, jarak, warna, dan tata letak sambil mempertahankan struktur HTML.', 'Membuat title menjadi pengganti seluruh body.', 'Menyimpan semua data aplikasi secara otomatis.'], 'correct' => 1, 'explanation' => 'CSS mengatur presentasi halaman. Struktur HTML yang bermakna tetap dipertahankan.'],
        ],
    ],
];
