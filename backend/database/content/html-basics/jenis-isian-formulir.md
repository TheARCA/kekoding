# Mengenal jenis isian formulir

## Tujuan

Pilih tipe isian sesuai data latihan dan bedakan nilai teks, angka, serta pilihan ya/tidak.

## Kenali elemen input

Elemen input membuat kontrol isian. Atribut type menentukan jenisnya: text untuk teks singkat, email untuk alamat email, number untuk angka, dan checkbox untuk pilihan yang dapat dicentang.

Name memberi nama data ketika formulir dikirim. ID mengidentifikasi elemennya di dalam dokumen. Nilainya boleh sama agar mudah dibaca, tetapi keduanya mempunyai fungsi berbeda. Pada contoh ini, label yang terlihat dihubungkan ke isian melalui for dan id; hubungan itu diperdalam pada lesson berikutnya.

Value menentukan nilai awal. Pada checkbox, value menyatakan nilai pilihannya; atribut checked membuatnya tercentang sejak awal. Checkbox yang tidak dicentang tidak disertakan dalam pengiriman formulir normal.

## Coba kodenya

Contoh ini tidak memiliki tombol kirim. Gunakan data latihan, lalu periksa interaksi isian pada panel Hasil.

```html
<h1>Rencana latihan</h1>
<form>
  <p>
    <label for="nama">Nama panggilan</label>
    <input id="nama" name="nama" type="text" value="Nara">
  </p>
  <p>
    <label for="email">Email latihan</label>
    <input id="email" name="email" type="email" placeholder="nara@example.test">
  </p>
  <p>
    <label for="menit">Menit latihan per hari</label>
    <input id="menit" name="menit" type="number" min="5" max="120" step="5" value="15">
  </p>
  <p>
    <input id="pengingat" name="pengingat" type="checkbox" value="ya" checked>
    <label for="pengingat">Saya ingin mengingat target harian.</label>
  </p>
</form>
```

Min, max, dan step memberi batas serta kelipatan angka yang diharapkan. Browser dapat menandai nilai yang tidak sesuai; batas HTML tetap perlu diperiksa lagi oleh server pada aplikasi yang menerima data.

## Latihan

Ganti nilai awal menit menjadi 30. Coba naikkan dan turunkan angkanya. Hapus atribut checked di editor, jalankan ulang, dan amati keadaan awal checkbox. Isi email latihan, lalu gunakan Tab untuk berpindah antarkontrol dan Space untuk mengubah checkbox ketika fokus berada padanya.

## Periksa hasilmu

- Teks, angka, dan checkbox dapat diubah pada panel Hasil.
- Checkbox memakai ID yang cocok dengan labelnya.
- Mengganti value dan menghapus checked memberikan perubahan yang berbeda.
- Kamu bisa menyebutkan tipe input yang sesuai untuk target menit latihan.

Berikutnya, lengkapi formulir dengan label yang jelas, pesan latihan, dan penjelasan tentang pengiriman serta validasi.

Rujukan: [jenis, atribut, dan perilaku input — MDN](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input).
