<?php

return [
    'version' => 'html-intro-v1',
    'steps' => [
        [
            'id' => 'html-purpose', 'type' => 'choice', 'title' => 'Kenalan dengan HTML',
            'explanation' => 'HTML adalah bahasa markup untuk memberi struktur dan makna pada halaman web. Kita memakai elemen untuk menandai judul, paragraf, gambar, dan bagian lainnya. Browser membaca markup itu lalu menampilkan halaman.',
            'example' => '<h1>Hello World!</h1>',
            'question' => 'Apa fungsi utama HTML?',
            'options' => [
                ['id' => 'structure', 'text' => 'Memberi struktur dan makna pada isi halaman.'],
                ['id' => 'colors', 'text' => 'Mengatur seluruh warna dan tampilan halaman.'],
                ['id' => 'server', 'text' => 'Menjalankan database di server.'],
            ],
            'correct_option' => 'structure',
            'hint' => 'Ingat contoh judul dan paragraf. HTML membantu browser mengenali jenis kontennya.',
            'success' => 'Betul! HTML memberi struktur. CSS mengatur tampilannya, sedangkan JavaScript dapat menambahkan perilaku.',
            'retry' => 'Belum tepat. Pikirkan bagaimana browser membedakan sebuah judul dari paragraf.',
        ],
        [
            'id' => 'first-heading', 'type' => 'html', 'title' => 'Ubah judul pertamamu',
            'explanation' => 'Pada <h1>Hello World!</h1>, <h1> adalah tag pembuka, Hello World! adalah isi, dan </h1> adalah tag penutup. h1 menandai judul utama halaman.',
            'example' => '<h1>Hello World!</h1>',
            'instructions' => ['Buka tab index.html di editor.', 'Ganti teks Hello World! menjadi Profil Saya. Pertahankan tag h1.', 'Tekan Jalankan untuk melihat hasilnya, lalu Periksa kode.'],
            'hint' => 'Ubah teks di antara <h1> dan </h1>. Teks targetnya persis: Profil Saya.',
            'rules' => [['id' => 'heading', 'tag' => 'h1', 'text' => 'Profil Saya', 'label' => 'Ada elemen h1 dengan teks Profil Saya.']],
            'success' => 'Judulmu sudah benar! Browser menampilkan isi h1 sebagai judul utama.',
            'retry' => 'Periksa teks dan tag judulmu. Targetnya elemen h1 dengan teks Profil Saya.',
        ],
        [
            'id' => 'first-paragraph', 'type' => 'html', 'title' => 'Tambahkan perkenalan',
            'explanation' => 'Elemen p menandai paragraf. Tambahkan paragraf setelah judul supaya halamanmu memiliki isi, bukan hanya judul.',
            'example' => '<p>Aku sedang belajar membuat halaman web.</p>',
            'instructions' => ['Pertahankan judul Profil Saya.', 'Di bawah judul, tambahkan elemen p berisi perkenalanmu, minimal 10 karakter.', 'Jalankan hasilnya lalu periksa kode.'],
            'hint' => 'Setelah </h1>, buat baris baru. Tulis perkenalan di antara <p> dan </p>.',
            'rules' => [
                ['id' => 'heading', 'tag' => 'h1', 'text' => 'Profil Saya', 'label' => 'Judul h1 Profil Saya tetap ada.'],
                ['id' => 'paragraph', 'tag' => 'p', 'min_length' => 10, 'label' => 'Ada paragraf p berisi sedikitnya 10 karakter.'],
            ],
            'success' => 'Halaman pertamamu sudah punya judul dan paragraf. Kamu sudah mencoba dua elemen HTML!',
            'retry' => 'Cek bagian yang belum terpenuhi di bawah. Judul dan paragraf harus sama-sama ada.',
        ],
    ],
];
