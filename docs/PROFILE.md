# Profil Akun Kekoding

Pembaruan 7 Desember 2026. Halaman `/profile` menampilkan data akun dari Laravel, menyediakan perubahan nama dan password, serta menunjukkan status verifikasi email. Student maupun administrator dapat membukanya melalui ikon pengguna di navbar.

## Cara menggunakan

1. Login, lalu tekan ikon **Profil akun** di kanan atas.
2. Pilih tab **Informasi akun**, ubah nama dan tekan **Simpan nama**. Nama pada kartu akun serta sesi aplikasi diperbarui setelah server menyimpannya.
3. **Batal** mengembalikan nama pada formulir ke nilai yang tersimpan. Tombol simpan nonaktif jika tidak ada perubahan.
4. Email ditampilkan sebagai identitas login. Jika belum diverifikasi, gunakan **Verifikasi email**; halaman verifikasi menyimpan tujuan kembali ke profil.
5. Pilih tab **Keamanan**, lalu masukkan password saat ini, password baru, dan konfirmasinya. Ikon mata di dalam masing-masing isian mengatur visibilitasnya. Penanda di bawah isian menunjukkan apakah panjang minimal dan kecocokan konfirmasi terpenuhi; penanda ini bukan penilaian kekuatan password.
6. Tekan **Ganti password**. Setelah server mengonfirmasi, semua token akun dicabut dan halaman login menampilkan pesan sukses. Masuk menggunakan password baru; tujuan kembali adalah profil.

Nama dan password memiliki formulir terpisah. Halaman menampilkan inisial dari nama sebagai penanda akun. Pengaturan yang tersedia saat ini adalah nama serta password; email, role, dan status akun berasal dari server dan tidak diubah oleh formulir profil.

Tampilan profil menggunakan kartu identitas dengan pola titik/aksen kertas, status verifikasi, dan dua tab pengaturan. Pada desktop, isian password baru dan konfirmasi berdampingan; pada HP tersusun vertikal. Draf nama serta password tetap berada di formulir saat berganti tab selama halaman belum ditutup. Tab mendukung klik, tombol panah kiri/kanan, Home, dan End. Tautan `/profile#account-security` langsung membuka tab keamanan.

Bilah tab menyatu dengan tepi atas panel dan dibagi menjadi dua bidang sama lebar. Latar tab aktif mengisi seluruh bidang; garis pemisah tengah serta fokus keyboard di dalam bingkai tetap terlihat.

Header identitas memakai merek Kekoding, aksen diagonal, dan ikon kode. Efek interaksi meliputi kartu yang sedikit terangkat saat hover, lapisan avatar, panah tombol, penanda tab bergeser, kemunculan isi tab, serta umpan balik berhasil. Efek berjalan setelah interaksi atau perubahan keadaan; tidak ada animasi idle berulang. Preferensi reduced motion menonaktifkan gerakan tersebut. Nama dan teks identitas tetap tegak.

Akun yang belum memverifikasi email tetap dapat mengatur profil dan password. Halaman belajar tetap memakai syarat verifikasi. Administrator mempunyai tautan **Buka Studio**, sedangkan student mempunyai **Buka Belajarku**.

## Ketentuan password

- Password saat ini wajib cocok dengan hash yang tersimpan.
- Password baru minimal 12 karakter dan maksimal 72 byte, mengikuti aturan akun yang sudah digunakan saat registrasi/reset. Karakter beraksen atau emoji dapat memakai lebih dari satu byte.
- Password baru harus berbeda dari password saat ini; konfirmasi wajib sama.
- Pemeriksaan dan perubahan dilakukan dalam transaksi dengan penguncian row pengguna.
- Sesudah berhasil, seluruh token Sanctum milik akun dihapus, remember token diperbarui, dan token reset password lama dihapus. Akun pengguna lain tidak ikut berubah.
- Percobaan dibatasi lima kali per akun dan sepuluh kali per IP dalam satu menit. Penolakan memakai HTTP 429 dan `Retry-After`.

Password hanya berada pada state formulir selama halaman terbuka; kode frontend tidak menuliskannya ke `sessionStorage`. Sesi login tetap menggunakan mekanisme Bearer yang sudah ada. Endpoint perubahan tidak mengembalikan password atau token baru dan mengirim header `Cache-Control: no-store`.

Rujukan implementasi: [hashing Laravel](https://laravel.com/docs/12.x/hashing) dan [pencabutan token Sanctum](https://laravel.com/docs/12.x/sanctum#revoking-tokens).

## Saat layanan gagal

- Profil gagal dimuat: tampilkan pesan serta **Coba lagi**; tidak menampilkan formulir dengan data yang belum terambil.
- Nama ditolak: tampilkan kesalahan di isian nama. Kegagalan jaringan mempertahankan draf nama untuk dicoba ulang; tidak diklaim tersimpan.
- Password/konfirmasi ditolak: tampilkan kesalahan pada isian yang sesuai. Password dan token di server tidak diubah jika validasi gagal.
- Terkena batas penggunaan: tombol kirim menunggu sesuai `Retry-After`, tanpa mengirim ulang otomatis.
- Hasil penggantian password tidak terkonfirmasi karena jaringan/5xx: kosongkan isian password, kunci pengiriman ulang, dan sediakan **Masuk ulang**. Jika server sempat menyimpan perubahan sebelum respons terputus, pengguna memakai password baru. Pesan ini tidak mengklaim perubahan berhasil atau gagal.
- Token kedaluwarsa/akun tidak aktif: bersihkan sesi dan arahkan ke login. Respons mutasi yang terlambat diabaikan jika halaman ditutup atau token sesi sudah berbeda.

## Peta file dan kode

| File | Fungsi |
| --- | --- |
| [`frontend/src/profile.jsx`](../frontend/src/profile.jsx) | `Profile` memuat akun dan menangani login/loading/error. `ProfileForms` menyimpan nama, menampilkan metadata akun, memvalidasi password, mengirim perubahan, dan menangani cooldown/hasil yang belum terkonfirmasi. `exitToLogin` menjaga pesan keberhasilan ketika sesi dibersihkan. |
| [`frontend/src/profile.css`](../frontend/src/profile.css) | Kartu akun, tab, panel pengaturan, grid password, indikator ketentuan, formulir, kondisi gagal/sukses, layar kecil, dan tema. |
| [`frontend/src/auth-field.jsx`](../frontend/src/auth-field.jsx) | Komponen isian bersama dengan label, ikon, petunjuk, error ARIA, serta tombol mata password. |
| [`frontend/src/app.jsx`](../frontend/src/app.jsx) | Route `/profile`, ikon navbar, serta shell halaman. Profil memeriksa autentikasinya sendiri agar perubahan password dapat mengarahkan login dengan pesan yang tepat. |
| [`frontend/src/navigation.css`](../frontend/src/navigation.css) | Ikon profil aktif dan penyesuaian ruang navbar pada HP. |
| [`frontend/src/home.css`](../frontend/src/home.css) | Token tema komik juga diterapkan pada `profile-shell`. |
| [`frontend/src/account.jsx`](../frontend/src/account.jsx) | Pesan login setelah perubahan password. Guard verifikasi untuk halaman belajar tetap digunakan. |
| [`frontend/src/session.js`](../frontend/src/session.js) | Zustand `updateUser` untuk nama/metadata terbaru dan `signOut` untuk menghapus sesi. |
| [`backend/app/Http/Controllers/Api/AuthController.php`](../backend/app/Http/Controllers/Api/AuthController.php) | `me` mengambil akun dari token; `updateProfile` hanya menerima field name. |
| [`backend/app/Http/Controllers/Api/PasswordController.php`](../backend/app/Http/Controllers/Api/PasswordController.php) | Method `change`: validasi, penguncian pengguna, pemeriksaan hash, pembaruan password, dan pencabutan token/reset link. |
| [`backend/app/Http/Resources/UserResource.php`](../backend/app/Http/Resources/UserResource.php) | Respons ID, nama, email, role, status, dan boolean verifikasi; tidak menyertakan hash password. |
| [`backend/app/Support/AccountInput.php`](../backend/app/Support/AccountInput.php) | Aturan password bersama dan batas bcrypt. |
| [`backend/app/Providers/AppServiceProvider.php`](../backend/app/Providers/AppServiceProvider.php) | Limiter `password-change`; akun tidak aktif diteruskan ke penolakan guard tanpa menghabiskan limit itu. |
| [`backend/routes/api.php`](../backend/routes/api.php) | Endpoint profil dan route penggantian password terautentikasi. |
| [`backend/tests/Feature/ProfileTest.php`](../backend/tests/Feature/ProfileTest.php) | Kepemilikan profil, perlindungan email/role, validasi, pencabutan sesi/reset link, password berisi spasi, input menyerupai hash, dan throttle. |

`useState` mengelola tab, nilai formulir, pesan, pending, dan cooldown. `useLocation` membaca hash untuk tujuan pengaturan. `useRef` memegang kunci request serta AbortController; `useEffect` memuat/sinkronisasi akun dan membersihkan request/timer. Zustand memperbarui nama lintas halaman; tema tetap memakai Context aplikasi. Tidak ada dependensi npm atau migration tambahan.

## API dan Postman

Semua endpoint membutuhkan Bearer token akun aktif. Verifikasi email tidak diwajibkan untuk pengaturan akun ini.

| Operasi | Endpoint | Body |
| --- | --- | --- |
| Baca akun | `GET /api/v1/auth/me` | — |
| Simpan nama | `PATCH /api/v1/auth/me` | `name` |
| Ganti password | `PUT /api/v1/auth/password` | `current_password`, `password`, `password_confirmation` |

Body contoh untuk request baru **Authentication → Change password while signed in** pada [koleksi Postman](postman/Kekoding.postman_collection.json):

```json
{
  "current_password": "{{password}}",
  "password": "{{new_password}}",
  "password_confirmation": "{{new_password}}"
}
```

Isi variable dengan password milik akun uji, lalu jalankan request tersebut secara terpisah. Setelah HTTP 200, semua token akun tidak berlaku lagi dan skrip Postman menghapus variable student_token. Ganti variable password menjadi nilai password baru sebelum login kembali. Jangan menjalankan penggantian password di tengah skenario yang masih membutuhkan token lama.

## Hasil pemeriksaan lokal

- **22 tes backend / 633 assertions** lulus untuk profil, autentikasi, otorisasi, dan guard backend. Termasuk bukti bahwa token dua perangkat dicabut, reset link lama invalid, pengguna lain tetap aktif, dan validasi gagal tidak mengganti hash.
- Browser Laravel/MySQL nyata lulus untuk membuka lewat navbar, ubah nama/sinkronisasi Zustand/reload, password salah, password berhasil, kedua token lama ditolak, dan login sungguhan memakai password baru.
- Browser dengan respons terkontrol memeriksa kegagalan pemuatan/penyimpanan dan retry, validasi nama/konfirmasi, cooldown tanpa request otomatis, hasil perubahan yang belum terkonfirmasi, akun belum terverifikasi, tampilan administrator, dan sesi kedaluwarsa.
- Lebar 320, 390, 768, 1024, dan 1440 piksel serta mode gelap diperiksa tanpa overflow dokumen/navbar. Semua akun, token, dan data QA sementara dibersihkan.
- Build produksi React lulus; peringatan ukuran bundle utama Vite yang sudah ada masih muncul. Postman memuat kontrak penggantian password baru.
