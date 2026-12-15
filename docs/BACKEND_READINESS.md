# Kekoding — Verifikasi Backend dan Integrasi React

## Penyusun aktivitas — 8 Desember 2026

Studio kini mengelola aktivitas lewat form dan endpoint admin. Migration 45 menambah draft, revisi dan arsip rilis. Publikasi mempertahankan langkah dengan syarat yang sama melalui rantai versi tanpa menghapus progres atau completion lama. Pratinjau memakai grader yang sama tanpa mutasi student; konflik revisi dan hasil tulis yang belum pasti ditangani di UI. [Panduan lengkap](STUDIO_ACTIVITIES.md).

## Latihan di dalam web — 7 Desember 2026

Pembaca lesson menyediakan editor HTML/CSS, tombol Coba di web/Jalankan, pratinjau iframe terisolasi, aset gambar latihan, dan simpan/muat workspace per pengguna dan lesson. Migration `2026_12_07_000042` menambah relasi opsional pada playground tanpa menghapus data lama. Petunjuk 12 lesson HTML dan deskripsi course telah disesuaikan untuk latihan dalam web melalui upgrade yang menjaga naskah hasil suntingan editor.

Browser MySQL lokal lulus untuk hasil HTML/CSS, tautan fragmen, simpan/update pada workspace yang sama, pemulihan kode dari server, serta ukuran 320–1440 piksel dan mode gelap. Pengujian tambahan lulus untuk pembatasan script/frame/refresh/permintaan jaringan, konfirmasi kode yang belum disimpan, retry penyimpanan, dan gambar latihan. Akun QA beserta workspace dibersihkan.

Tes backend terkait: **17 tes / 271 assertions** lulus. Build React berhasil; peringatan ukuran bundle utama Vite masih ada. Rincian API, file, batas HTML/CSS, dan sumber teknis pratinjau tersedia di [LESSON_PLAYGROUND.md](LESSON_PLAYGROUND.md).

## Pembaca lesson — 7 Desember 2026

Pembaca baru memakai kurikulum dan materi nyata dengan sidebar desktop/daftar lipat HP, kode bernomor dan salin, lampiran terautentikasi, navigasi lintas bab, serta penyelesaian yang dapat dibatalkan. Pencatatan visit dipusatkan pada pembaca; antrean request menjaga lesson terakhir tetap sesuai navigasi. Resource enrollment menambahkan `last_lesson_id` dan detail kelas memakainya untuk lanjut belajar.

Browser MySQL lokal lulus untuk join dari URL lesson, visit tanpa duplikasi Strict Mode, completion/undo, progres 8%, clipboard, resume lesson terakhir belum selesai, lintas bab, batas akhir, dan guest gate. Fixture API menguji error/retry, verifikasi, admin, unduhan, clipboard ditolak, keamanan Markdown, dan visit lambat. Lebar 320–1440 piksel serta mode gelap diperiksa. Tes backend terkait: **9 tes / 150 assertions** lulus. Build React lulus dengan peringatan ukuran bundle yang masih ada. Panduan file/API tersedia di [LESSON_READER.md](LESSON_READER.md).

## Detail kelas dan materi HTML — 4 Desember 2026

Kelas pengguna `belajar-html-dari-nol` tersedia dengan 4 bab dan 12 lesson berisi penjelasan, contoh, latihan, pemeriksaan mandiri, dan proyek akhir. Course sample bawaan diarsipkan dengan seluruh rekam belajar tetap disimpan. Detail kelas terhubung ke enrollment, visit, progres, serta lesson pertama yang belum selesai. Panduan berkas, pemasangan, rujukan materi, dan hasil uji terdapat di [HTML_FOUNDATIONS.md](HTML_FOUNDATIONS.md).

Uji terkait backend: 20 tes / 447 assertions lulus, termasuk 3 tes baru seeder dan kurikulum. Uji browser MySQL lokal mencakup enrollment, kunjungan, penyelesaian lesson pertama (8%), dan lanjut ke lesson kedua. Uji respons API simulasi mencakup kegagalan layanan dan retry, verifikasi email, admin, sesi kedaluwarsa, serta review kelas tuntas. Lebar 320–1440 piksel dan mode gelap diperiksa; build lulus dengan peringatan ukuran bundle yang masih ada.

Phase 10 memvalidasi backend Laravel 12, MySQL Community Server 8.4, dan penilai JavaScript QuickJS WebAssembly. Backend siap untuk integrasi React pada alur yang diuji. Pengujian provider AI menggunakan respons Gemini simulasi. Panggilan langsung dengan proyek dan key Gemini yang akan dipakai untuk demo masih perlu diverifikasi.

## Penguatan autentikasi — 3 Desember 2026

- Suite terbaru: **74 tes, 1.450 assertions** lulus pada SQLite in-memory. Pengujian CAPTCHA memakai respons Google simulasi dan pengujian notifikasi memakai mail fake.
- Regresi keamanan meliputi penolakan CAPTCHA, hostname salah, kegagalan layanan, pemakaian ulang token yang ditolak provider, pembatasan email lintas-IP, pemilik tautan, signature berubah/kedaluwarsa, pembatasan akun belum terverifikasi, dan konfigurasi produksi. [AuthHardeningTest.php](../backend/tests/Feature/AuthHardeningTest.php)
- Pengujian browser pada Laravel/MySQL lokal lulus untuk daftar → login → verifikasi → akses belajar → logout. Akun QA dibersihkan setelah pengujian. Pengiriman ke kotak masuk sungguhan belum diuji.
- Simulasi browser CAPTCHA lulus untuk tombol sebelum/sesudah verifikasi, kedaluwarsa, reset saat penolakan, kegagalan script/konfigurasi, login akun belum terverifikasi, dan pesan kirim ulang/tautan kedaluwarsa. Build React lulus; Vite masih memberi peringatan bundle utama melebihi 500 kB.
- Postman menambahkan **Auth security settings**, **Resend verification email**, **Verify account email**, field `captcha_token`, dan variable verifikasi. Smoke Runner memerlukan akun yang sudah diverifikasi dan CAPTCHA nonaktif pada lokal.

Status hosting: domain, penyedia email, serta key reCAPTCHA belum ditentukan. Aktivasi dan pengujian layanan sungguhan menunggu konfigurasi tersebut. CAPTCHA lokal nonaktif secara bawaan dan wajib aktif di produksi. Browser masih menyimpan Bearer token pada `sessionStorage`; migrasi sesi cookie HttpOnly dan peninjauan deployment tetap perlu dilakukan sebelum peluncuran publik. Pemeriksaan konfigurasi tersedia melalui `php artisan app:check-environment --production --database`.

## Integrasi Akun dan Dashboard React — 3 Desember 2026

Pembaruan frontend 3 Desember 2026: browser dengan Laravel/MySQL lokal lulus untuk daftar → login → verifikasi → dashboard kosong → mengikuti course → menandai lesson selesai → progres dashboard berubah → logout → lupa/reset password → login baru. Token lama ditolak setelah reset dan tautan reset ditolak saat digunakan ulang. Akun, enrollment, completion, aktivitas, serta token QA dibersihkan setelah pengujian. Tautan email untuk QA dibuat melalui helper lokal; penerimaan email pada kotak masuk sungguhan tetap belum diuji.

Halaman login, lupa/reset password, dan verifikasi diperbarui mengikuti gaya komik. Data `/dashboard` berasal dari `/api/v1/me/dashboard`; ikon sosial tetap mock. Panduan file dan rute frontend tercantum di [README](../README.md#alur-akun-dan-belajarku-di-react).

## Homepage Setelah Login — 4 Desember 2026

Beranda student di `/` menampilkan sapaan, lanjut belajar, progres, kelas yang diikuti, dan kelas terbaru dari API. Rincian aktivitas tetap berada di **Belajarku** (`/dashboard`). Login dan verifikasi student memakai beranda sebagai tujuan bawaan; logout kembali ke landing page. Rute tujuan sebelum login tetap dihormati, dan admin menggunakan `/studio`.

Browser Laravel/MySQL lokal menguji beranda dengan enrollment serta completion milik akun QA, termasuk tampilan 320, 390, 900, dan 1440 piksel serta mode gelap. Pengujian respons API simulasi mencakup akun baru, belum ada kelas terbit, tombol kelas, retry layanan, admin, email belum terverifikasi, dan token kedaluwarsa. Metadata beranda pribadi memakai `noindex,nofollow`. Akun dan data QA dibersihkan setelah pengujian.

## Stabilitas Homepage — 4 Desember 2026

Pemeriksaan kestabilan homepage pada 4 Desember 2026 memakai respons personal tertunda/simulasi dan metadata kelas dari API lokal. Posisi serta tinggi hero, ringkasan, catatan, slot kelas, bagian kelas terbaru, dan footer tetap pada kondisi loading → selesai untuk akun kosong maupun aktif di 320, 390, 900, dan 1440 piksel. Pengujian juga mencakup pemeliharaan konten selama refresh serta penghapusan konten dan pengalihan login ketika refresh menerima `401`.

## Halaman Kelas React — 4 Desember 2026

Dropdown filter dan pengurutan diseragamkan melalui `class-select.jsx`. Pengujian browser lulus untuk keyboard, pencarian awalan, pembatalan Escape, Tab, klik di luar, satu menu terbuka, gulir 50 pilihan, sentuhan HP, dan batas menu dalam viewport. Pencarian, kombinasi filter, pagination, Back, retry, dan opsi kategori antarhalaman tetap lulus. Mode terang/gelap diperiksa lewat screenshot; build berhasil dengan peringatan ukuran bundle Vite yang masih ada.

Penyempurnaan komposisi: sidebar diganti toolbar filter, kartu katalog mendatar di desktop dan vertikal pada HP, serta footer dan latar memenuhi tinggi halaman. Pengujian data API lokal lulus pada lebar 320, 390, 600, 768, 900, 1024, dan 1440 piksel tanpa overflow; pencarian/filter/pagination tetap lulus setelah perubahan tata letak.

Halaman `/courses` memakai kartu bersama dengan beranda, pencarian, kategori/bahasa/tingkat kesulitan, pengurutan, serta pagination 9 kelas per halaman. Pengujian browser dengan API lokal lulus untuk pencarian kosong/reset, filter HP, 320–1440 piksel, dan mode gelap. Pengujian respons simulasi menguji kombinasi seluruh filter, pagination dan reset page, query berisi karakter khusus, pemulihan lewat Back, retry hasil dan daftar filter, opsi kategori melewati 50 entri, serta halaman di luar jangkauan. Fixture simulasi tidak ditambahkan ke database. Regresi homepage dan kestabilan loading tetap lulus setelah kartu dipakai bersama.

## Hasil Verifikasi Awal Phase 10

| Pemeriksaan | Hasil |
| --- | --- |
| Unit dan feature test | **63 tes, 1.322 assertions** lulus pada SQLite dan MySQL. |
| Postman | Koleksi berisi **220 request** yang mencakup **163 entri rute API dan sitemap**. Folder **UAS Demo Smoke** lulus melalui Newman dengan **19 request dan 25 assertions** pada server HTTP Laravel dan MySQL sementara. |
| Database demo | `DemoShowcaseSeeder` lulus uji pengulangan tanpa duplikasi dan menjaga perubahan pada data yang sudah ada. Data demo terbit tersedia di MySQL lokal. |
| Dependency audit | `composer audit --locked` dan `npm audit --omit=dev` untuk runner melaporkan nol advisori saat diperiksa. |

## Checklist Phase 10

- [x] Unit testing. Validasi respons terstruktur dan kasus uji hasil AI. [AiOutputTest.php](../backend/tests/Unit/AiOutputTest.php)
- [x] Integration testing. Suite lengkap pada dua database dan smoke test HTTP dengan Newman. [Koleksi Postman](postman/Kekoding.postman_collection.json)
- [x] Authentication testing. Registrasi, login, pencabutan token, dan pemulihan password. [AuthenticationTest.php](../backend/tests/Feature/AuthenticationTest.php)
- [x] Authorization testing. Peran, izin, status, dan kepemilikan resource. [AccountAuthorizationTest.php](../backend/tests/Feature/AccountAuthorizationTest.php), [StudentLearningTest.php](../backend/tests/Feature/StudentLearningTest.php)
- [x] CRUD testing. Konten, referensi belajar, dan akun. [LearningContentTest.php](../backend/tests/Feature/LearningContentTest.php), [AdditionalLearningContentTest.php](../backend/tests/Feature/AdditionalLearningContentTest.php), [AdministrationSeoTest.php](../backend/tests/Feature/AdministrationSeoTest.php)
- [x] Database relationship testing. Relasi ORM, constraint foreign key, dan perlindungan histori. [BackendReadinessTest.php](../backend/tests/Feature/BackendReadinessTest.php)
- [x] File upload testing. Tipe dan ukuran file, metadata gambar, izin unduh, dan percobaan ulang penghapusan. [LearningMediaTest.php](../backend/tests/Feature/LearningMediaTest.php)
- [x] AI integration testing. Request terstruktur, respons simulasi, rate limit, penggunaan, dan review draf. [LearningAiTest.php](../backend/tests/Feature/LearningAiTest.php)
- [x] API security testing. Pemeriksaan guard tiap rute privat, token dari hash database, throttling, CORS, isolasi penilai, dan kerahasiaan kasus uji privat. [BackendReadinessTest.php](../backend/tests/Feature/BackendReadinessTest.php), [ApiFoundationTest.php](../backend/tests/Feature/ApiFoundationTest.php), [InteractiveLearningTest.php](../backend/tests/Feature/InteractiveLearningTest.php)
- [x] API documentation. Koleksi, environment lokal, dan kontrak rute. [Postman](postman), [Kontrak backend](BACKEND_PLAN.md#kontrak-rest-api-awal)
- [x] Demo database seeders. Menyediakan course terbit, lesson, kuis, challenge, roadmap, dan referensi yang siap dicoba. [DemoShowcaseSeeder.php](../backend/database/seeders/DemoShowcaseSeeder.php)
- [x] Finalisasi ERD. Diagram dan tabel modul diperbarui dari migration. [ERD](ERD.md)
- [x] Finalisasi README. Setup, konfigurasi, alur demo, dan tautan ke dokumentasi teknis. [README](../README.md)
- [x] Review kesiapan integrasi. Kontrak React dan pemeriksaan deployment tercatat di bawah.

## Kuis Evaluasi per Bab — 7 Desember 2026

Empat bab kelas HTML memiliki masing-masing lima soal. Panel React terhubung ke API penilaian serta riwayat pribadi. Laravel menentukan nilai dan kelulusan 80%, menyimpan snapshot pembahasan, dan menggunakan UUID pengiriman untuk mencegah percobaan ganda saat respons hilang. Metadata kuis terbit tersedia pada kurikulum; kunci tidak dikirim sebelum submit. Penyelesaian kuis tidak mengubah progres bacaan secara otomatis.

Migration dan empat kuis sudah terpasang di MySQL lokal. Suite terkait lulus **20 tes / 396 assertions**. Browser Laravel/MySQL lulus untuk draf, nilai/pembahasan, riwayat/pagination, pengiriman ulang, navigasi, lima lebar layar dan mode gelap; pengujian kegagalan API, keyboard, sesi, serta admin juga lulus. Data QA sementara dibersihkan. Build React berhasil dengan peringatan ukuran bundle yang masih ada. Rincian penggunaan dan peta kode ada di [CHAPTER_QUIZZES.md](CHAPTER_QUIZZES.md).

## Penyusunan Ulang Kelas HTML — 7 Desember 2026

Kurikulum kini terdiri dari empat bab dengan 16 lesson, dimulai dari editor/elemen, teks/tautan/gambar, struktur/data/formulir, lalu proyek/pemeriksaan. Empat materi baru mencakup elemen dan atribut, makna teks dan karakter, jenis isian, serta pengujian keyboard. Empat naskah lama diperbaiki agar petunjuk editor dan proyek mengikuti urutan tersebut.

Upgrade MySQL lokal mempertahankan ID, slug, publikasi, enrollment, completion, kode tersimpan, kuis, dan riwayat. Total progres bertambah menjadi 16; penyelesaian lama tetap tersimpan. **23 tes / 447 assertions** dan pemeriksaan browser 16 lesson/contoh interaktif lulus. Detail urutan, berkas, perintah upgrade, dan batas pemeliharaan suntingan editor terdapat di [HTML_FOUNDATIONS.md](HTML_FOUNDATIONS.md).

## AI Mentor pada Lesson — 7 Desember 2026

Panel React menyediakan pertanyaan materi, ringkasan, penjelasan kode HTML/CSS dari draf editor, dan petunjuk latihan. Endpoint student menambahkan `lesson-question`/`lesson-hint`; penjelasan kode dapat memakai konteks lesson dari server. Semua tugas mengikuti guard, validasi keluaran, throttle, dan log AI yang sudah ada. Kunci Gemini tetap di backend; konteks mentor tidak memuat soal maupun kunci evaluasi.

**33 tes / 527 assertions** lulus; browser dengan respons AI terkontrol memeriksa interaksi, batas kode, lima lebar layar, layar pendek, tema, retry/cooldown, sesi, dan admin. Regresi playground MySQL tetap lulus. Uji provider nyata menemukan model terdaftar dan mendukung generasi, tetapi dua request generasi menerima **503 dari Gemini**; jawaban langsung belum berhasil diverifikasi. Panduan penggunaan, file, kontrak Postman, dan batas pemeriksaan ada di [LESSON_MENTOR.md](LESSON_MENTOR.md).

## Profil dan Penggantian Password — 7 Desember 2026

React menyediakan `/profile`, ikon akun pada navbar, perubahan nama yang tersimpan, metadata email/verifikasi, serta penggantian password. Endpoint baru `PUT /api/v1/auth/password` memerlukan password saat ini, memakai transaksi/penguncian row, dan mencabut semua token serta reset link lama setelah berhasil. Throttle membatasi percobaan; respons sukses memakai no-store. Profil tersedia bagi akun aktif yang belum terverifikasi, sedangkan guard belajar tetap mewajibkan verifikasi.

**22 tes / 633 assertions** serta browser Laravel/MySQL lulus, termasuk nama, password, pencabutan dua token, dan login baru. Kondisi gagal/retry, hasil yang belum terkonfirmasi, cooldown, admin, sesi, lima lebar layar, serta tema gelap diperiksa. Akun QA dibersihkan; build React lulus. Request Postman dan panduan file tersedia di [PROFILE.md](PROFILE.md).

## Kontrak untuk React

| Area | Cara integrasi |
| --- | --- |
| Front Page | Gunakan endpoint katalog publik dan `/api/v1/site-settings`. Ambil metadata detail dari `seo`, dan sajikan sitemap pada origin URL kanonis. |
| Student | Gunakan login Sanctum, kirim Bearer token untuk `/api/v1/me`, dan ambil profil melalui `/api/v1/auth/me`. Submit kunjungan atau penyelesaian lesson melalui endpoint yang sesuai, lalu muat ulang dashboard dan progres. |
| Kekoding Studio | Gunakan izin backend untuk aksi admin. Pisahkan form penyimpanan draf dari publish. Unggah file dengan `multipart/form-data`, dan sertakan token untuk akses file privat. |
| Respons API | Sukses JSON memakai `data`. Daftar berpaginasi juga memberi `links` dan `meta`. Tangani `204` tanpa mencoba membaca JSON. Tampilkan `errors` per field untuk `422`, arahkan login saat `401`, dan ikuti `Retry-After` saat `429`. |
| Status antarmuka | Tampilkan status memuat, hasil kosong, gagal, dan sukses. Tangani `404` saat konten ditarik. Simpan token serta draft kerja di area yang sesuai dengan model keamanan frontend. |
| Markdown dan playground | Render Markdown melalui sanitasi. Jalankan preview playground browser pada iframe yang terisolasi dari origin aplikasi. Penilai backend menjalankan fungsi JavaScript challenge melalui QuickJS. |

## Pemeriksaan Saat Menyiapkan Deployment

- Atur `FRONTEND_URL`, `CORS_ALLOWED_ORIGINS`, `APP_URL`, dan origin kanonis sesuai URL yang dipakai React. Gunakan `backend/public/` sebagai document root.
- Pasang Node.js 24 dan dependensi runner dari lockfile untuk coding challenge. Gunakan cache bersama jika API berjalan pada beberapa instance.
- Uji SMTP pada tujuan yang akan dipakai untuk reset password. Untuk fitur AI demo, jalankan satu request dari folder **AI Integration** dengan key dari proyek Free Tier yang sudah diperiksa di Google AI Studio.
