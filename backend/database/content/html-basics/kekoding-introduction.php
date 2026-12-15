<?php

// Initial authoring content. Studio owns subsequent edits; the reader has no lesson-specific copy.
return [
    'editor_files' => ['html'],
    'starter_html' => '<h1></h1>',
    'summary' => 'Kamu mengenali elemen dan atribut HTML, lalu menyusun judul, paragraf, kelompok isi, daftar, serta media dengan alternatif yang sesuai.',
    'introduction' => [
        'title' => 'Dari teks menjadi halaman web',
        'body' => <<<'MARKDOWN'
Setiap halaman web punya isi: judul, tulisan, gambar, atau tautan. Sebelum memikirkan warna dan animasi, kita perlu memberi tahu browser bagian apa saja yang ada di dalamnya. Di sinilah **HTML** digunakan.

HTML merupakan singkatan dari **HyperText Markup Language**. Bayangkan kamu sedang menyusun papan pengumuman: ada judul besar di atas, keterangan di bawahnya, lalu gambar pendukung. HTML memberi penanda pada bagian-bagian tersebut agar browser mengenali strukturnya.

Penanda itu ditulis menggunakan **tag**. Misalnya, `<h1>` menandai awal judul utama dan `</h1>` menandai akhirnya. Teks di antara keduanya menjadi isi judul yang terlihat pada halaman.

Dalam pembuatan web, ketiganya punya peran yang berbeda:

- **HTML** menyusun isi dan struktur halaman.
- **CSS** mengatur tampilannya, seperti warna dan jarak.
- **JavaScript** menambahkan perilaku, misalnya merespons klik.

Kita mulai dari HTML dulu. Pada editor sudah tersedia pasangan tag untuk sebuah judul. Isi bagian tengahnya, jalankan kodenya, lalu lihat perubahan pada panel hasil.
MARKDOWN,
    ],
    'steps' => [[
        'id' => 'first-page-title', 'type' => 'html', 'title' => 'Pengenalan HTML',
        'explanation' => 'Anggap halaman ini sebagai ruang kecil untuk memperkenalkan dirimu atau ide proyekmu.',
        'instructions' => ['Di `index.html`, isi judul di antara `<h1>` dan `</h1>` dengan nama panggilan atau nama proyekmu (minimal 2 karakter), lalu tekan Jalankan.'],
        'instruction_hints' => [['text'=>'Tulis judul setelah `<h1>` dan sebelum `</h1>`. Pertahankan kedua tag tersebut; isi bagian tengahnya dengan nama pilihanmu.', 'code'=>'<h1>Ruang Ide</h1>']],
        'example' => '<h1>Ruang Ide</h1>',
        'hint' => 'Teks judul berada setelah <h1> dan sebelum </h1>. Pertahankan kedua tag tersebut; ganti bagian di tengahnya.',
        'success' => 'Judulmu berhasil ditampilkan! Kamu baru saja memberi struktur pertama pada sebuah halaman web.',
        'retry' => 'Judulnya belum lengkap. Pastikan ada elemen h1 berisi sedikitnya 2 karakter, lalu jalankan lagi.',
        'rules' => [['id'=>'title-has-content','kind'=>'element','tag'=>'h1','min_length'=>2,'label'=>'Ada judul utama h1 dengan isi minimal 2 karakter.']],
    ], require __DIR__.'/kekoding-anatomy.php', require __DIR__.'/kekoding-body.php', require __DIR__.'/kekoding-structure.php', ...(require __DIR__.'/kekoding-original.php')['elements']],
];
