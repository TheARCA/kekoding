<?php

return [
    'id' => 'html-structure', 'type' => 'html', 'title' => 'Struktur HTML',
    'starter_html' => <<<'HTML'
<body>
  <h1>Jurnal Belajarku</h1>
  <p>Halaman ini menyimpan catatan belajarku.</p>
  <div>

  </div>
</body>
HTML,
    'explanation' => <<<'MARKDOWN'
Pada latihan body, kamu menaruh paragraf di dalam sebuah wadah. Penempatan seperti ini disebut **bersarang** atau **nesting**: satu elemen menjadi isi elemen lain.

```html
<body>
  <p>Catatan pertamaku tentang HTML.</p>
</body>
```

Pada contoh itu, `<body>` adalah **induk (parent)** dari `<p>`. Sebaliknya, `<p>` adalah **anak (child)** dari `<body>` karena berada langsung di dalamnya.

Sekarang kita tambahkan `<div>`, sebuah wadah untuk mengelompokkan elemen:

```html
<body>
  <div>
    <h1>Ruang Catatan</h1>
    <p>Aku belajar sedikit setiap hari.</p>
  </div>
</body>
```

Perhatikan hubungan antar elemennya:

- `<div>` adalah anak langsung dari `<body>`.
- `<h1>` dan `<p>` mempunyai induk yang sama, yaitu `<div>`. Keduanya disebut **saudara (siblings)**.
- `<p>` berada di dalam `<body>`, tetapi induk langsungnya adalah `<div>`. Jadi, `<p>` merupakan **turunan (descendant)** dari `<body>`.

Gunakan indentasi agar susunannya mudah dibaca: dua spasi untuk isi body, lalu dua spasi lagi untuk isi div. Kamu bisa memakai **Tab** pada editor. Spasi membantu pembaca kode; hubungan elemen tetap ditentukan oleh pasangan tag, bukan oleh jumlah spasinya.

Di editor sudah ada judul, paragraf, dan div kosong. Sekarang tambahkan isi ke wadah div tersebut. Hubungan induk dan anak ini juga akan berguna saat memilih elemen dengan CSS.
MARKDOWN,
    'instructions' => [<<<'MARKDOWN'
Tambahkan paragraf berikut sebagai **anak langsung** dari `<div>` yang tersedia, lalu tekan **Jalankan**.

```html
<p>Hari ini aku belajar menyusun elemen HTML di dalam sebuah wadah.</p>
```
MARKDOWN],
    'instruction_checks' => [['structure-body', 'body-container', 'nested-paragraph']],
    'instruction_hints' => [[
        'text'=>'Cari pasangan `<div>` dan `</div>`. Sisipkan paragraf langsung di tengahnya, bukan setelah penutup div. Indentasi membantu melihat hubungan induk dan anak.',
        'code'=>"<div>\n  <p>Hari ini aku belajar menyusun elemen HTML di dalam sebuah wadah.</p>\n</div>",
    ]],
    'example' => <<<'HTML'
<body>
  <h1>Jurnal Belajarku</h1>
  <p>Halaman ini menyimpan catatan belajarku.</p>
  <div>
    <p>Hari ini aku belajar menyusun elemen HTML di dalam sebuah wadah.</p>
  </div>
</body>
HTML,
    'hint' => 'Cari pasangan <div> dan </div>. Tambahkan paragraf di tengahnya, bukan setelah </div>. Gunakan Tab untuk membantu indentasi.',
    'success' => 'Tepat! Paragrafmu menjadi anak langsung div dan turunan body.',
    'retry' => 'Periksa penempatannya: div berada langsung di dalam body, dan paragraf sesuai contoh berada langsung di dalam div.',
    'rules' => [
        ['id' => 'structure-body', 'kind' => 'element', 'tag' => 'body', 'label' => 'Body ditulis pada kode halaman.'],
        ['id' => 'body-container', 'kind' => 'element', 'tag' => 'div', 'parent' => 'body', 'label' => 'Div berada langsung di dalam body.'],
        ['id' => 'nested-paragraph', 'kind' => 'element', 'tag' => 'p', 'parent' => 'div', 'text' => 'Hari ini aku belajar menyusun elemen HTML di dalam sebuah wadah.', 'label' => 'Paragraf sesuai contoh menjadi anak langsung div.'],
    ],
];
