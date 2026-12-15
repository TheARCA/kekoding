<?php

return [
    'id'=>'html-anatomy','type'=>'reading','title'=>'Anatomi HTML',
    'explanation'=><<<'MARKDOWN'
Pada langkah sebelumnya, kamu menulis judul dengan `<h1>`. Sekarang kita lihat bentuk dasar yang dipakai banyak elemen HTML.

Perhatikan contoh paragraf pada diagram. Ada tiga bagian yang bekerja bersama:

- **Tag pembuka** menunjukkan elemen yang dimulai. Pada contoh ini, `<p>` menandai paragraf.
- **Isi elemen** adalah teks yang akan dibaca pengunjung. Isinya bisa kamu tentukan sendiri.
- **Tag penutup** menunjukkan akhir elemen tersebut. Bentuk `</p>` mirip pembukanya, dengan tambahan garis miring `/`.

Gabungan tag pembuka, isi, dan tag penutup itulah yang disebut **elemen HTML**. Jadi, sebuah tag adalah salah satu bagiannya; elemen mencakup keseluruhannya.

Pasangan nama tag perlu sesuai: paragraf yang dibuka dengan `<p>` ditutup dengan `</p>`. Beberapa elemen, seperti gambar, mempunyai bentuk berbeda. Kita akan membahasnya pada bagian tersendiri.
MARKDOWN,
    'instructions'=>['Amati diagram, lalu temukan tag pembuka, isi elemen, dan tag penutup. Setelah membacanya, pilih Sudah saya baca.'],
    'visual'=>['type'=>'html-element','tag'=>'p','content'=>'Belajar itu seru.'],
    'example'=>'','hint'=>'','success'=>'Penjelasan sudah ditandai dibaca. Pilih Berikutnya untuk menata isi halaman dengan body.',
    'retry'=>'Baca penjelasan dan amati diagram, lalu konfirmasikan bahwa kamu sudah membacanya.',
];
