# Tabel untuk data

## Tujuan

Tampilkan jadwal belajar dalam tabel yang memiliki keterangan dan kepala kolom.

## Pahami konsepnya

Tabel digunakan ketika informasi mempunyai hubungan baris dan kolom. Gunakan `table` sebagai pembungkus, `tr` untuk baris, `th` untuk sel kepala, dan `td` untuk sel data. `caption` menjelaskan topik tabel.

`scope="col"` membantu menunjukkan bahwa sebuah kepala berlaku untuk kolomnya. Tabel sederhana seperti jadwal berikut tidak memerlukan sel gabungan. Hindari memakai tabel hanya untuk menaruh menu di samping isi halaman; tata letak akan ditangani dengan CSS.

## Coba kodenya

```html
<table>
  <caption>Rencana belajar minggu ini</caption>
  <thead>
    <tr>
      <th scope="col">Hari</th>
      <th scope="col">Topik</th>
      <th scope="col">Hasil latihan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td>Senin</td>
      <td>Struktur HTML</td>
      <td>Dokumen index.html</td>
    </tr>
    <tr>
      <td>Rabu</td>
      <td>Tautan</td>
      <td>Navigasi antarbagian</td>
    </tr>
  </tbody>
</table>
```

Tanpa CSS, tabel mungkin terlihat rapat dan tidak memiliki garis. Itu bukan alasan menambahkan atribut presentasi lama. Pertama, pastikan hubungan datanya benar.

## Latihan

Tekan **Coba di web**, lalu tambahkan baris untuk rencana hari Jumat di editor. Jalankan untuk memeriksa hasilnya. Pastikan setiap baris data memiliki tiga sel dengan urutan yang sama. Ganti judul kolom terakhir jika isi tabelmu membutuhkan kategori berbeda.

## Periksa hasilmu

- `caption` menjelaskan tujuan tabel.
- Setiap nilai bisa dipahami dengan melihat kepala kolomnya.
- Jumlah sel tiap baris sesuai dengan jumlah kolom.
- Jadwal mencerminkan rencanamu sendiri.

Rujukan: [elemen tabel di MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/table).
