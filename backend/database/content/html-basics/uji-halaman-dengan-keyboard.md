# Uji halaman dengan keyboard

## Tujuan

Periksa apakah navigasi dan isian halaman profil dapat digunakan melalui keyboard, lalu catat perbaikan yang ditemukan.

## Siapkan halaman yang akan diperiksa

Untuk memeriksa proyekmu, buka kembali lesson **Bangun halaman profilmu** dan gunakan panel Hasil di sana. Jika ingin menyimpan versi perbaikan pada lesson ini, salin HTML proyek ke editor di bawah; ruang latihan tiap lesson disimpan terpisah.

Mulai dengan pratinjau yang sudah dijalankan. Klik satu kali di panel Hasil agar pemeriksaan keyboard dilakukan di dalam halaman latihan. Tab dan Shift+Tab berpindah di antara kontrol yang bisa menerima fokus; fokus dapat keluar dari frame ketika sudah mencapai batasnya.

## Coba halaman kecil ini

```html
<h1>Profil belajar Nara</h1>
<p><a href="#catatan">Baca catatan belajar</a></p>
<p><a href="#rencana">Lihat rencana latihan</a></p>
<h2 id="catatan">Catatan belajar</h2>
<p>Saya sedang memeriksa urutan navigasi halaman.</p>
<h2 id="rencana">Rencana latihan</h2>
<p>
  <label for="target">Target latihan berikutnya</label>
  <input id="target" name="target" type="text">
</p>
```

Tekan Tab sampai tautan menerima fokus. Tekan Enter untuk mengikutinya. Lanjutkan ke isian, ketik target latihan, lalu gunakan Shift+Tab untuk memeriksa arah sebaliknya. Judul dan paragraf bukan kontrol interaktif, sehingga biasanya tidak menjadi perhentian Tab.

## Periksa proyekmu

1. Apakah urutan fokus mengikuti urutan baca yang masuk akal?
2. Bisakah kamu melihat kontrol mana yang sedang menerima fokus?
3. Apakah teks tautan menjelaskan bagian yang akan dibuka?
4. Apakah setiap tautan fragmen menuju ID yang tersedia dan unik?
5. Jika ada formulir, apakah label terlihat dan mengaktifkan isian yang tepat?

Gunakan elemen tautan dan isian asli agar perilaku keyboard dasarnya tersedia. Jika kelak menambahkan CSS, pertahankan penanda fokus yang dapat terlihat.

## Latihan

Tulis satu temuan pada catatan proyek: kontrol yang diuji, masalah yang ditemukan, dan perubahan yang kamu lakukan. Jika semua pemeriksaan di atas berhasil, catat buktinya, misalnya `Tab mencapai dua tautan dan satu isian; Enter membuka bagian yang sesuai`.

## Periksa hasilmu

- Setiap tautan dapat dicapai dan diaktifkan tanpa mouse.
- Fokus tidak tersangkut di satu bagian halaman.
- Isian bisa dicapai, diisi, dan ditinggalkan kembali.
- Temuan pengujian dicatat berdasarkan interaksi yang benar-benar dicoba.

Pengujian ini adalah pemeriksaan awal. Hasilnya belum membuktikan seluruh kebutuhan aksesibilitas terpenuhi. Berikutnya, periksa struktur kode dan perbaiki markup proyek sebelum evaluasi akhir bab.

Rujukan: [pemeriksaan awal aksesibilitas — W3C WAI](https://www.w3.org/WAI/test-evaluate/easy-checks/).
