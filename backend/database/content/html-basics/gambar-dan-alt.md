# Gambar dan teks alternatif

## Tujuan

Tambahkan gambar latihan dengan ukuran dan teks alternatif yang sesuai perannya.

## Pahami konsepnya

`img` mengambil gambar dari nilai `src`. Teks alternatif pada `alt` menyampaikan informasi gambar ketika gambar tidak dapat dilihat. Deskripsikan informasi yang relevan dengan konteks. Untuk gambar yang murni dekoratif, gunakan `alt=""` agar teknologi bantu dapat melewatinya.

`width` dan `height` membantu browser mengetahui rasio gambar sebelum berkas selesai dimuat. Isi sesuai dimensi gambar yang dipakai. Menentukan ukuran saja tidak menjadikan gambar otomatis responsif; itu akan dipelajari lewat CSS.

## Coba kodenya

Gambar ilustrasi laptop sudah disediakan sebagai aset `gambar/kegiatan.svg` berukuran 640 × 480 piksel. Tekan **Coba di web**, lalu **Jalankan** untuk mencobanya. Aset ini dapat dipakai langsung tanpa mengunggah file.

```html
<figure>
  <img
    src="gambar/kegiatan.svg"
    alt="Ilustrasi laptop di meja belajar"
    width="640"
    height="480">
  <figcaption>Ilustrasi kegiatan belajar HTML.</figcaption>
</figure>
```

`figcaption` adalah keterangan yang terlihat. Keterangan dan `alt` memiliki peran berbeda; jangan mengulang kalimat panjang yang sama tanpa alasan.

## Latihan

Di editor web, ubah sementara `src` menjadi nama file yang tidak ada, jalankan, dan amati teks alternatifnya. Kembalikan `src` ke aset latihan setelah pengujian. Ubah nilai `alt` sesuai informasi yang ingin disampaikan. Di tab CSS, kamu dapat menulis `img { max-width: 100%; height: auto; }` agar gambar mengikuti lebar panel Hasil.

## Periksa hasilmu

- Nama, ekstensi, dan kapitalisasi file cocok.
- Isi `alt` menjelaskan informasi yang dibutuhkan pembaca.
- Gambar latihan yang disediakan tampil setelah kode dijalankan.

Rujukan: [elemen gambar di MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/img).
