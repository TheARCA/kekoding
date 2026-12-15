<?php

// Structured content for the visual activity format. No executable grading code is stored in lessons.
$rule = fn (string $tag, string $label, array $conditions = []) => ['tag' => $tag, 'label' => $label, ...$conditions];
$task = function (string $title, string $instruction, string $example, array $rules, string $hint): array {
    return ['type' => 'html', 'title' => $title, 'explanation' => $instruction, 'example' => $example,
        'instructions' => [$instruction, 'Kerjakan di index.html, lalu tekan Jalankan untuk mengamati hasilnya.', 'Gunakan Periksa aktivitas atau Periksa kode. Checklist menunjukkan bagian yang masih perlu diperbaiki.'],
        'rules' => array_map(fn ($rule, $index) => ['id' => 'check-'.($index + 1), ...$rule], $rules, array_keys($rules)),
        'hint' => $hint, 'success' => 'Target langkah ini terpenuhi. Amati hubungan kode dan hasilnya sebelum melanjutkan.',
        'retry' => 'Belum semua target terpenuhi. Perbaiki bagian pada checklist, lalu periksa lagi.'];
};
$make = function (string $topic, string $concept, string $question, string $correct, array $distractors, string $starter, array $practice, array $extend, string $solution): array {
    $answers = [$correct, ...$distractors];
    $rotation = strlen($topic) % 3;
    $answers = [...array_slice($answers, $rotation), ...array_slice($answers, 0, $rotation)];
    $options = array_map(fn ($text, $index) => ['id' => ['a','b','c'][$index], 'text' => $text], $answers, array_keys($answers));
    return ['version' => 'html-course-v1', 'starter_html' => $starter, 'summary' => 'Kamu sudah mempraktikkan '.$topic.'. Simpan latihanmu agar kode dapat dilanjutkan di perangkat lain.',
        'steps' => [
            ['id' => 'understand', 'type' => 'choice', 'title' => 'Pahami konsepnya', 'explanation' => $concept,
                'example' => $practice['example'], 'question' => $question, 'options' => $options,
                'correct_option' => $options[array_search($correct, $answers, true)]['id'],
                'hint' => $concept, 'success' => $correct.' Sekarang coba konsep ini melalui kode.',
                'retry' => 'Belum tepat. Baca lagi penjelasan singkatnya atau buka petunjuk.'],
            ['id' => 'practice', ...$practice], ['id' => 'extend', ...$extend],
        ], '_solution' => $solution];
};

$intro = require __DIR__.'/introduction-activity.php';
$intro['starter_html'] = '<h1>Hello World!</h1>';
$intro['summary'] = 'Kamu sudah mengenali fungsi HTML serta mencoba judul dan paragraf. Simpan latihanmu agar kode dapat dibuka di perangkat lain.';
$intro['_solution'] = '<h1>Profil Saya</h1><p>Aku sedang belajar membuat halaman web.</p>';

return [
    'web-dan-html' => $intro,
    'siapkan-folder-proyek' => $make('editor dan pratinjau',
        'index.html menyimpan markup. Hasil menampilkan pratinjau terakhir saat kamu menekan Jalankan. Simpan latihan menyimpan kode ke akun; menjalankan kode saja belum menyimpannya.',
        'Setelah mengubah kode, bagaimana memperbarui panel Hasil?', 'Tekan Jalankan atau Ctrl+Enter.', ['Tunggu tanpa melakukan apa pun.', 'Ganti nama akun.'],
        '<h1>Hello World!</h1><p>Tulis alasan belajarmu.</p>',
        $task('Ubah catatan belajarmu', 'Ubah h1 menjadi Catatan belajar. Isi paragraf dengan alasanmu belajar, minimal 10 karakter.', '<h1>Judul catatan</h1>', [
            $rule('h1','Judul h1 bertuliskan Catatan belajar.',['text'=>'Catatan belajar']), $rule('p','Ada paragraf alasan belajar, minimal 10 karakter.',['min_length'=>10]),
        ], 'Ubah isi elemen, lalu jalankan ulang. Perubahan di editor belum mengganti hasil sebelumnya.'),
        $task('Tambahkan target belajar', 'Pertahankan judul Catatan belajar, lalu buat dua paragraf: alasan dan target belajarmu. Masing-masing minimal 10 karakter.', '<p>Target belajarku minggu ini.</p>', [
            $rule('h1','Judul Catatan belajar tetap ada.',['text'=>'Catatan belajar']), $rule('p','Ada dua paragraf bermakna, masing-masing minimal 10 karakter.',['min_length'=>10,'min_count'=>2]),
        ], 'Gunakan dua pasang tag p terpisah. Setelah berhasil, tekan Simpan latihan.'),
        '<h1>Catatan belajar</h1><p>Aku ingin membuat halaman web.</p><p>Minggu ini aku belajar HTML.</p>'),
    'elemen-tag-dan-atribut' => $make('elemen, tag, dan atribut',
        'Elemen terdiri dari tag dan isinya. Atribut berada pada tag pembuka untuk memberi informasi tambahan. Pada tautan, href menentukan alamat tujuan. Gambar memakai src dan alt serta tidak mempunyai tag penutup.',
        'Di mana atribut href ditulis?', 'Pada tag pembuka elemen a.', ['Di dalam tag penutup a.', 'Sebagai judul tab browser.'],
        '<a>Portofolioku</a>',
        $task('Berikan tujuan pada tautan', 'Beri elemen a atribut href bernilai https://example.com dan teks tautan yang tidak kosong.', '<a href="alamat-tujuan">Teks tautan</a>', [
            $rule('a','Ada tautan menuju https://example.com dengan teks.',['attributes'=>['href'=>'https://example.com'],'min_length'=>3]),
        ], 'Letakkan href="https://example.com" sebelum tanda > pada tag pembuka a.'),
        $task('Kenali atribut gambar', 'Pertahankan tautan, lalu tambahkan img dengan src gambar/kegiatan.svg dan alt yang menjelaskan gambar.', '<img src="gambar/kegiatan.svg" alt="Deskripsi gambar">', [
            $rule('a','Tautan https://example.com tetap ada.',['attributes'=>['href'=>'https://example.com'],'min_length'=>3]), $rule('img','Gambar latihan memiliki src dan alt yang terisi.',['attributes'=>['src'=>'gambar/kegiatan.svg'],'nonempty_attributes'=>['alt']]),
        ], 'img tidak membutuhkan </img>. Gunakan gambar latihan yang tersedia di editor.'),
        '<a href="https://example.com">Portofolioku</a><img src="gambar/kegiatan.svg" alt="Ilustrasi kegiatan belajar">'),
    'struktur-dokumen' => $make('struktur dokumen HTML',
        'DOCTYPE mengenalkan dokumen HTML. html membungkus head dan body. head berisi metadata seperti title dan charset; body berisi konten yang ditampilkan. title pada iframe tidak mengubah judul tab aplikasi Kekoding.',
        'Di mana metadata seperti title dan meta charset ditempatkan?', 'Di dalam head.', ['Di dalam paragraf p.', 'Di dalam tag penutup body.'],
        "<!doctype html>\n<html lang=\"id\">\n<head><title>Judul dokumen</title></head>\n<body><h1>Hello World!</h1></body>\n</html>",
        $task('Lengkapi kerangka dokumen', 'Pertahankan DOCTYPE, html, head, dan body. Ubah title menjadi Profil belajar saya dan tambahkan meta charset utf-8.', '<meta charset="utf-8">', [
            ['kind'=>'doctype','label'=>'Dokumen diawali DOCTYPE HTML.'], $rule('html','html memiliki lang id.',['attributes'=>['lang'=>'id']]), $rule('head','Ada tag head yang ditulis pada sumber.'), $rule('body','Ada tag body yang ditulis pada sumber.'), $rule('title','title bertuliskan Profil belajar saya.',['text'=>'Profil belajar saya','parent'=>'head']), $rule('meta','Ada meta charset utf-8.',['attributes'=>['charset'=>'utf-8'],'parent'=>'head']),
        ], 'title dan meta berada di head. Tulis charset="utf-8", bukan paragraf biasa.'),
        $task('Siapkan dokumen untuk layar kecil', 'Pertahankan kerangka tadi. Tambahkan meta viewport dengan content width=device-width, initial-scale=1 serta paragraf perkenalan minimal 10 karakter di body.', '<meta name="viewport" content="width=device-width, initial-scale=1">', [
            ['kind'=>'doctype','label'=>'DOCTYPE HTML tetap ada.'], $rule('html','Bahasa dokumen tetap id.',['attributes'=>['lang'=>'id']]), $rule('title','Judul dokumen tetap Profil belajar saya.',['text'=>'Profil belajar saya','parent'=>'head']), $rule('meta','Charset utf-8 tetap ada.',['attributes'=>['charset'=>'utf-8']]), $rule('meta','Metadata viewport sesuai instruksi.',['attributes'=>['name'=>'viewport','content'=>'width=device-width, initial-scale=1'],'parent'=>'head']), $rule('p','Ada paragraf perkenalan minimal 10 karakter.',['parent'=>'body','min_length'=>10]),
        ], 'Tambahkan meta di head, sedangkan paragraf ditulis di body. Setelah aktivitas, evaluasi bab tersedia pada tab Evaluasi.'),
        '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Profil belajar saya</title></head><body><h1>Hello World!</h1><p>Aku sedang belajar membuat halaman.</p></body></html>'),
    'judul-paragraf-daftar' => $make('judul, paragraf, dan daftar',
        'h1 adalah judul utama. h2 menandai bagian di bawahnya; pilih tingkat judul berdasarkan struktur, bukan ukuran tulisan. p untuk paragraf, ul untuk daftar tanpa urutan, dan li untuk setiap butirnya.',
        'Elemen mana yang tepat untuk satu butir daftar di dalam ul?', 'li', ['h1', 'meta'], '<h1>Profil belajar</h1>',
        $task('Susun bagian tentang dirimu', 'Tambahkan h2 bertuliskan Tentang saya dan paragraf perkenalan minimal 10 karakter setelah judul utama.', '<h2>Nama bagian</h2>', [
            $rule('h1','Judul utama terisi.',['min_length'=>3]), $rule('h2','Ada subjudul Tentang saya.',['text'=>'Tentang saya']), $rule('p','Paragraf perkenalan minimal 10 karakter.',['min_length'=>10]),
        ], 'Gunakan h2 setelah h1. Isi kalimat perkenalan dalam p.'),
        $task('Daftarkan target belajarmu', 'Pertahankan bagian Tentang saya. Tambahkan ul yang berisi sedikitnya dua li, masing-masing berisi target belajar.', '<ul><li>Target belajar</li></ul>', [
            $rule('h2','Subjudul Tentang saya tetap ada.',['text'=>'Tentang saya']), $rule('p','Paragraf tetap terisi.',['min_length'=>10]), $rule('ul','Ada daftar ul.'), $rule('li','Ada dua butir langsung di dalam ul.',['parent'=>'ul','min_count'=>2,'min_length'=>3]),
        ], 'Tulis setiap target dalam pasangan li sendiri di dalam ul.'),
        '<h1>Profil belajar</h1><h2>Tentang saya</h2><p>Aku sedang belajar pemrograman web.</p><ul><li>Memahami HTML</li><li>Membuat profil</li></ul>'),
    'makna-teks-dan-karakter' => $make('makna teks dan karakter khusus',
        'strong menandai informasi penting dan em menandai penekanan. Karakter <, >, dan & dapat ditulis sebagai &lt;, &gt;, dan &amp; supaya tampil sebagai teks, bukan markup.',
        'Bagaimana menampilkan tanda < sebagai teks di HTML?', 'Gunakan &lt;.', ['Tulis tag penutup kosong.', 'Gunakan atribut href.'], '<p>Belajar HTML membutuhkan latihan.</p>',
        $task('Berikan makna pada teks', 'Buat paragraf yang memuat strong dan em. Isi masing-masing elemen sedikitnya 3 karakter.', '<p><strong>Penting</strong> dan <em>penekanan</em>.</p>', [
            $rule('p','Ada paragraf terisi.',['min_length'=>10]), $rule('strong','Ada informasi penting dalam strong.',['min_length'=>3]), $rule('em','Ada penekanan dalam em.',['min_length'=>3]),
        ], 'Tempatkan strong dan em pada kata yang perlu diberi makna, bukan hanya untuk tampil tebal atau miring.'),
        $task('Tampilkan contoh tag sebagai teks', 'Pertahankan strong dan em. Tambahkan paragraf yang menampilkan teks literal <h1> & memakai entity HTML.', '<p>&lt;h1&gt; &amp;</p>', [
            $rule('strong','strong tetap terisi.',['min_length'=>3]), $rule('em','em tetap terisi.',['min_length'=>3]), $rule('p','Paragraf menampilkan teks literal <h1> &.',['contains'=>'<h1> &']),
        ], 'Gunakan &lt; untuk <, &gt; untuk >, dan &amp; untuk &. Lihat teks yang tampil pada hasil.'),
        '<p><strong>Penting</strong> untuk <em>berlatih</em>.</p><p>Contoh tag: &lt;h1&gt; &amp;</p>'),
    'tautan-dan-navigasi' => $make('tautan dan navigasi',
        'a membuat tautan dan href menentukan tujuannya. Tujuan dapat berupa URL lengkap atau fragmen seperti #tentang. Fragmen mengacu pada id elemen dalam dokumen yang sama. Tautan jaringan pada preview dinonaktifkan, sedangkan fragmen lokal dapat dicoba.',
        'Tautan href="#tentang" mencari apa?', 'Elemen dengan id tentang pada dokumen yang sama.', ['File gambar bernama tentang.', 'Nama akun pengguna.'], '<h1>Navigasi profil</h1><a>Kunjungi situs</a>',
        $task('Buat tautan yang jelas', 'Berikan tautan tujuan https://example.com dan teks yang menjelaskan tujuannya, minimal 3 karakter.', '<a href="https://example.com">Situs contoh</a>', [
            $rule('a','Ada tautan https://example.com dengan teks.',['attributes'=>['href'=>'https://example.com'],'min_length'=>3]),
        ], 'Isi href pada tag pembuka a. Teks tautan berada sebelum </a>.'),
        $task('Hubungkan ke bagian halaman', 'Pertahankan tautan situs. Tambahkan a dengan href #tentang dan paragraf ber-id tentang, minimal 10 karakter.', '<a href="#tentang">Tentang saya</a>', [
            $rule('a','Tautan situs tetap ada.',['attributes'=>['href'=>'https://example.com'],'min_length'=>3]), $rule('a','Tautan fragmen menuju #tentang terisi.',['attributes'=>['href'=>'#tentang'],'min_length'=>3]), $rule('p','Tujuan fragmen berupa paragraf id tentang yang terisi.',['attributes'=>['id'=>'tentang'],'min_length'=>10]),
        ], 'Tanda # ditulis pada href; nilai id pada paragraf cukup tentang, tanpa #.'),
        '<h1>Navigasi profil</h1><a href="https://example.com">Situs contoh</a><a href="#tentang">Tentang saya</a><p id="tentang">Aku sedang belajar membuat halaman web.</p>'),
    'gambar-dan-alt' => $make('gambar dan teks alternatif',
        'img memakai src untuk sumber gambar dan alt untuk alternatif teks. Alt menjelaskan gambar yang bermakna; gambar dekoratif boleh memiliki alt kosong. Pada latihan ini, gambar kegiatan belajar dianggap bermakna sehingga alt harus terisi.',
        'Untuk gambar bermakna yang gagal dimuat, atribut apa yang memberi alternatif teks?', 'alt', ['href', 'lang'], '<h1>Galeri belajar</h1>',
        $task('Pasang gambar latihan', 'Tambahkan img dengan src gambar/kegiatan.svg dan alt yang mendeskripsikan kegiatan belajar.', '<img src="gambar/kegiatan.svg" alt="Deskripsi kegiatan">', [
            $rule('img','Gambar kegiatan.svg memiliki alt yang terisi.',['attributes'=>['src'=>'gambar/kegiatan.svg'],'nonempty_attributes'=>['alt']]),
        ], 'Gunakan sumber gambar latihan yang tersedia. Alt ditulis di tag pembuka img.'),
        $task('Beri konteks pada galeri', 'Pertahankan gambar dan alt. Tambahkan h2 bertuliskan Galeri kegiatan serta paragraf keterangan minimal 10 karakter.', '<h2>Galeri kegiatan</h2>', [
            $rule('img','Gambar dan alternatif teks tetap ada.',['attributes'=>['src'=>'gambar/kegiatan.svg'],'nonempty_attributes'=>['alt']]), $rule('h2','Ada subjudul Galeri kegiatan.',['text'=>'Galeri kegiatan']), $rule('p','Keterangan gambar minimal 10 karakter.',['min_length'=>10]),
        ], 'Keterangan yang terlihat dapat ditulis sebagai paragraf. Alt tetap dibutuhkan pada gambar.'),
        '<h1>Galeri belajar</h1><h2>Galeri kegiatan</h2><img src="gambar/kegiatan.svg" alt="Ilustrasi kegiatan belajar"><p>Ilustrasi ini menunjukkan kegiatan belajar web.</p>'),
    'struktur-semantik' => $make('struktur semantik halaman',
        'Elemen semantik menjelaskan peran bagian halaman: header untuk pengantar, nav untuk navigasi, main untuk konten utama, section untuk bagian bertopik, dan footer untuk informasi penutup.',
        'Elemen apa yang menandai konten utama halaman?', 'main', ['meta', 'strong'], '<div><h1>Profil belajar</h1></div>',
        $task('Tandai konten utama', 'Buat main yang langsung memuat h1 terisi. Tambahkan section dengan id tentang dan h2 terisi.', '<main><h1>Judul halaman</h1></main>', [
            $rule('main','Ada konten utama main.'), $rule('h1','h1 terisi langsung di dalam main.',['parent'=>'main','min_length'=>3]), $rule('section','Ada section id tentang.',['attributes'=>['id'=>'tentang']]), $rule('h2','Ada subjudul bagian.',['parent'=>'section','min_length'=>3]),
        ], 'Ganti pembungkus konten utama menjadi main. Section sebaiknya memiliki judul yang menerangkan topiknya.'),
        $task('Lengkapi pengantar dan penutup', 'Pertahankan main dan section. Tambahkan header, nav berisi tautan #tentang, serta footer dengan teks minimal 10 karakter.', '<nav><a href="#tentang">Tentang</a></nav>', [
            $rule('main','Konten utama tetap ada.'), $rule('section','Section tentang tetap ada.',['attributes'=>['id'=>'tentang']]), $rule('header','Ada header terisi.',['min_length'=>3]), $rule('a','Nav mempunyai tautan tentang.',['parent'=>'nav','attributes'=>['href'=>'#tentang'],'min_length'=>3]), $rule('footer','Ada footer dengan informasi penutup.',['min_length'=>10]),
        ], 'Nav memuat tautan, sedangkan footer berisi informasi penutup. Setelah aktivitas, coba evaluasi bab pada tab Evaluasi jika tersedia.'),
        '<header>Profil belajar Nara</header><nav><a href="#tentang">Tentang</a></nav><main><h1>Profil belajar</h1><section id="tentang"><h2>Tentang saya</h2><p>Aku belajar HTML.</p></section></main><footer>Catatan belajar milik Nara.</footer>'),
    'tabel-data' => $make('tabel untuk data',
        'Tabel dipakai untuk data yang saling berhubungan dalam baris dan kolom. caption memberi judul tabel, th menandai header, scope menjelaskan cakupannya, tr adalah baris, dan td berisi data. Tabel bukan alat menyusun layout halaman.',
        'Elemen apa yang tepat untuk judul sebuah tabel?', 'caption', ['footer', 'img'], '<table><tr><td>Senin</td><td>HTML</td></tr></table>',
        $task('Beri judul dan header tabel', 'Tambahkan caption Rencana belajar serta dua th dengan scope col: Hari dan Topik.', '<th scope="col">Hari</th>', [
            $rule('caption','Caption tabel bertuliskan Rencana belajar.',['parent'=>'table','text'=>'Rencana belajar']), $rule('th','Ada dua header kolom terisi dengan scope col.',['attributes'=>['scope'=>'col'],'min_count'=>2,'min_length'=>3]),
        ], 'Caption berada di dalam table. Gunakan satu tr untuk baris header dan dua th di dalamnya.'),
        $task('Isi dua baris rencana', 'Pertahankan caption dan header. Buat tbody dengan minimal dua tr, dan isi sedikitnya empat td.', '<tbody><tr><td>Hari</td><td>Topik</td></tr></tbody>', [
            $rule('caption','Caption Rencana belajar tetap ada.',['text'=>'Rencana belajar','parent'=>'table']), $rule('th','Dua header scope col tetap ada.',['attributes'=>['scope'=>'col'],'min_count'=>2,'min_length'=>3]), $rule('tr','Tbody mempunyai sedikitnya dua baris.',['parent'=>'tbody','min_count'=>2]), $rule('td','Ada sedikitnya empat sel data terisi.',['parent'=>'tr','min_count'=>4,'min_length'=>2]),
        ], 'Tiap baris jadwal terdiri dari satu tr dengan dua td. Tempatkan dua baris tersebut dalam tbody.'),
        '<table><caption>Rencana belajar</caption><thead><tr><th scope="col">Hari</th><th scope="col">Topik</th></tr></thead><tbody><tr><td>Senin</td><td>HTML</td></tr><tr><td>Selasa</td><td>Formulir</td></tr></tbody></table>'),
    'jenis-isian-formulir' => $make('jenis isian formulir',
        'Atribut type pada input menentukan jenis kontrol. email untuk alamat email, number untuk angka, dan checkbox untuk pilihan ya/tidak. name memberi nama data, sedangkan id dipakai untuk mengidentifikasi elemen dan menghubungkannya dengan label.',
        'Tipe input apa yang sesuai untuk pilihan ya/tidak?', 'checkbox', ['email', 'number'], '<form><input></form>',
        $task('Pilih tipe isian yang sesuai', 'Di dalam form, buat input type email dengan name email dan input type number dengan name menit.', '<input type="email" name="email">', [
            $rule('form','Ada form.'), $rule('input','Form memiliki input email bernama email.',['parent'=>'form','attributes'=>['type'=>'email','name'=>'email']]), $rule('input','Form memiliki input angka bernama menit.',['parent'=>'form','attributes'=>['type'=>'number','name'=>'menit']]),
        ], 'Type dan name ditulis pada tag pembuka input. Input tidak memiliki tag penutup.'),
        $task('Tambahkan pengingat latihan', 'Pertahankan input email dan angka. Isi value input menit dengan 30, lalu tambahkan checkbox id pengingat, name pengingat, dan label for pengingat yang terisi.', '<input id="pengingat" name="pengingat" type="checkbox">', [
            $rule('input','Input email bernama email tetap ada.',['attributes'=>['type'=>'email','name'=>'email']]), $rule('input','Input menit bertipe number bernilai awal 30.',['attributes'=>['type'=>'number','name'=>'menit','value'=>'30']]), $rule('input','Ada checkbox pengingat.',['attributes'=>['type'=>'checkbox','id'=>'pengingat','name'=>'pengingat']]), $rule('label','Checkbox memiliki label yang cocok.',['attributes'=>['for'=>'pengingat'],'min_length'=>5]),
        ], 'Nilai awal ditulis melalui value="30". Hubungkan label dan checkbox memakai nilai for/id yang sama.'),
        '<form><input type="email" name="email"><input type="number" name="menit" value="30"><input id="pengingat" name="pengingat" type="checkbox"><label for="pengingat">Ingatkan aku berlatih</label></form>'),
    'formulir-dan-label' => $make('formulir dan label',
        'Label yang terlihat membantu pengguna mengenali isian. Nilai for pada label harus cocok dengan id input. Placeholder hanya contoh dan tidak menggantikan label. Preview tidak mengirim formulir ke server; gunakan data latihan.',
        'Bagaimana label dihubungkan ke input?', 'Nilai for pada label sama dengan id input.', ['Teks label harus sama dengan password pengguna.', 'Semua input diberi id yang sama.'], '<form><input id="email" type="email"></form>',
        $task('Hubungkan label dan isian', 'Tambahkan label for email dengan teks Email latihan. Pertahankan input id email, type email, dan tambahkan name email.', '<label for="email">Email latihan</label>', [
            $rule('label','Ada label Email latihan untuk id email.',['attributes'=>['for'=>'email'],'text'=>'Email latihan']), $rule('input','Input email mempunyai id, name, dan type yang sesuai.',['attributes'=>['id'=>'email','name'=>'email','type'=>'email']]),
        ], 'Gunakan id="email" pada input dan for="email" pada label.'),
        $task('Lengkapi tombol formulir', 'Pertahankan pasangan label dan input. Di dalam form, tambahkan button type submit dengan teks Kirim latihan.', '<button type="submit">Kirim latihan</button>', [
            $rule('label','Label email tetap terhubung.',['attributes'=>['for'=>'email'],'text'=>'Email latihan']), $rule('input','Input email tetap lengkap.',['attributes'=>['id'=>'email','name'=>'email','type'=>'email']]), $rule('button','Ada tombol submit Kirim latihan di dalam form.',['parent'=>'form','attributes'=>['type'=>'submit'],'text'=>'Kirim latihan']),
        ], 'Gunakan elemen button, bukan teks yang hanya terlihat seperti tombol. Preview sengaja menonaktifkan pengiriman formulir.'),
        '<form><label for="email">Email latihan</label><input id="email" name="email" type="email"><button type="submit">Kirim latihan</button></form>'),
    'bangun-halaman-profil' => $make('halaman profil',
        'Gabungkan elemen berdasarkan perannya: pengantar di header, navigasi di nav, konten utama di main, bagian perkenalan di section, dan informasi penutup di footer. Tulis isi profil memakai data latihan yang boleh dibagikan.',
        'Mengapa kita memakai elemen semantik saat membangun profil?', 'Untuk menjelaskan peran dan struktur bagian halaman.', ['Agar semua elemen otomatis berwarna sama.', 'Agar tidak membutuhkan teks.'], '<h1>Profil belajar</h1>',
        $task('Bangun bagian perkenalan', 'Buat header dengan h1 terisi. Buat main yang memuat section id tentang dan paragraf perkenalan minimal 20 karakter.', '<main><section id="tentang">Isi perkenalan</section></main>', [
            $rule('h1','Header mempunyai h1 terisi.',['parent'=>'header','min_length'=>3]), $rule('section','Main mempunyai section tentang.',['parent'=>'main','attributes'=>['id'=>'tentang']]), $rule('p','Paragraf perkenalan dalam section minimal 20 karakter.',['parent'=>'section','min_length'=>20]),
        ], 'Susun header dan main sebagai bagian terpisah. Masukkan paragraf di dalam section tentang.'),
        $task('Lengkapi navigasi dan penutup', 'Pertahankan perkenalan. Buat nav berisi tautan #tentang serta footer dengan teks minimal 10 karakter.', '<nav><a href="#tentang">Tentang saya</a></nav>', [
            $rule('h1','Judul profil tetap di header.',['parent'=>'header','min_length'=>3]), $rule('section','Section tentang tetap di main.',['parent'=>'main','attributes'=>['id'=>'tentang']]), $rule('p','Paragraf perkenalan tetap terisi.',['parent'=>'section','min_length'=>20]), $rule('a','Nav berisi tautan #tentang.',['parent'=>'nav','attributes'=>['href'=>'#tentang'],'min_length'=>3]), $rule('footer','Footer memuat informasi penutup.',['min_length'=>10]),
        ], 'Gunakan #tentang pada href, dan tentang pada id. Coba tautan fragmen pada panel Hasil.'),
        '<header><h1>Profil belajar Nara</h1></header><nav><a href="#tentang">Tentang saya</a></nav><main><section id="tentang"><p>Aku belajar HTML untuk membuat halaman web pertamaku.</p></section></main><footer>Catatan belajar milik Nara.</footer>'),
    'uji-halaman-dengan-keyboard' => $make('kontrol yang dapat dicoba dengan keyboard',
        'Tautan, button, dan kontrol formulir native dapat difokuskan dengan keyboard. Tab maju, Shift+Tab mundur, Enter mengaktifkan tautan, dan Space mengaktifkan tombol/checkbox. Setelah menjalankan kode, klik area Hasil lalu coba urutan fokusnya sendiri.',
        'Bagaimana memindahkan fokus ke kontrol sebelumnya?', 'Shift+Tab', ['Ctrl+R', 'Mengubah warna teks.'], '<h1>Latihan keyboard</h1>',
        $task('Gunakan kontrol native', 'Tambahkan button type button bertuliskan Coba serta tautan ke #tujuan. Tambahkan paragraf id tujuan yang terisi minimal 10 karakter.', '<button type="button">Coba</button>', [
            $rule('button','Ada tombol native Coba.',['attributes'=>['type'=>'button'],'text'=>'Coba']), $rule('a','Ada tautan #tujuan terisi.',['attributes'=>['href'=>'#tujuan'],'min_length'=>3]), $rule('p','Ada tujuan fragmen yang terisi.',['attributes'=>['id'=>'tujuan'],'min_length'=>10]),
        ], 'Gunakan button dan a, bukan div yang hanya diberi tulisan. Tombol Coba tidak menjalankan script pada preview.'),
        $task('Coba fokus pada isian', 'Pertahankan tombol dan tautan. Tambahkan label for nama dan input id nama, name nama, type text. Jalankan lalu coba Tab dan Shift+Tab pada Hasil.', '<label for="nama">Nama latihan</label>', [
            $rule('button','Tombol Coba tetap ada.',['attributes'=>['type'=>'button'],'text'=>'Coba']), $rule('a','Tautan #tujuan tetap terisi.',['attributes'=>['href'=>'#tujuan'],'min_length'=>3]), $rule('p','Tujuan fragmen tetap ada.',['attributes'=>['id'=>'tujuan'],'min_length'=>10]), $rule('label','Label untuk nama terisi.',['attributes'=>['for'=>'nama'],'min_length'=>3]), $rule('input','Input teks nama lengkap.',['attributes'=>['id'=>'nama','name'=>'nama','type'=>'text']]),
        ], 'Pemeriksaan otomatis mengecek struktur kontrol. Pengalaman berpindah fokus tetap perlu kamu coba sendiri di Hasil.'),
        '<h1>Latihan keyboard</h1><button type="button">Coba</button><a href="#tujuan">Lihat tujuan</a><p id="tujuan">Aku mencoba navigasi keyboard.</p><label for="nama">Nama latihan</label><input id="nama" name="nama" type="text">'),
    'periksa-perbaiki-html' => $make('pemeriksaan dan perbaikan HTML',
        'Browser dapat memperbaiki sebagian markup secara otomatis. Tampilan yang terlihat benar belum menjamin atribut dan hubungan elemen sudah tepat. Periksa sumber, tujuan tautan, alternatif gambar, serta hubungan label dan input.',
        'Halaman terlihat benar di browser. Apa yang tetap perlu diperiksa?', 'Struktur sumber dan hubungan atribut seperti for/id.', ['Tidak perlu diperiksa lagi.', 'Hanya warna logo aplikasi.'], '<h1>Profil belajar</h1><img src="gambar/kegiatan.svg"><a href="">Kontak</a><label for="salah">Email</label><input id="email" type="email">',
        $task('Perbaiki gambar dan tautan', 'Lengkapi alt pada gambar. Ubah href tautan menjadi #kontak dan tambahkan paragraf id kontak, minimal 10 karakter.', '<img src="gambar/kegiatan.svg" alt="Deskripsi kegiatan">', [
            $rule('img','Gambar latihan mempunyai alternatif teks.',['attributes'=>['src'=>'gambar/kegiatan.svg'],'nonempty_attributes'=>['alt']]), $rule('a','Tautan menuju #kontak mempunyai teks.',['attributes'=>['href'=>'#kontak'],'min_length'=>3]), $rule('p','Ada paragraf kontak yang menjadi tujuan tautan.',['attributes'=>['id'=>'kontak'],'min_length'=>10]),
        ], 'Periksa atribut yang kosong atau belum ada, bukan hanya bentuk yang tampak di Hasil.'),
        $task('Perbaiki hubungan label', 'Pertahankan perbaikan gambar dan tautan. Ubah label menjadi for email, dan pastikan input mempunyai id email, type email, name email.', '<label for="email">Email latihan</label>', [
            $rule('img','Alt gambar tetap terisi.',['attributes'=>['src'=>'gambar/kegiatan.svg'],'nonempty_attributes'=>['alt']]), $rule('a','Tujuan tautan tetap #kontak.',['attributes'=>['href'=>'#kontak'],'min_length'=>3]), $rule('p','Paragraf kontak tetap terisi.',['attributes'=>['id'=>'kontak'],'min_length'=>10]), $rule('label','Label terhubung ke email.',['attributes'=>['for'=>'email'],'min_length'=>3]), $rule('input','Input email mempunyai identitas data.',['attributes'=>['id'=>'email','type'=>'email','name'=>'email']]),
        ], 'Nilai for harus cocok dengan id, sedangkan name memberi nama pada data isian.'),
        '<h1>Profil belajar</h1><img src="gambar/kegiatan.svg" alt="Ilustrasi belajar"><a href="#kontak">Kontak latihan</a><p id="kontak">Gunakan data latihan pada formulir ini.</p><label for="email">Email latihan</label><input id="email" type="email" name="email">'),
    'evaluasi-dan-langkah-lanjut' => $make('proyek akhir pengenalan HTML',
        'Proyek akhir menggabungkan metadata dokumen, struktur semantik, navigasi, konten, dan isian berlabel. Checklist otomatis memeriksa target struktur yang diminta; bacalah isi, coba keyboard, dan periksa halaman sendiri sebelum melanjutkan ke CSS.',
        'Setelah checklist struktur terpenuhi, apa yang masih perlu dilakukan?', 'Mencoba halaman, membaca isi, dan memeriksa navigasi dengan keyboard.', ['Menganggap semua aspek aksesibilitas pasti sempurna.', 'Menghapus semua label formulir.'],
        '<!doctype html><html lang="id"><head><title>Proyekku</title></head><body><main><h1>Profil belajar</h1></main></body></html>',
        $task('Rapikan kerangka proyek akhir', 'Lengkapi DOCTYPE, html lang id, head, body, meta charset utf-8, title terisi minimal 3 karakter, dan main yang memuat h1 terisi.', '<meta charset="utf-8">', [
            ['kind'=>'doctype','label'=>'Dokumen diawali DOCTYPE HTML.'], $rule('html','Bahasa dokumen id.',['attributes'=>['lang'=>'id']]), $rule('head','Tag head ditulis pada sumber.'), $rule('body','Tag body ditulis pada sumber.'), $rule('meta','Ada meta charset utf-8.',['parent'=>'head','attributes'=>['charset'=>'utf-8']]), $rule('title','Judul dokumen terisi di head.',['parent'=>'head','min_length'=>3]), $rule('h1','Main memuat h1 terisi.',['parent'=>'main','min_length'=>3]),
        ], 'Bedakan title pada head dengan h1 di konten. Keduanya mempunyai peran berbeda.'),
        $task('Satukan bagian profil dan kontak', 'Pertahankan kerangka. Di main, buat section id tentang dengan paragraf minimal 20 karakter. Buat nav bertautan #tentang, label for email, dan input id email, name email, type email. Setelah selesai, kerjakan evaluasi bab.', '<section id="tentang"><p>Perkenalan singkatmu.</p></section>', [
            ['kind'=>'doctype','label'=>'DOCTYPE HTML tetap ada.'], $rule('html','Bahasa dokumen tetap id.',['attributes'=>['lang'=>'id']]), $rule('meta','Charset utf-8 tetap ada.',['attributes'=>['charset'=>'utf-8'],'parent'=>'head']), $rule('title','Judul dokumen tetap terisi.',['parent'=>'head','min_length'=>3]), $rule('h1','Main mempunyai judul utama.',['parent'=>'main','min_length'=>3]), $rule('section','Main mempunyai section tentang.',['parent'=>'main','attributes'=>['id'=>'tentang']]), $rule('p','Perkenalan dalam section minimal 20 karakter.',['parent'=>'section','min_length'=>20]), $rule('a','Nav mempunyai tautan tentang.',['parent'=>'nav','attributes'=>['href'=>'#tentang'],'min_length'=>3]), $rule('label','Ada label email terisi.',['attributes'=>['for'=>'email'],'min_length'=>3]), $rule('input','Ada input email ber-id dan name email.',['attributes'=>['id'=>'email','name'=>'email','type'=>'email']]),
        ], 'Bangun sedikit demi sedikit, jalankan, dan baca checklist. Evaluasi bab tersedia melalui tab Evaluasi; pemeriksaan ini tidak menggantikannya.'),
        '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Profil belajar Nara</title></head><body><nav><a href="#tentang">Tentang saya</a></nav><main><h1>Profil belajar Nara</h1><section id="tentang"><p>Aku belajar HTML untuk menyusun halaman web yang bermakna.</p></section></main><form><label for="email">Email latihan</label><input id="email" name="email" type="email"></form></body></html>'),
];
