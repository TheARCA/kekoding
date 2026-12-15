# Catatan polishing Kekoding

## 12 Desember 2026 — kuis wajib untuk kelulusan

Seluruh kuis terbit kini wajib lulus sebelum penyelesaian lesson dan pembukaan materi berikutnya. Backend memakai nilai tertinggi dibanding ambang Studio. Aktivitas wajib tuntas sebelum API kuis terbuka. Kelulusan seluruh kuis otomatis mencatat completion secara idempoten; percobaan ulang gagal tidak menghilangkan kelulusan. Completion historis yang belum memenuhi kuis tetap tersimpan, tetapi dikeluarkan dari progres efektif, resume, dan akses berurutan. Frontend menampilkan nilai terbaik, mengarahkan akhir materi ke kuis, dan memperbarui akses setelah nilai diterima tanpa reload. Proyek memerlukan kedua kuis. Tes penuh 163/2.954 lulus dan browser QA 320/390/1440 serta tema gelap lulus.

## 12 Desember 2026 — bab Elemen dan Struktur dengan materi asli

Bab aktif dilengkapi menjadi Pengenalan HTML (16 aktivitas), Dokumen dan Navigasi (12), serta Proyek Mini: Jurnal Belajarku (1 aktivitas dengan empat instruksi). Naskah, contoh jurnal, petunjuk, soal dan proyek dibuat untuk Kekoding. Dua kuis masing-masing delapan soal memakai nilai lulus 75%, penyimpanan nilai, pembahasan dan riwayat yang sudah ada. Video serta alamat relatif memakai latihan konsep karena tidak ada aset video atau editor multiberkas. Gambar memakai aset virtual lokal yang sudah didukung pratinjau.

Penyusun Studio mendukung katalog h3–h6, span, br, class, width/height, target dan rel. Proyek memakai rubrik HTML deklaratif serta pemeriksaan instruksi kumulatif yang sama. Kuis tampil pada area baca lebar; editor dan pratinjau disembunyikan selama evaluasi. Tautan kembali memulihkan materi, termasuk jika memilih aktivitas dari sidebar. Instruksi memakai format kode inline yang konsisten. Tidak ada dependensi baru atau pengecualian berdasarkan ID di UI.

Instalasi lokal dilakukan sesudah backup dan mempertahankan empat aktivitas awal beserta progresnya. Enam belas lesson lama tetap draft. Seeder eksplisit dapat dipasang ulang tanpa menimpa suntingan Studio atau menggandakan kuis. Pemasangan memerlukan peninjauan bila ada draft aktivitas atau struktur pilot yang berbeda. Rincian: [kurikulum aktif](HTML_ELEMENTS_CURRICULUM.md).

Validasi: 26 tes backend, 490 assertions; build produksi lulus. Browser menguji semua contoh jawaban, penguncian aktivitas/lesson, petunjuk dan salin, reload progres parsial, dua nilai kuis 100%, empat instruksi proyek, pratinjau, penyelesaian tiga lesson, serta katalog/form Studio. Tampilan 320/390/1440 dan evaluasi tema gelap diperiksa tanpa kesalahan JavaScript. Screenshot ditinjau; akun QA dibersihkan. Tidak mengirim email atau memanggil provider AI. Pemeriksaan ini bukan pengukuran ulang Lighthouse/Core Web Vitals.

## 9 Desember 2026 — petunjuk per nomor instruksi

Petunjuk HTML dipindahkan ke masing-masing instruksi dengan teks dan contoh kode tersendiri melalui instruction_hints. Accordion berikutnya baru tersedia setelah instruksinya terbuka, dapat dibuka sendiri-sendiri, dan tidak mengganti kode editor saat disalin. Petunjuk umum HTML tidak diduplikasi di bagian bawah latihan. Studio menyediakan kolom teks/kode per nomor serta menjaga pasangan instruksi-petunjuk saat menambah atau menghapus instruksi. Definisi lama tanpa metadata tetap memakai petunjuk lama pada instruksi pertama. Pilihan ganda/bacaan mempertahankan petunjuk umum.

Publikasi lokal sesudah backup mempertahankan seluruh progres, termasuk instruksi body parsial. Build, 24 tes backend (310 assertions), dan browser 320/390/1440 terang/gelap lulus. Diuji petunjuk pertama/kedua, penguncian, buka mandiri, salin, reload, perubahan petunjuk lewat Studio, tambah/hapus instruksi dan preview tanpa publikasi QA. Screenshot ditinjau dan akun QA dibersihkan.
## 9 Desember 2026 — struktur dan hubungan elemen

Ditambahkan materi keempat pada lesson Pengenalan HTML: Struktur dan Hubungan Elemen. Naskah asli Kekoding menjelaskan nesting, induk/anak, saudara, turunan dan indentasi. Kode awal menyediakan body, judul, paragraf serta div kosong; satu instruksi meminta paragraf yang diberikan menjadi anak langsung div. Contoh dan instruksi memakai tampilan kode serta salin yang sama. Tag div ditambahkan ke katalog pemeriksaan Studio, sehingga rubrik tetap deklaratif dan bisa disunting lewat form. Materi terkunci sampai latihan body selesai. Tidak ada pengecualian ID/slug pada React.

Publikasi lokal dibuat setelah backup dan mempertahankan progres ketiga aktivitas sebelumnya, termasuk progres parsial instruksi body. Satu lesson tetap terbit dan 16 lesson lama tetap draft. Build serta 23 tes backend (301 assertions) lulus. Browser menguji penguncian, kode awal/reset, kegagalan paragraf di luar div, jawaban benar, salin, pratinjau, draf saat kembali/reload, completion, 320/390/1440 dan tema gelap. Form Studio dan preview diuji tanpa menerbitkan suntingan QA. Screenshot diperiksa; akun QA dibersihkan.

## 9 Desember 2026 — dua instruksi body yang berurutan

Instruksi pertama meminta body dari editor kosong. Instruksi kedua memuat potongan paragraf asli Kekoding beserta salin kode dan catatan; tampil redup/inert sampai instruksi pertama dijalankan dan lulus. Nomor dan centang ditampilkan per instruksi. Progres parsial disimpan di backend, pulih setelah reload dan tidak dapat dipercepat dengan mengirim indeks instruksi dari akun student. Snapshot instruksi selanjutnya harus memenuhi pemeriksaan sebelumnya juga. Penyusun Studio menyediakan kotak Markdown dan pemetaan pemeriksaan per instruksi; pratinjau memakai grader yang sama tanpa menulis progres student.

Migrasi 51 menambah kolom JSON instruction_progress. Publikasi data lokal dibuat setelah backup; dua aktivitas sebelumnya serta riwayat lama dipertahankan. Target body berubah menjadi body lalu paragraf sesuai kode yang diberikan. Build, 23 tes backend (288 assertions), dan browser pada 320/390/1440 dengan tema terang/gelap lulus. Diuji penguncian/salin, jawaban salah, dua pengiriman, progres parsial/reload, completion, suntingan instruksi di Studio dan pratinjau. Screenshot diperiksa; akun QA dibersihkan.

## 9 Desember 2026 — daftar materi pada header dan panel samping

Header ruang belajar menampilkan nama bab dan pemicu daftar materi. Panel samping memakai desain komik, tautan kembali ke kelas, deskripsi/topik kelas dari API, daftar lesson terbit serta aktivitas lesson aktif. Aktivitas selesai diberi centang; aktivitas aktif disorot dan materi yang belum terbuka dikunci. Sesuai arahan terakhir, garis progres, hitungan, garis vertikal daftar dan penyebutan “langkah” di navigasi dihapus. Pemilihan materi memakai fungsi navigasi yang sama dengan footer. Tidak ada daftar materi atau konten baru yang di-hardcode; lesson draft tidak diterbitkan oleh perubahan ini. Durasi dan XP tidak ditampilkan karena belum tersedia sebagai data.

Dialog native mendukung Escape, backdrop, fokus keyboard yang tetap di dalam dialog serta pengembalian fokus ke pemicu. Header memakai slot React portal sehingga tidak menambah toolbar di atas materi. Urutan Tab mengikuti susunan visual. Pada HP, logo dipadatkan menjadi mark agar nama bab dan kontrol akun tetap muat. Buka/tutup panel tidak mengambil ulang API; progres berasal dari hasil aktivitas yang sudah dimuat.

Build frontend dan browser lulus pada 320/390/1440, tema terang/gelap, penguncian akun baru, perpindahan langsung ke langkah, progres 0–3 dan reload, serta penutupan dialog/fokus. Screenshot ditinjau dan akun QA dibersihkan.

## 9 Desember 2026 — warna dan salin contoh kode

Blok kode dalam penjelasan aktivitas dan petunjuk memakai palet gelap yang sama dengan editor, termasuk warna tag, kurung, atribut, string dan komentar. LessonCodeExample merender token sebagai teks React, tanpa menjalankan HTML. Parser HTML/CSS dimuat saat contoh tampil; komponen editor tidak dipasang untuk contoh statis. Setiap blok menyediakan tombol Salin kode, indikator berhasil dan petunjuk salin manual bila clipboard ditolak. Menyalin tidak mengganti isi editor.

Build berhasil. Browser memeriksa warna terhadap editor, teks clipboard kedua contoh body serta petunjuk (normalisasi baris baru Windows), editor tetap kosong, lebar 320/390/1440, mode gelap dan kegagalan clipboard. Tidak ada error JavaScript; screenshot diperiksa dan akun QA dibersihkan.

## 9 Desember 2026 — langkah ketiga body dan editor kosong

Ditambahkan Isi Halaman dengan body pada lesson Pengenalan HTML. Materi asli Kekoding menjelaskan wadah konten, elemen bersarang, contoh body/paragraf dan perbaikan otomatis browser. Dua instruksi meminta body dengan h1 dan paragraf bebas. Pemeriksaan backend meminta body eksplisit, judul minimal dua karakter dan paragraf minimal sepuluh karakter langsung di dalam body. Ini pemeriksaan target DOM, bukan validator seluruh sintaks HTML. Dua langkah sebelumnya mempertahankan progres saat publikasi; 16 lesson lama tetap draft.

Atas arahan pengguna, editor latihan ketiga mulai kosong. Field opsional starter_html per langkah tersedia lewat form Studio dan pratinjau; langkah tanpa override tetap memakai workspace lesson. Draf langkah khusus terpisah agar tidak menimpa latihan pertama, dipulihkan saat reload dan Reset mengikuti kode awal langkah. Penjelasan latihan mendukung Markdown dengan contoh kode gelap tanpa eksekusi HTML mentah.

Verifikasi: 22 tes backend (258 assertions), build frontend dan browser pada 320/390/1440 px. Diuji urutan tiga langkah, editor kosong, draf terpisah, reset ke kosong, kegagalan body yang tidak ditulis, paragraf bebas, pratinjau, reload, mode gelap, completion serta perubahan naskah melalui Studio tanpa menerbitkan suntingan QA. Screenshot diperiksa dan akun sementara dibersihkan.

## 9 Desember 2026 — langkah kedua Anatomi HTML

Lesson Pengenalan HTML kini mempunyai latihan judul dan penjelasan Anatomi HTML. Langkah visual memakai panel materi serta diagram tag pembuka–isi–tag penutup, tanpa editor. Diagram mengikuti desain komik dan dibuat dengan HTML/CSS. Tag, isi diagram, naskah dan instruksi dapat diubah melalui Studio. Konfirmasi baca disimpan ke backend dan mengikuti urutan langkah. Kode latihan tetap tersedia saat kembali ke langkah pertama. Enam belas lesson lama tetap draft; progres latihan pertama dipertahankan saat rilis aktivitas diterbitkan.

Verifikasi: 22 tes backend (242 assertions), build frontend, dan browser lokal pada 320/390/1440 px. Browser menguji penguncian langkah kedua, konfirmasi baca/reload/completion, kembali ke editor, mode gelap dan perubahan diagram melalui pratinjau Studio tanpa menerbitkan perubahan QA. Screenshot diperiksa; tidak ada error JavaScript dan akun QA dibersihkan.

## 9 Desember 2026 — loading lesson terpusat

Skeleton dua kolom dari reader lama dihapus. Loading sesi, lazy import ruang belajar dan permintaan data lesson kini menggunakan komponen PageLoading dengan spinner di tengah area di bawah navbar. Tidak ada teks loading visual atau blok placeholder besar. Label status tetap tersedia untuk pembaca layar dan reduced motion tetap dihormati.

Build dan browser lulus dengan respons API ditahan sementara: hanya satu spinner, posisi benar pada 320/390/1440, tidak ada overflow atau skeleton lama, dan spinner hilang setelah materi siap. Screenshot diperiksa; akun QA dibersihkan.

## 9 Desember 2026 — petunjuk berbentuk accordion

Petunjuk menjadi baris kuning selebar panel materi yang tertutup pada awalnya dan dapat dibuka lewat klik atau keyboard. Isi mengambil hint dan contoh HTML dari data aktivitas; contoh berada di dalam petunjuk, bukan bagian Lihat contoh kode tersendiri. Tombol salin menyalin contoh yang terlihat dan memberi status keberhasilan/kegagalan. Komponen lesson-hint.jsx/css digunakan bersama halaman pelajar dan pratinjau Studio.

Build serta browser lulus untuk buka/tutup, Enter, lebar baris, isi API, salin, mode gelap dan ukuran 320/390/1440. Membuka petunjuk tidak mengirim grading atau mengubah progres. Screenshot desktop/HP diperiksa; akun QA dibersihkan.

## 8 Desember 2026 — reset di sebelah Jalankan

Ikon sisip gambar dan tanya AI pada filebar editor dihapus. Reset dipindahkan ke sebelah Jalankan dan membuka dialog konfirmasi komik. Batal, Escape dan tombol tutup mempertahankan kode. Konfirmasi mengembalikan semua file ke kode awal lesson, memilih HTML dan mengosongkan pratinjau. Progres aktivitas/penyelesaian di backend tetap disimpan; ini reset kode latihan, bukan penghapusan progres belajar. Kode awal juga tersimpan sebagai draf lokal agar hasil reset tidak kembali ke kode lama saat reload.

Build dan browser lulus untuk posisi tombol, penghapusan ikon, pembatalan, konfirmasi, reload, pratinjau kosong dan progres tidak berubah. Dialog diperiksa pada 320/390/1440 px; akun QA sementara dibersihkan.

## 8 Desember 2026 — editor mengikuti kebutuhan lesson

Label shortcut pada tombol Jalankan, tombol Simpan latihan dan keterangan penyimpanan dihapus. Ctrl+Enter tetap berfungsi. Draf lokal per tab tetap dipertahankan saat reload; tidak ada penyimpanan akun baru dari panel ini. Riwayat kode yang sebelumnya tersimpan tidak dihapus.

Lesson HTML hanya membuka index.html; CSS yang tersimpan sebelumnya tidak ikut diterapkan ketika file CSS tidak diaktifkan. Konfigurasi activity.editor_files mengizinkan HTML atau HTML+CSS, divalidasi Laravel dan diterbitkan melalui authoring. Studio menyediakan pilihan Sertakan style.css pada Kode awal dan ringkasan lesson. Untuk lesson tanpa konfigurasi eksplisit, file CSS mengikuti contoh kode atau blok CSS dalam materi. File keyboard dan pratinjau mengikuti pilihan yang sama.

Build berhasil; 20 tes backend/225 assertion lulus. Browser memeriksa HTML saja, tidak ada UI simpan/shortcut, Ctrl+Enter, draf setelah reload, keyboard tidak membuka CSS tersembunyi, CSS dari konfigurasi API dan lebar 320/390/1440. Screenshot editor diperiksa; akun QA sementara dibersihkan.

## 8 Desember 2026 — bilah alamat pratinjau HTML

Panel hasil memakai bilah alamat virtual /index.html, ikon halaman web, muat ulang dan layar penuh. Alamat berupa label baca, tanpa ketergantungan pada localhost atau domain hosting. Muat ulang membuat ulang iframe dari hasil terakhir yang sudah dijalankan; tidak mengambil perubahan editor yang belum dijalankan dan tidak mengulang grading. Layar penuh menggunakan Fullscreen API dengan tombol keluar, ditampilkan saat didukung browser. Navigasi antarfile belum ditambahkan pada tahap satu file ini.

Build dan uji browser lulus untuk alamat, muat ulang sebelum/sesudah Jalankan, grading tetap satu kali, layar penuh/keluar, mode gelap serta lebar 320/390/1440. Screenshot desktop/HP diperiksa; akun QA sementara dibersihkan.

## 8 Desember 2026 — avatar identicon akun

Inisial pada navbar, menu akun dan kartu profil diganti identicon SVG simetris dengan palet komik. Pola dibuat lokal berdasarkan ID akun, sehingga tetap sama setelah reload, pergantian tema atau perubahan nama. Tidak ada layanan avatar eksternal atau permintaan jaringan tambahan. Komponen bersama berada di frontend/src/avatar.jsx dan avatar.css; bingkai serta status verifikasi profil tetap digunakan.

Build frontend berhasil. Browser memeriksa konsistensi di tiga lokasi, perbedaan dua akun, penyimpanan nama, reload, mode terang/gelap serta lebar 320/390/1440. Tidak ada error JavaScript; akun QA sementara dibersihkan.

## 8 Desember 2026 — contoh pertama Pengenalan HTML

Diterbitkan satu lesson baru pada bab Elemen dan Struktur dalam kelas Belajar HTML. Naskah memakai contoh papan pengumuman, peran HTML/CSS/JavaScript dan tugas memberi judul bebas. Satu aturan memeriksa h1 berisi minimal dua karakter; tidak ada jawaban nama tertentu. Enam belas lesson lama tetap draft, termasuk aktivitas serta progresnya. Data disimpan melalui ActivityAuthoring, bukan teks khusus di React. Sumber awal: backend/database/content/html-basics/kekoding-introduction.php.

Pengantar dan satu instruksi tampil bersama; Jalankan menampilkan HTML/CSS dan mengirim snapshot HTML yang sama ke grader. Tombol menunggu progres siap. Selesai/Berikutnya menyimpan completion secara idempoten sebelum berpindah halaman. Petunjuk dan contoh opsional tetap tersedia. Studio menampilkan pengantar dan aktivitas bersama, serta memakai grader yang sama saat Jalankan pratinjau.

## 8 Desember 2026 — kelas Belajar HTML, lesson belum diterbitkan

Atas perubahan arahan pengguna, kelas Pengenalan HTML berganti nama menjadi Belajar HTML (adaptasi Learn HTML). Seluruh 16 lesson lama disimpan sebagai draft; halaman pelajar belum memiliki lesson. Materi akan disusun ulang dengan Codecademy sebagai referensi. Judul SEO dan deskripsi ikut diperbarui; slug tetap untuk menjaga URL. Thumbnail HTML5 tetap digunakan. Backup dibuat sebelum perubahan; materi, enrollment, completion dan catatan aktivitas lama tidak dihapus. Pengerjaan ulang tampilan lesson sebelumnya dihentikan, dan tidak diteruskan pada perubahan ini.

## 8 Desember 2026 — kartu jelajah kelas

Thumbnail diperbesar dan dipusatkan pada panel halftone biru dengan garis komik di sudut. Label bahasa dipindahkan ke metadata di atas judul; judul lebih besar, deskripsi dibatasi lebar bacanya, dan Lihat kelas menjadi ajakan berwarna kuning dengan outline serta shadow. Pada kartu tunggal desktop, ajakan berada di kanan. HP menggunakan susunan vertikal. Seluruh kartu tetap satu tautan; tidak ada tombol interaktif bersarang, dan data tetap berasal dari API.

Efek hover mengangkat kartu, menggerakkan thumbnail sedikit, dan menggeser panah. Preferensi reduced motion menonaktifkan animasi. Verifikasi browser lulus pada lebar 320/390/768/1050/1440, mode gelap, fokus keyboard/Enter, gambar aktual dan katalog. Screenshot diperiksa dan build frontend berhasil.

## 8 Desember 2026 — pengantar HTML sebelum aktivitas dan thumbnail kelas

Lesson pertama dibuka dengan Apa itu HTML?: kepanjangan HTML, fungsi struktur halaman, peran browser, tag judul/paragraf dan tujuan lesson. Tombol Lanjut ke aktivitas baru menampilkan pertanyaan, kemudian praktik. Pengantar dapat dibaca ulang, tanpa mengubah progres. Field introduction divalidasi Laravel, disimpan lewat ActivityAuthoring, dapat diedit di Studio, dan dipratinjau dengan komponen lesson-introduction.jsx yang sama. Tidak ada teks pengantar HTML khusus di komponen React.

Logo HTML5 yang diberikan pengguna menjadi aset frontend/public/images/html5.webp, ditampilkan proporsional sebagai thumbnail pada kartu kelas. Sumber gambar dan deskripsi berasal dari thumbnail_url/thumbnail_alt pada database, dapat diubah lewat Informasi kelas Studio. Migration 000050 menambahkan dua kolom tersebut; scheme selain HTTP/HTTPS atau path aset lokal ditolak. Lima belas lesson draft dan progres lama dipertahankan.

Verifikasi: 18 tes backend dan 197 assertion lulus (publikasi, retensi progres, validasi pengantar/thumbnail, grader). Browser memeriksa pengantar sebelum pertanyaan, tombol lanjut/baca ulang, seluruh aktivitas dan reload, Studio, thumbnail yang berhasil dimuat, serta tampilan HP/desktop. Build frontend berhasil.

## 8 Desember 2026 — satu lesson untuk peninjauan materi

Kelas Pengenalan HTML kini hanya menerbitkan lesson pertama; 15 lesson lain tetap tersimpan sebagai draft. Data aktivitas dan progres lama dipertahankan. Bab kosong dan kuis lesson draft mengikuti penyaringan publikasi API yang sudah tersedia. Backup lokal dibuat sebelum perubahan; saat deploy gunakan database terbaru.

Instruksi pilot dipadatkan melalui penyusun aktivitas: konsep singkat, satu tugas judul, lalu dua instruksi paragraf. Contoh HTML dibuka melalui Lihat contoh kode; nomor langkah ringkas dan tombol pemeriksaan latihan tersedia di editor. Komponen activity-instructions.jsx dipakai halaman belajar dan pratinjau Studio, dengan seluruh teks materi berasal dari data API. Palet editor gelap juga digunakan pada pratinjau Studio.

Verifikasi: build frontend berhasil. Browser menguji satu lesson publik, pemeriksaan jawaban dan HTML, penyelesaian/reload, contoh opsional, lebar 320/390/1440 px, serta perubahan instruksi melalui form Studio yang langsung tampil pada pratinjau tanpa menyimpan perubahan QA. Tidak ada error JavaScript; akun QA sementara dibersihkan. Screenshot desktop dan HP diperiksa.

## 8 Desember 2026 — autocomplete editor

Popup saran kode memakai panel biru gelap dengan outline dan shadow, heading Papernotes, baris monospace yang lebih renggang, badge jenis completion, pilihan aktif bergaris kuning, penanda teks cocok, scrollbar gelap dan petunjuk keyboard. Implementasi terlokalisasi di learning-comic.css. Build berhasil; Chrome memverifikasi pilihan lewat panah/Enter, Escape dan batas popup pada HP. Akun uji sementara dibersihkan.

## 8 Desember 2026 — editor selalu gelap

Sesuai permintaan terbaru, editor HTML/CSS kembali memakai biru gelap #151b2c pada mode terang maupun gelap situs. Tab file, gutter dan syntax memakai palet sebelumnya. Panel comic, tombol dan dukungan HP tetap mengikuti penyelarasan ruang belajar. Tema editor tidak lagi bergantung pada Context tema situs.


## 8 Desember 2026 — login akun uji tanpa OTP

tester@kekoding.test tercantum pada LOCAL_TEST_LOGIN_EMAILS di .env lokal. Setelah password/status/verifikasi diperiksa, akun allowlist .test dapat langsung login pada APP_ENV=local dari loopback. Tidak ada field input untuk melewati OTP, dan produksi/staging tidak memakai pengecualian. Akun uji aktif/terverifikasi dan konfigurasi lokal sudah dicek tanpa mengubah password. Suite backend: 150 tes lulus dengan 2.575 assertions, termasuk login berulang, password salah, akun nonaktif/belum terverifikasi, akun lain, alamat nyata, request non-loopback dan lingkungan produksi. Uji menggunakan notifikasi fake, tanpa pengiriman SMTP.

## 8 Desember 2026 — penyelarasan ruang belajar

Ruang belajar memakai panel kertas dengan garis tinta dan shadow, tab materi kuning, editor biru, hasil merah muda, serta AI ungu. Editor CodeMirror mengikuti tema terang/gelap dengan palet syntax yang sesuai. Tab file, gutter, alat editor, footer, contoh kode, langkah aktivitas dan feedback mengikuti desain comic; Jalankan memakai tombol merah. Kode tetap monospace, UI tetap Papernotes. Fade panel, feedback dan efek tekan menghormati reduced motion.

Perubahan tema menggunakan Compartment tanpa membuat ulang editor. Uji browser membuktikan kode HTML/CSS dan undo/redo tetap ada setelah berpindah file/tema; aktivitas, preview, save/reload, keyboard, resize serta layar 320 sampai 2560 px lulus. HP pendek memakai gulir panel agar editor dan tombol bisa diakses. Peta kode dan hasil uji ada di [ruang belajar](LEARNING_WORKSPACE.md). Akun uji dibersihkan; provider AI tidak dipanggil.

## 8 Desember 2026 — overhaul seluruh beranda setelah login

Beranda kini menjadi ruang belajar dengan susunan panel comic. Masthead menyapa pengguna secara ringkas; panel biru memprioritaskan kelas/lesson yang bisa dilanjutkan atau tombol mencari kelas. Ilustrasi sampul buku dibuat dengan CSS dan Font Awesome. Panel jurnal memuat empat angka backend: kelas diikuti, materi tuntas, kelas selesai dan bookmark. Rak kelas menampilkan progres enrollment, sedangkan jejak belajar menggunakan recent_activity dari endpoint dashboard yang sudah ada. Satu kelas terbaru menggunakan kartu horizontal agar tata letak tidak menyisakan kolom kosong.

Efek: panel masuk bertahap, angka muncul seperti cetakan tinta, reveal ketika scroll, kartu terangkat saat hover, panah bergeser, buku merenggang sedikit saat panel disorot, dan tombol turun saat ditekan. prefers-reduced-motion menonaktifkan gerakan dan menjaga semua konten terlihat. Tombol Perbarui beranda di masthead dihapus sesuai permintaan; tombol Coba lagi pada error tetap tersedia. Label/ilustrasi noninteraktif tidak diberi perilaku tombol. Aksi utama tetap terlihat tanpa scroll pada layar HP yang diuji.

File: frontend/src/member-home.jsx, member-home.css dan pembersihan override lama di links.css. Backend/schema tidak berubah. Uji browser dengan API nyata mencakup akun baru, enrollment/resume, jejak aktivitas, empat angka aktual, aksi katalog/progres/lesson, layar 320/390/768/960/1440, mode terang/gelap, entry/reveal/reduced motion dan pemulihan error. Screenshot diperiksa; build frontend berhasil. Akun pengujian sementara dibersihkan.

## 8 Desember 2026 — panel pembuka beranda pengguna

Panel beranda memakai sapaan berbentuk balon percakapan, judul dengan sapuan penanda kuning dan garis tinta, latar halftone biru serta statistik dalam strip catatan. Kartu langkah berikutnya menyerupai halaman buku: penanda bookmark, garis margin, ikon buku berbentuk panel dan tombol merah. Komposisi dan teks dipadatkan; tidak ada kontrol jendela dekoratif. Judul ajakan akun baru tetap terbaca utuh pada HP.

Sumber data tetap /me/dashboard; jumlah kelas/materi, kelas terakhir, lesson, progress dan rute lanjut belajar berasal dari backend. Teks pengantar menyesuaikan ketersediaan materi yang bisa dilanjutkan. File UI: frontend/src/member-home.jsx dan member-home.css.

Verifikasi: build frontend dan browser lulus untuk akun baru, akun yang mengikuti kelas, jumlah aktual, tautan katalog/progres/lanjut belajar, error yang dapat dicoba ulang, mode terang/gelap, serta lebar 320/390/768/1440 px. Tampilan desktop, HP dan resume diperiksa melalui screenshot. Akun uji sementara dibersihkan.

## 8 Desember 2026 — navbar setelah login

Navbar pengguna kini memakai tautan Beranda/Kelas/Belajarku dengan ikon dan penanda aktif; Studio tampil untuk admin. Pencarian langsung membuka katalog dengan query q yang diproses backend. Menu akun menampilkan inisial/nama, profil, keamanan, ruang belajar dan keluar. Tautan keamanan membuka tab yang tepat, termasuk jika pengguna sedang berada di profil. Mode terang/gelap tetap berupa ikon.

Identitas comic dipertahankan pada navbar: outline tinta, bayangan cetak tegas, sudut panel tidak seragam, avatar kuning, sampul dropdown biru dengan halftone dan font Papernotes. Logo tetap lurus. Hanya tautan aktif mendapat bingkai panel; hover menu lain memakai sapuan warna dan garis tinta.

Header tetap sticky. Pada HP, navigasi dan pencarian dibuka melalui tombol menu. Dropdown akun muat sampai layar 320 px, mendukung Escape, pengembalian fokus dan klik di luar. Ruang belajar mempertahankan header ringkas. Animasi dropdown dan penanda aktif menghormati prefers-reduced-motion.

Peta kode: frontend/src/member-navigation.jsx dan member-navigation.css untuk UI/perilaku, app.jsx untuk integrasi, profile.jsx untuk deep link keamanan; aturan lama header lesson dibatasi pada learning-workspace.css agar tidak menimpa komponen baru.

Verifikasi: build frontend dan browser dengan API nyata lulus untuk pencarian kelas, rute profil/keamanan, status aktif, keyboard, tema, layar 320/390/768/1050/1440, sticky header, ruang belajar dan logout eksplisit. Regresi daftar/verifikasi/login pertama/login OTP/refresh juga lulus. Akun uji sementara dibersihkan; tidak ada pengiriman SMTP.

## 8 Desember 2026 — Studio

- Status akun dan draf AI memakai label Indonesia dengan ikon; label tidak menyerupai tombol.
- Tabel pengguna, log dan AI mempertahankan label kolom di HP. Hasil pencarian kosong menyediakan penjelasan dan jalan kembali.
- Editor akun mengambil data terbaru sesudah penyimpanan; aksi yang belum berubah dinonaktifkan. Penghapusan baru aktif setelah akun ditangguhkan.
- Pengaturan situs dibagi menjadi identitas dan SEO. Tombol simpan mengikuti perubahan; URL canonical boleh kosong sesuai kontrak backend.
- Feedback tekan, fokus keyboard, mode gelap dan animasi pendek mengikuti gaya comic. Animasi baru menghormati prefers-reduced-motion.
- Alamat pengirim email verifikasi/reset pada template produksi: **no-reply@kekoding.my.id**. Host, port dan kredensial SMTP belum dikonfigurasi/dibuktikan melalui pengiriman nyata. Alamat ini tidak otomatis dijadikan alamat bantuan.

Verifikasi: build Vite berhasil; browser memeriksa pencarian kosong, pembaruan nama akun sementara, suspend/reactivate, aksi yang dinonaktifkan, tabel seluler, perubahan formulir, canonical opsional dan empty state AI. Akun permanen dan site settings lokal tidak diubah. Suite browser media/lampiran/kuis juga tetap lulus. Backend tidak berubah dalam batch ini.

## Paket deploy

Arsip kekoding-20261208-ready.zip adalah baseline sebelum polishing ini, sehingga belum berisi perubahan antarmuka dan alamat email di atas. Saat polishing selesai, buat arsip baru dengan deploy/build-release.ps1, lalu lakukan pemeriksaan paket dan pengujian rilis lagi. Hosting belum diubah.


## 8 Desember 2026 — SMTP privat

Alamat pengirim/username no-reply@kekoding.my.id memakai mail.kekoding.my.id:465 dengan SMTPS. Password disimpan hanya di backend/.env yang diabaikan Git. Uji koneksi melalui transport Laravel/Symfony membuktikan verifikasi TLS, autentikasi SMTP 235 dan NOOP 250; tidak ada MAIL FROM, RCPT TO, DATA atau email yang dikirim. Pengiriman/penerimaan inbox belum diuji.

Konfigurasi mail menormalkan MAIL_URL kosong agar tidak menimpa transport SMTP, serta memberi timeout 15 detik. Skrip build rilis berikutnya membawa konfigurasi SMTP ke .env backend privat; template publik tetap tanpa password. ZIP baseline lama tidak diperbarui.


## 8 Desember 2026 — desain email akun

Verifikasi dan reset password kini memakai template HTML comic Kekoding serta text/plain, terhubung ke notifikasi Laravel. Uji rendering dan keamanan tautan dicatat pada [Email akun](EMAIL_TEMPLATES.md). Tersedia preview lokal; tidak ada email yang dikirim dalam pekerjaan desain ini. Template Blade baru disertakan oleh skrip paket rilis berikutnya.


## 8 Desember 2026 — OTP login

Password kini diikuti kode email 6 digit sebelum sesi/token diterbitkan. Cooldown 60 detik, TTL 5 menit, 5 percobaan, 3 pengiriman per challenge dan 10 per jam; kode di-hash, sekali pakai dan terikat browser. Lihat [Login OTP](LOGIN_OTP.md). Migration 48 diterapkan lokal. Uji memakai transport in-memory, tanpa email SMTP. ZIP baseline lama harus dibangun ulang sebelum deploy.


## 8 Desember 2026 — verifikasi sebelum login

Pendaftaran kini langsung membuka halaman verifikasi guest. Signed link email tidak memerlukan login dan mengarahkan ke login; halaman tunggu memeriksa status otomatis. Login pertama akun baru terverifikasi tidak meminta OTP, tepat sekali, lalu login berikutnya memakai OTP. Migration 49 diterapkan lokal. [Alur dan API](REGISTRATION_VERIFICATION.md). Akun yang diminta pengguna dihapus secara terarah dari database lokal setelah pemeriksaan tidak menemukan data belajar.

## 8 Desember 2026 — sesi keluar setelah verifikasi

Memperbaiki dua jalur yang membuat pengguna kembali ke login: halaman verifikasi memanggil logout saat sesi terdeteksi, dan policy no-referrer halaman email membuat Sanctum tidak mengenali permintaan GET API berikutnya. Verifikasi kini mempertahankan sesi aktif; permintaan sesi hanya mengirim origin sebagai Referer, tanpa query signed URL. Endpoint guest verifikasi tidak menyentuh cookie sesi. Metadata pending dibersihkan setelah login dan tujuan navigasi tidak boleh kembali ke halaman autentikasi.

Verifikasi: 145 tes backend (2.540 assertions), build frontend, serta regresi Chrome dengan login pertama, login OTP, tautan email lama di tab lain dan refresh lulus. Uji memakai akun sementara dan email dalam memori; tidak mengirim SMTP.


## 12 Desember 2026 — sesi pengunjung (belum diterapkan di produksi)

Perbaikan bootstrap /auth/session dan favicon siap lokal. 26 tes/170 assertions serta browser cookie/login/tab baru lulus; build produksi lulus. Paket transfer/releases/kekoding-session-fix.zip disimpan beserta README. Pemilik meminta deployment ditunda. Situs produksi belum berubah; audit Best Practices baru belum dijalankan.


## 12 Desember 2026 — login Google (siap pemasangan manual)

OAuth Web client proyek kekoding-login dibuat oleh pemilik; file JSON unduhan telah diperiksa untuk origin dan callback produksi. Implementasi Socialite dengan code/state/PKCE, pengaitan akun terverifikasi secara terbatas, sesi cookie, hasil callback sekali pakai, antarmuka login/daftar dan privasi tersedia. Suite 177 tes/3139 assertions serta regresi preflight 24 tes/254 assertions dan uji browser lokal provider simulasi lulus. Paket privat kekoding-google-login.zip disiapkan; belum diterapkan ke produksi, belum diuji dengan akun Google sungguhan. Perbaikan sesi pengunjung ikut dalam paket ini. Petunjuk: GOOGLE_LOGIN.md.


## 12 Desember 2026 — reCAPTCHA responsif

Widget compact yang tinggi diganti ukuran normal pada area >=304px; compact menjadi fallback pada ruang sempit. Reservasi tinggi 78/144px mengurangi pergeseran layout. Build serta QA browser register/login/forgot-password pada 320/390/1440px dan reset token pada resize/tema lolos. Digabung ke kekoding-google-login-v2.zip; belum diterapkan ke hosting.


## 12 Desember 2026 — tombol Google

Tombol gambar penuh di dalam tombol diganti ikon G resmi plus label Indonesia dalam satu bingkai. Lebar penuh, efek hover/tekan/fokus, status menghubungkan, serta warna light/dark dan reduced motion diperiksa. Build dan browser alur Google simulasi lulus. Paket kekoding-google-login-v3.zip memuat pembaruan ini dan CAPTCHA responsif; belum diterapkan ke produksi.


Pemeriksaan installer Google diperbaiki: favicon.svg yang diperkenalkan paket sesi tertunda boleh belum ada pada deployment awal. Seluruh 7007 entry dibandingkan dengan baseline rilis awal; tidak ditemukan asumsi file wajib hilang lainnya. Pengecekan checksum dan file server yang berubah tetap dipertahankan. Patch kecil kekoding-google-installer-fix.zip berisi apply.php saja; paket v3 lokal juga diperbarui. Belum ada konfirmasi pemasangan produksi berhasil.


## 12 Desember 2026 — tombol Google mengikuti desain comic

Atas arahan pemilik, font Arial tombol diganti Papernotes, outline tinta 2px, sudut tidak seragam, warna paper/ink tema dan efek tekan/hover seperti tombol Kekoding. Ikon G tetap aset resmi tanpa perubahan. Build dan browser login provider simulasi/light-dark lulus. Patch kecil kekoding-google-comic-button.zip memasang style ke shell HTML dengan backup privat; tanpa permintaan aset tambahan, perubahan backend, secret atau migrasi. Belum diterapkan ke hosting.
