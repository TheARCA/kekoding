# Elemen, tag, dan atribut

## Tujuan

Bedakan elemen, tag, isi, dan atribut, lalu susun elemen bersarang dengan urutan yang tepat.

## Pahami satu elemen

Pada `<p>Saya belajar HTML.</p>`, `<p>` adalah tag pembuka, `Saya belajar HTML.` adalah isi, dan `</p>` adalah tag penutup. Keseluruhan bagian tersebut membentuk elemen paragraf.

Atribut memberi informasi tambahan pada tag pembuka. Dalam `<p id="perkenalan">...</p>`, nama atributnya `id` dan nilainya `perkenalan`. Pisahkan nama atribut dari nama tag dengan spasi dan tulis nilai atribut menggunakan tanda kutip.

Nilai `id` menamai sebuah elemen secara unik di dalam dokumen. Nanti, tautan dapat memakai nama itu sebagai tujuan. Nilai `class` dapat dipakai bersama oleh beberapa elemen untuk pengelompokan; penggunaannya untuk tampilan akan dipelajari di CSS.

## Coba kodenya

```html
<h1>Catatan belajar</h1>
<p id="perkenalan" class="catatan">Nama saya Nara.</p>
<p class="catatan">Saya ingin membuat halaman web.</p>
```

Tekan **Coba di web**, lalu **Jalankan**. ID dan class tidak muncul sebagai kalimat pada halaman. Keduanya adalah informasi pada elemen, sedangkan isi paragraf menjadi teks yang dibaca.

## Susun elemen bersarang

Sebuah elemen dapat menjadi isi elemen lain. Tag yang dibuka paling akhir harus ditutup lebih dahulu:

```html
<p>Saya ingin <strong>berlatih setiap hari</strong>.</p>
```

Di sini strong berada di dalam p. Tutup strong sebelum menutup paragraf. Kita akan membahas makna penekanan teks pada bab berikutnya.

Beberapa elemen tidak mempunyai isi maupun tag penutup. Contohnya img, input, dan meta. Jangan menambahkan `</img>`; penggunaan masing-masing elemen dibahas pada materinya.

## Latihan

Tambahkan paragraf ketiga dengan `id="target"` dan class `catatan`. Isi dengan satu target belajarmu. Sisipkan satu elemen strong pada frasa yang penting, lalu rapikan indentasinya.

## Periksa hasilmu

- Setiap paragraf mempunyai tag pembuka dan penutup.
- Tidak ada dua elemen dengan ID yang sama.
- Class catatan boleh digunakan pada beberapa paragraf.
- Tag strong ditutup sebelum paragraf induknya ditutup.

Berikutnya, gabungkan elemen-elemen itu ke dalam dokumen lengkap yang mempunyai head dan body.

Rujukan: [sintaks HTML dan atribut — MDN](https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Structuring_content/Basic_HTML_syntax).
