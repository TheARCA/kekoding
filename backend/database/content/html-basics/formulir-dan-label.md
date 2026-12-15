# Formulir dan label

## Tujuan

Buat latihan formulir dengan label yang terhubung dan pahami batas validasi browser.

## Pahami konsepnya

`label` menjelaskan fungsi isian. Nilai `for` harus cocok dengan `id` isian terkait. `name` menentukan nama data saat formulir dikirim; `id` memiliki fungsi berbeda. Placeholder hanya contoh pengisian dan tidak menggantikan label.

Gunakan `type="email"` untuk alamat email. `required` meminta isian sebelum pengiriman normal melalui browser. Pemeriksaan browser membantu pengguna, tetapi aplikasi nyata tetap harus memvalidasi data di server.

## Coba kodenya

Contoh berikut hanya untuk mempelajari elemen formulir. Tombolnya bertipe `button`, sehingga tidak mengirim data ke mana pun. Jangan memasukkan data pribadi sungguhan pada latihan.

```html
<form>
  <p>
    <label for="nama">Nama panggilan</label>
    <input id="nama" name="nama" type="text" autocomplete="nickname">
  </p>
  <p>
    <label for="email">Email</label>
    <input id="email" name="email" type="email" required>
  </p>
  <p>
    <label for="pesan">Pesan latihan</label>
    <textarea id="pesan" name="pesan" rows="4"></textarea>
  </p>
  <button type="button">Tombol latihan — belum mengirim</button>
</form>
```

Menghubungkan formulir ke API membutuhkan penanganan server dan akan dibahas dalam pembelajaran backend. Pada proyek HTML ini, kita tidak mengklaim pesan sudah dikirim.

## Latihan

Klik teks label dan pastikan fokus berpindah ke isian. Pindah antar isian menggunakan Tab. Untuk melihat isian yang tidak sesuai format, coba aturan `input:invalid { outline: 2px solid darkred; }` di tab CSS, lalu tekan **Jalankan** dan ketik email tanpa tanda @ pada panel Hasil.

## Periksa hasilmu

- Semua isian mempunyai label yang tetap terlihat.
- Nilai `id` tidak berulang.
- Tombol latihan tidak mengirim atau menyimpan pesan.

Rujukan: [label formulir W3C WAI](https://www.w3.org/WAI/tutorials/forms/labels/) dan [input di MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input).
