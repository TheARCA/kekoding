# Tautan dan navigasi

## Tujuan

Buat tautan ke bagian halaman dan pilih teks tautan yang jelas.

## Pahami konsepnya

Elemen `a` dengan `href` membuat tautan. URL lengkap menuju situs lain, jalur relatif menuju file proyek, dan fragmen `#...` menuju elemen dengan `id` yang sesuai.

Pilih teks yang menjelaskan tujuan, misalnya `Baca catatan HTML`. Pengguna seharusnya dapat memahami tujuan tanpa harus menebak dari frasa `klik di sini`. Gunakan tautan untuk berpindah tempat; tombol digunakan untuk tindakan seperti mengirim formulir.

Setiap `id` harus unik dalam satu dokumen. Huruf besar dan kecil dalam fragmen perlu sesuai dengan nilai `id`.

## Coba kodenya

```html
<nav aria-label="Navigasi profil">
  <a href="#tentang">Tentang saya</a>
  <a href="#proyek">Proyek</a>
</nav>

<section id="tentang">
  <h2>Tentang saya</h2>
  <p>Saya sedang belajar menyusun halaman web.</p>
</section>

<section id="proyek">
  <h2>Proyek</h2>
  <p>Proyek pertama saya adalah profil belajar ini.</p>
  <a href="https://developer.mozilla.org/">Dokumentasi MDN</a>
</section>
```

Contoh membuka tautan pada tab yang sama. Jika kelak memakai `target="_blank"`, jelaskan pembukaan tab baru kepada pengguna dan pertimbangkan `rel="noopener"` sebagai pertahanan tambahan.

Pada pratinjau Kekoding, tautan ke situs atau file lain dinonaktifkan. Tautan dengan fragmen seperti `#tentang` tetap dapat dicoba di panel Hasil.

## Latihan

Tambahkan bagian `Kontak` dengan `id="kontak"`, lalu tambahkan tautan menuju bagian itu. Uji seluruh navigasi dengan tombol Tab dan Enter.

## Periksa hasilmu

- Fragmen mengarah ke bagian yang benar.
- Nilai href pada latihan cocok dengan id bagian yang dituju.
- Tujuan tiap tautan tetap jelas ketika teksnya dibaca sendiri.

Rujukan: [elemen tautan di MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/a).
