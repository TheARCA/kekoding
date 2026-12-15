# Struktur semantik halaman

## Tujuan

Bagi halaman menjadi bagian bermakna tanpa bergantung pada tampilannya.

## Pahami konsepnya

Halaman profil punya bagian pembuka, navigasi, isi utama, dan penutup. Elemen `header`, `nav`, `main`, serta `footer` membantu menjelaskan peran itu. `section` mengelompokkan topik yang biasanya memiliki judul. `article` cocok untuk konten yang bisa berdiri sendiri, seperti catatan belajar.

Elemen semantik membantu struktur dokumen dipahami, tetapi tidak otomatis membuat semua aspek halaman aksesibel. Isi judul, urutan baca, tautan, gambar, serta formulir tetap perlu diperiksa.

Dalam proyek ini, gunakan satu `main` yang terlihat. Letakkan catatan belajar di dalamnya, lalu pilih judul bagian sesuai hierarki.

## Coba kodenya

```html
<header>
  <h1>Profil belajar Nara</h1>
  <nav aria-label="Navigasi utama">
    <a href="#catatan">Catatan</a>
    <a href="#kontak">Kontak</a>
  </nav>
</header>
<main>
  <section id="catatan">
    <h2>Catatan belajar</h2>
    <article>
      <h3>Hari pertama mengenal HTML</h3>
      <p>Saya berhasil membuat judul dan paragraf.</p>
    </article>
  </section>
  <section id="kontak">
    <h2>Kontak</h2>
    <p>Informasi kontak akan saya lengkapi nanti.</p>
  </section>
</main>
<footer>
  <p>Dibuat sebagai catatan perjalanan belajar.</p>
</footer>
```

## Latihan

Coba contoh di editor web, lalu susun kembali halamanmu menggunakan struktur di atas. Tambahkan satu artikel dengan judul dan paragraf sendiri. Baca halaman dari atas ke bawah tanpa melihat penataannya.

## Periksa hasilmu

- Isi utama berada di dalam `main`.
- Setiap `section` mempunyai topik dan judul yang jelas.
- Judul artikel berada di bawah judul bagian dalam hierarki dokumen.

Rujukan: [struktur halaman dari W3C WAI](https://www.w3.org/WAI/tutorials/page-structure/).
