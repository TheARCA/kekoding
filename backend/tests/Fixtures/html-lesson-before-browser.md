# Web, browser, dan peran HTML

## Tujuan

Setelah lesson ini, kamu dapat menjelaskan perbedaan dokumen HTML, browser, dan server, lalu mengubah sebuah paragraf di halaman lokal.

## Pahami konsepnya

Sebuah halaman berawal dari dokumen. Browser membaca dokumen tersebut dan menampilkan isinya. HTML memberi makna pada bagian konten: judul, paragraf, daftar, gambar, dan tautan. CSS mengatur tampilannya; JavaScript dapat menambahkan perilaku. Kamu bisa memulai dengan HTML tanpa memasang framework.

Server menyajikan file melalui jaringan. Dalam kelas ini, file dibuka langsung dari laptop untuk latihan struktur halaman. Alamatnya bisa diawali `file:///`. Itu cukup untuk latihan ini, tetapi berbeda dari situs yang diakses lewat HTTP atau HTTPS.

Sebuah elemen biasanya memiliki tag pembuka, isi, dan tag penutup. Pada `<p>Saya belajar HTML.</p>`, `p` menandai sebuah paragraf. Browser memahami markup ini; menulis `p` sebagai teks biasa tidak menghasilkan elemen.

## Coba kodenya

Buat file bernama `index.html`, lalu masukkan:

```html
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <title>Belajar HTML</title>
  </head>
  <body>
    <h1>Hello World!</h1>
    <p>Saya sedang membuat halaman pertama.</p>
  </body>
</html>
```

Buka file di browser. Judul besar muncul di halaman, sedangkan `Belajar HTML` muncul pada tab browser. Kita membahas bagian dokumennya lebih rinci pada lesson berikutnya.

## Latihan

Ganti paragraf dengan alasanmu belajar web. Simpan file, lalu muat ulang browser. Tambahkan paragraf kedua yang berisi target belajarmu.

## Periksa hasilmu

- Halaman menampilkan satu judul dan dua paragraf.
- Perubahan terlihat setelah disimpan dan browser dimuat ulang.
- Kamu bisa menjelaskan fungsi HTML dengan kalimat sendiri.

Rujukan: [pengantar HTML Standard](https://html.spec.whatwg.org/multipage/introduction.html).
