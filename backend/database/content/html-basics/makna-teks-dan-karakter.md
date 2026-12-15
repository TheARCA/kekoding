# Makna teks dan karakter khusus

## Tujuan

Tandai informasi penting, berikan penekanan pada kata, dan tulis karakter yang biasanya dipakai sebagai sintaks HTML.

## Pilih berdasarkan makna

`strong` menandai bagian yang penting atau mendesak. `em` memberi penekanan pada kata atau frasa. Tampilan bawaan biasanya tebal untuk strong dan miring untuk em, tetapi pilih elemen berdasarkan maksud kalimat.

Elemen `code` menandai potongan kode dalam kalimat. Misalnya, nama elemen p bisa dijelaskan di tengah paragraf tanpa mengubahnya menjadi paragraf baru.

## Menampilkan tanda HTML sebagai teks

Untuk menampilkan `<p>` sebagai tulisan, gunakan `&lt;p&gt;`. Referensi karakter `&lt;` menghasilkan tanda kurang dari, `&gt;` menghasilkan tanda lebih dari, dan `&amp;` menghasilkan ampersand. Kode sumber dan tulisan hasilnya akan berbeda; itulah yang sedang kita periksa.

## Coba kodenya

```html
<h1>Catatan latihan</h1>
<p><strong>Simpan latihan</strong> sebelum berpindah perangkat.</p>
<p>Saya ingin memahami <em>alasannya</em>, bukan hanya menyalin.</p>
<p>Paragraf ditulis menggunakan elemen <code>&lt;p&gt;</code>.</p>
<p>Target saya: HTML &amp; CSS.</p>
<!-- Catatan pembuat: tambahkan target mingguan di bawah ini. -->
```

Komentar di antara `<!--` dan `-->` adalah catatan dalam kode. Komentar tidak terlihat sebagai isi halaman, tetapi tetap ada dalam sumber. Jangan menaruh password atau informasi rahasia di dalamnya.

## Latihan

Tulis tiga paragraf catatan belajarmu. Gunakan strong pada satu pengingat penting, em pada satu kata yang ingin ditekankan, dan code untuk menampilkan tulisan `<h1>`. Tambahkan komentar tentang bagian yang ingin dilengkapi kemudian.

## Periksa hasilmu

- Tulisan `<h1>` muncul sebagai teks di dalam kalimat, bukan sebagai judul baru.
- Ampersand tampil sekali pada hasil.
- Komentar ada di editor, tetapi tidak menjadi kalimat pada panel Hasil.
- Kamu bisa menjelaskan alasan memilih strong atau em pada kalimatmu.

Berikutnya, hubungkan bagian-bagian konten menggunakan tautan yang mempunyai tujuan jelas.

Rujukan: [strong — MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/strong), [em — MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/em), dan [referensi karakter serta komentar — MDN](https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Structuring_content/Basic_HTML_syntax#character_references_including_special_characters_in_html).
