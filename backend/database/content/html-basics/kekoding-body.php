<?php

return [
    'id' => 'page-body', 'type' => 'html', 'title' => 'Elemen Body',
    'starter_html' => '',
    'explanation' => <<<'MARKDOWN'
Kamu sudah mengenal tag pembuka, isi, dan tag penutup. Sekarang kita gunakan pasangan `<body>` dan `</body>` untuk menampung isi halaman.

**body adalah tempat konten utama yang ditampilkan browser**, seperti judul, paragraf, gambar, dan tombol. Isinya ditulis di antara kedua tag:

```html
<body>
  <!-- Isi halaman ditulis di sini. -->
</body>
```

Sebuah elemen boleh berada di dalam elemen lain. Misalnya, paragraf berikut menjadi bagian dari body:

```html
<body>
  <p>Aku sedang membangun halaman web pertamaku.</p>
</body>
```

Spasi di awal baris membantu kita membaca susunannya. Tag `<p>` membuat paragraf; teks di dalamnya bebas kamu tentukan.

Browser kadang memperbaiki HTML yang belum lengkap dengan menambahkan body secara otomatis. Untuk latihan ini, tuliskan sendiri tag body dan letakkan judul serta paragraf di dalamnya. Struktur dokumen lengkap akan kita bahas setelah ini.
MARKDOWN,
    'instructions' => [
        'Mulai dari editor kosong. Tulis pasangan `<body>` dan `</body>` untuk membuat wadah isi halaman, lalu tekan **Jalankan**.',
        <<<'MARKDOWN'
Tambahkan kode berikut di antara tag `<body>` dan `</body>`, lalu tekan **Jalankan** lagi.

```html
<p>Aku sedang membangun halaman web pertamaku.</p>
```

**Catatan:** browser bisa memperbaiki beberapa kesalahan struktur secara otomatis. Biasakan menempatkan konten di dalam pasangan tag yang benar agar susunan halamanmu jelas.
MARKDOWN,
    ],
    'instruction_checks' => [['explicit-body'], ['body-paragraph']],
    'instruction_hints' => [
        ['text'=>'Tulis tag pembuka `<body>` dan tag penutup `</body>`. Bagian tengahnya boleh kosong untuk instruksi ini. Setelah itu, tekan **Jalankan**.', 'code'=>"<body>\n\n</body>"],
        ['text'=>'Letakkan paragraf di antara pasangan tag body yang sudah kamu tulis. Jangan menaruhnya setelah `</body>`, lalu tekan **Jalankan** lagi.', 'code'=>"<body>\n  <p>Aku sedang membangun halaman web pertamaku.</p>\n</body>"],
    ],
    'example' => "<body>\n  <p>Aku sedang membangun halaman web pertamaku.</p>\n</body>",
    'hint' => 'Tulis tag pembuka dan penutup body terlebih dahulu, lalu jalankan. Sesudah instruksi kedua terbuka, letakkan kode paragraf di tengah kedua tag tersebut.',
    'success' => 'Paragrafmu sudah berada di dalam body. Halamanmu sekarang memiliki wadah konten yang jelas!',
    'retry' => 'Periksa instruksi yang sedang terbuka. Tulis body terlebih dahulu; untuk instruksi kedua, tempatkan paragraf sesuai contoh langsung di dalamnya.',
    'rules' => [
        ['id' => 'explicit-body', 'kind' => 'element', 'tag' => 'body', 'label' => 'Tag body ditulis pada kode halaman.'],
        ['id' => 'body-paragraph', 'kind' => 'element', 'tag' => 'p', 'parent' => 'body', 'text' => 'Aku sedang membangun halaman web pertamaku.', 'label' => 'Paragraf sesuai contoh berada langsung di dalam body.'],
    ],
];
