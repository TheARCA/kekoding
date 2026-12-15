# Struktur dokumen dan Hello World!

## Tujuan

Tulis kerangka dokumen lengkap dan jelaskan tempat metadata serta konten halaman.

## Pahami konsepnya

Deklarasi `<!doctype html>` diletakkan di awal dokumen. Elemen `html` membungkus dokumen dan atribut `lang="id"` menunjukkan bahasa utama kontennya. `head` menyimpan metadata; `body` berisi konten halaman.

`title` memberi nama pada tab browser. `meta charset` menentukan encoding. Metadata viewport membantu browser seluler menentukan ukuran viewport; aturan CSS tetap diperlukan untuk mengatur tata letak responsif.

Indentasi tidak membuat elemen baru. Namun, indentasi membantu kita melihat hubungan induk dan anak. Tutup elemen dalam urutan yang benar. Jangan menutup sebuah paragraf setelah bagian induknya ditutup.

## Coba kodenya

```html
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil belajar Nara</title>
    <meta name="description" content="Catatan belajar web milik Nara.">
  </head>
  <body>
    <h1>Hello World!</h1>
    <p>Nama saya Nara. Ini awal perjalanan belajar saya.</p>
  </body>
</html>
```

`meta`, seperti beberapa elemen HTML lain, tidak memiliki tag penutup. Jangan menambahkan `</meta>`. Isi `description` adalah ringkasan dokumen, bukan paragraf yang tampil di halaman.

## Latihan

Coba kode pada editor web, lalu ubah bahasa, judul dokumen, ringkasan, dan paragraf agar sesuai profilmu. Tekan **Jalankan** setelah mengubah kode dan **Simpan latihan** agar dapat dilanjutkan. Untuk konten yang tetap berbahasa Indonesia, pertahankan `lang="id"`.

## Periksa hasilmu

- Ada satu elemen `html`, `head`, dan `body`.
- Elemen title berbeda fungsi dari judul besar di halaman; judul dokumen pratinjau tidak mengganti judul tab aplikasi.
- Teks beraksen, jika ditambahkan, tampil sesuai yang ditulis.

Rujukan: [pengantar dokumen HTML](https://html.spec.whatwg.org/multipage/introduction.html#a-quick-introduction-to-html).
