# Baseline performa Kekoding

Audit awal 9 Desember 2026, setelah dosen menyampaikan bahwa performa ikut dinilai. Rubrik dan alat penilaian dosen belum diketahui. Tidak ada perubahan fitur atau optimasi aplikasi pada audit ini.

## Metode

- Build produksi dari `frontend/dist`, dilayani Vite preview sementara pada port audit khusus. Identitas aset diperiksa agar pengukuran menggunakan build Kekoding.
- Chrome headless, viewport HP 390 × 844, cache nonaktif, CPU diperlambat 4×, latency 80 ms, download 200.000 byte/detik.
- Satu pengukuran per halaman. Beranda sebagai pengunjung; lesson menggunakan akun QA sementara. Akun dan preview sementara dibersihkan setelah audit.
- Ini pengukuran lab lokal, bukan skor Lighthouse, hasil PageSpeed Insights, atau kelulusan Core Web Vitals pengguna nyata. Backend memakai lingkungan pengembangan lokal; hasil hosting harus diukur kembali.

## Hasil awal

| Halaman | FCP | LCP | Pergeseran layout teramati | Total resource setelah dokumen | Transfer JavaScript |
| --- | ---: | ---: | ---: | ---: | ---: |
| Beranda pengunjung | 1,71 detik | 2,32 detik | 0,0076 | 6 | 146,6 KB |
| Pengenalan HTML | 1,56 detik | 2,67 detik | 0,0325 | 14 | 392,6 KB |

Angka pergeseran merupakan jumlah layout shift yang diamati tanpa input pengguna, bukan implementasi penuh perhitungan CLS dengan session window. Transfer diambil dari Resource Timing `encodedBodySize`; KB menggunakan 1.000 byte. INP belum diukur. Tidak ada error JavaScript pada dua halaman tersebut.

API beranda yang terlihat adalah auth/me dan site-settings. Lesson memuat detail course, detail lesson, progres aktivitas, playground tersimpan dan enrollment. Durasi resource API yang teramati sekitar 0,22–0,63 detik pada skenario lesson; angka itu mencakup simulasi jaringan dan tidak menunjukkan waktu query database secara tersendiri.

Paket JavaScript utama sekitar 499 KB sebelum kompresi. Editor CodeMirror sekitar 568 KB sebelum kompresi dan sudah berada pada chunk tersendiri; tidak ikut diunduh di beranda. Pada HP, editor masih dimuat saat membuka lesson walaupun panel Kode belum aktif.

## Prioritas berikutnya

1. Pisahkan pemuatan halaman akun, profil, dashboard dan katalog sesuai rute; saat ini banyak halaman masih diimpor langsung oleh app.jsx. Periksa pula pemisahan CSS per rute.
2. Ukur dampak pemuatan editor saat panel Kode pertama dibuka di HP. Desktop dapat memuat editor saat workspace dibuka. Uji agar perpindahan panel, shortcut dan pemulihan draf tetap nyaman.
3. Profilkan request API dan query sebelum mengubahnya. Evaluasi penggunaan ulang metadata course saat berpindah dari detail kelas ke lesson dengan batas sesi yang benar.
4. Saat hosting siap, periksa kompresi aset, cache file dengan nama hash, konfigurasi Laravel produksi dan respons server. Ukur kembali seluruh halaman penting.
5. Untuk bukti UAS, jalankan Lighthouse mobile dan desktop terhadap build produksi, simpan laporan, ulangi minimal tiga kali dengan kondisi yang sama, lalu bandingkan median sebelum/sesudah optimasi. Sertakan login, katalog, lesson dan Studio sesuai akses akun yang digunakan.

## Acuan evaluasi

Target pengalaman pengguna yang baik pada Core Web Vitals: LCP ≤ 2,5 detik, INP ≤ 200 ms, dan CLS ≤ 0,1. Penilaian lapangan memakai persentil ke-75; angka satu kali pengujian lokal di atas tidak membuktikan kelulusan tersebut. Sumber: [Web Vitals — web.dev](https://web.dev/articles/vitals).

PageSpeed Insights membedakan data pengguna nyata dan pengukuran lab. Lighthouse membantu menemukan peluang perbaikan; skor dan kondisi pengujiannya perlu dicatat bersama laporan. Sumber: [About PageSpeed Insights — Google](https://developers.google.com/speed/docs/insights/v5/about).

Raw hasil audit lokal tersimpan pada `.phase1-setup/home-preview/performance-baseline.json`; skrip pengukuran pada folder yang sama bernama `audit-performance.cjs`. Folder setup bukan artefak deploy. Catatan ini hanya memuat hasil audit yang memakai port dan identitas aset Kekoding yang telah diverifikasi.
