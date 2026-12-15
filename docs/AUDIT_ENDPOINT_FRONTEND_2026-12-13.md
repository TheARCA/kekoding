# Endpoint backend yang belum digunakan frontend

> Arsip audit sebelum integrasi. Daftar kekurangan di bawah telah ditindaklanjuti pada 13 Desember 2026. Status source terbaru, batas AI, dan hasil pengujian tercatat di [Integrasi modul](INTEGRASI_MODUL_2026-12-13.md). Dokumen ini dipertahankan sebagai dasar pekerjaan, bukan daftar kekurangan saat ini.

Tanggal pemeriksaan: 13 Desember 2026.

Audit statis pada `backend/routes/api.php`, `backend/routes/web.php`, enum tugas AI dan jenis referensi, serta pemanggilan API dan rute antarmuka dalam `frontend/src`. Status ini menggambarkan source lokal saat diperiksa, bukan bukti pemasangan di hosting atau hasil pengamatan trafik produksi. Endpoint tetap dapat dipakai oleh pengujian atau klien API lain.

Semua alamat di bawah memakai awalan `/api/v1` kecuali disebutkan lain. `{id}` menunjukkan parameter rute, bukan teks URL literal.

## 1. Fitur pelajar yang belum memiliki alur UI

### Bantuan AI tambahan

- `POST /me/ai/explain-error`
- `POST /me/ai/code-review`
- `POST /me/ai/challenge-hint`

Frontend AI Mentor sudah menggunakan `lesson-summary`, `lesson-question`, `lesson-hint`, dan `explain-code`. Tiga tugas di atas belum memiliki tombol atau formulir khusus.

### Catatan pribadi

- `POST /me/lessons/{lesson}/notes`
- `GET /me/notes`
- `GET /me/notes/{note}`
- `PATCH /me/notes/{note}`
- `DELETE /me/notes/{note}`

Belum ada editor dan halaman pengelolaan catatan pelajar.

### Pengelolaan bookmark

- `GET /me/bookmarks`
- `PUT /me/bookmarks/courses/{course}`
- `PUT /me/bookmarks/lessons/{lesson}`
- `DELETE /me/bookmarks/{bookmark}`

Dashboard sudah menerima jumlah bookmark melalui statistik dalam respons agregat `/me/dashboard`, tetapi belum ada tombol untuk menambah/menghapus bookmark atau halaman daftar bookmark yang memakai endpoint tersebut.

### Roadmap

- `GET /roadmaps`
- `GET /roadmaps/{roadmapSlug}`
- `GET /me/roadmaps/{roadmap}/progress`
- `PUT /me/roadmaps/{roadmap}/steps/{step}/completion`
- `DELETE /me/roadmaps/{roadmap}/steps/{step}/completion`

Bagian jalur belajar di landing page masih berupa ilustrasi. Belum ada katalog, detail, atau pengelolaan progres roadmap yang memanggil API ini.

### Referensi belajar

- `GET /{referenceType}`
- `GET /{referenceType}/{referenceSlug}`

`referenceType` dapat berupa `resources`, `cheatsheets`, atau `glossary`. Belum ada halaman daftar dan detail untuk ketiga jenis tersebut.

### Tantangan coding terpisah

- `GET /challenges`
- `GET /challenges/{challengeSlug}`
- `POST /me/challenges/{challenge}/submissions`
- `GET /me/coding-submissions`
- `GET /me/coding-submissions/{submission}`

Belum ada katalog tantangan, halaman pengerjaan, atau detail submission. Latihan HTML di lesson memakai endpoint aktivitas lesson yang berbeda dan sudah terhubung. Dashboard menerima ringkasan submission terbaru melalui endpoint agregat.

### Pencarian global

- `GET /search`

Pencarian/filter katalog kelas sudah menggunakan `/courses?...`. Endpoint pencarian lintas modul di atas belum digunakan.

### Pengelolaan playground tersimpan

- `POST /me/playgrounds`
- `GET /me/playgrounds/{playground}`
- `PUT|PATCH /me/playgrounds/{playground}`
- `DELETE /me/playgrounds/{playground}`

`GET /me/playgrounds?lesson_id=...` sudah dipakai untuk membaca workspace lama. Operasi pembuatan, detail per ID, pembaruan, dan penghapusan belum dipanggil UI. Tombol Simpan latihan sebelumnya memang diminta dihapus; bagian ini tidak otomatis perlu diaktifkan lagi. Draft editor saat ini disimpan dalam sessionStorage browser.

## 2. Fitur admin yang belum tersedia di Studio

### Roadmap admin

- `GET|POST /admin/roadmaps`
- `GET|PUT|PATCH|DELETE /admin/roadmaps/{roadmap}`
- `POST /admin/roadmaps/{roadmap}/publish`
- `POST /admin/roadmaps/{roadmap}/unpublish`
- `POST /admin/roadmaps/{roadmap}/steps`
- `PATCH|DELETE /admin/roadmap-steps/{step}`

### Referensi belajar admin

- `GET|POST /admin/{referenceType}`
- `GET|PATCH|DELETE /admin/{referenceType}/{entry}`
- `POST /admin/{referenceType}/{entry}/publish`
- `POST /admin/{referenceType}/{entry}/unpublish`

Jenis referensi mengikuti `resources`, `cheatsheets`, dan `glossary`.

### Tantangan coding admin

- `GET|POST /admin/challenges`
- `GET|PUT|PATCH|DELETE /admin/challenges/{challenge}`
- `POST /admin/challenges/{challenge}/publish`
- `POST /admin/challenges/{challenge}/unpublish`
- `POST /admin/challenges/{challenge}/test-cases`
- `PATCH|DELETE /admin/challenge-test-cases/{testCase}`
- Tugas `challenge` pada `POST /admin/ai/drafts/{task}` belum ditawarkan pada pilihan jenis bantuan AI Studio. Jenis lain seperti lesson, quiz, code-example, lesson-summary, dan seo sudah ditawarkan.

### Pengaturan izin peran

- `GET /admin/roles`
- `PUT /admin/roles/{role}/permissions`

Studio sudah dapat mengganti peran dan status pengguna melalui endpoint akun. Editor daftar permission untuk masing-masing peran belum tersedia.

### Prasyarat kelas

- `PUT /admin/courses/{course}/prerequisites`

Prasyarat yang ada sudah ditampilkan di halaman detail kelas. Editor untuk mengganti relasinya belum tersedia di Studio.

### CRUD contoh kode

- `GET|POST /admin/lessons/{lesson}/code-examples`
- `GET|PUT|PATCH|DELETE /admin/code-examples/{code_example}`

Contoh kode yang ikut pada respons lesson sudah dapat ditampilkan. Pengelolaan entitas contoh kode secara terpisah belum memiliki formulir khusus. Draf AI contoh kode bisa dibuat dan disalin ke editor materi, tetapi itu tidak memanggil endpoint CRUD ini.

### Endpoint admin tambahan

- `POST /admin/users`: belum ada formulir admin untuk membuat akun langsung; registrasi publik sudah memakai endpoint register.
- `GET /admin/publications`: belum digunakan sebagai daftar publikasi gabungan. Tombol terbit/batalkan terbit pada modul yang sudah tersedia memakai endpoint masing-masing.
- `POST /admin/chapters/{chapter}/ai/lesson-drafts`: jalur alternatif yang belum dipanggil; pembuatan draf lesson sudah melalui `POST /admin/ai/drafts/lesson`.

## 3. Tidak dipanggil langsung, tetapi kebutuhannya sudah ditangani

- `GET /me/enrollments`
- `GET /me/history`
- `GET /me/continue-learning`
- `GET /me/statistics`

Frontend memakai `GET /me/dashboard` untuk mengambil data gabungan. Tidak perlu menambah panggilan terpisah hanya untuk memakai semua endpoint; itu dapat menambah permintaan tanpa manfaat bagi pengguna.

- `POST /auth/email/verification-notification`: belum dipakai frontend saat ini. Alur verifikasi publik memakai signed URL dan endpoint tiket status/resend.
- `GET /health`: endpoint pemeriksaan layanan; wajar jika tidak ditampilkan pada UI pengguna.
- Callback OAuth, CSRF cookie, sitemap, robots, dan penyajian berkas tidak boleh dianggap belum tersambung hanya karena tidak muncul sebagai pemanggilan `request()` di React. Sebagiannya dipakai melalui navigasi browser atau infrastruktur.

## 4. Prioritas yang disarankan

1. Jika ingin melengkapi AI Mentor: `explain-error` dan `code-review`.
2. Untuk kebutuhan pelajar sehari-hari: tambah/hapus bookmark dan catatan pribadi.
3. Untuk pengelolaan materi: editor prasyarat kelas serta CRUD contoh kode.
4. Roadmap, referensi belajar, dan tantangan coding merupakan modul lebih besar yang perlu alur admin dan pelajar sekaligus.

Keberadaan endpoint tidak mewajibkan pembuatan seluruh UI. Implementasi sebaiknya mengikuti kebutuhan produk, termasuk keputusan sebelumnya untuk menghapus tombol Simpan latihan.
