# Periksa dan perbaiki HTML

## Tujuan

Temukan kesalahan dokumen lewat inspeksi browser dan pemeriksaan markup.

## Pahami konsepnya

Browser sering tetap menampilkan halaman meskipun markup bermasalah. Tampilan yang terlihat baik belum membuktikan struktur dokumen benar. Bandingkan kode pada editor dengan hasil di panel pratinjau. Untuk pemeriksaan lebih lanjut, browser juga menyediakan panel Elements pada DevTools.

Kerjakan pemeriksaan dengan urutan sederhana: nama file, struktur dokumen, hubungan elemen, lalu atribut. Uji setiap perubahan, bukan menebak banyak perbaikan sekaligus.

## Coba analisis kode ini

```html
<!-- Contoh bermasalah untuk diperbaiki, bukan untuk disalin apa adanya. -->
<section id="catatan">
  <h2>Catatan belajar</h2>
  <p>Saya sudah menyelesaikan latihan pertama.
</section>
<section id="catatan">
  <h2>Target berikutnya</h2>
  <a href="#jadwal-belajar">Lihat jadwal</a>
</section>
```

Ada `id` yang berulang. Tautan juga menunjuk ke `jadwal-belajar`, tetapi bagian itu belum tersedia dalam potongan kode. Penutup `p` bisa dihilangkan pada beberapa posisi menurut aturan HTML; dalam kelas ini, tulis penutupnya secara eksplisit agar struktur lebih mudah dibaca. Jangan menyamakan setiap tag penutup yang dihilangkan dengan kesalahan sintaks.

## Latihan

Berikan `id` unik untuk setiap bagian. Tambahkan bagian jadwal dengan `id` yang cocok. Uji seluruh tautan setelah perbaikan. Pemeriksaan tambahan bersifat opsional: kamu dapat memeriksa dokumen lengkap menggunakan layanan seperti [Nu HTML Checker](https://validator.w3.org/nu/); unggah hanya kode latihan tanpa informasi pribadi.

## Periksa hasilmu

- Tidak ada `id` berulang.
- Setiap fragmen memiliki tujuan.
- Pesan pemeriksa dipahami satu per satu.
- Hasil inspeksi sesuai dengan struktur yang kamu maksudkan.

Rujukan: [pemeriksaan kesalahan HTML dalam HTML Standard](https://html.spec.whatwg.org/multipage/introduction.html#how-to-catch-mistakes-when-writing-html:-validators-and-conformance-checkers).
