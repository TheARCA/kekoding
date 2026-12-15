<?php

// Original Kekoding authoring source. Only the declarative activity reaches the reader.
// Solutions are private fixtures for editorial/automated checks, never learner API fields.
return (static function (): array {
$solutions = [];
$rule = fn (string $id, string $tag, array $fields = []) => ['id'=>$id, 'kind'=>'element', 'tag'=>$tag, ...$fields];
$html = function (string $id, string $title, string $explanation, string $starter, array $tasks, string $solution) use (&$solutions) {
    $solutions[$id] = ['html'=>$solution];
    return ['id'=>$id, 'type'=>'html', 'title'=>$title, 'explanation'=>$explanation, 'starter_html'=>$starter,
        'instructions'=>array_column($tasks, 'text'), 'instruction_hints'=>array_map(fn ($task)=>['text'=>$task['hint'], 'code'=>$task['code']], $tasks),
        'instruction_checks'=>array_map(fn ($task)=>array_column($task['rules'], 'id'), $tasks),
        'rules'=>array_merge(...array_column($tasks, 'rules')),
        'success'=>'Sudah sesuai! Amati hasilnya, lalu lanjutkan saat kamu siap.',
        'retry'=>'Belum sesuai. Cocokkan tag, isi, dan tempat elemen dengan instruksi yang sedang terbuka.'];
};
$task = fn (string $text, string $hint, string $code, array $rules) => compact('text','hint','code','rules');
$choice = function (string $id, string $title, string $explanation, string $question, array $options, int $correct, string $hint, string $success) use (&$solutions) {
    $solutions[$id] = ['option_id'=>'answer-'.($correct+1)];
    return ['id'=>$id,'type'=>'choice','title'=>$title,'explanation'=>$explanation,'question'=>$question,
        'options'=>array_map(fn ($text,$index)=>['id'=>'answer-'.($index+1),'text'=>$text],$options,array_keys($options)),
        'correct_option'=>'answer-'.($correct+1),'hint'=>$hint,'success'=>$success,'retry'=>'Coba baca kembali bagian yang berkaitan dengan pilihanmu, lalu pilih jawaban lain.'];
};
$journal = "<body>\n  <h1>Jurnal Belajarku</h1>\n  <p>Catatan kecil tentang hal yang kupelajari.</p>\n</body>";
$elements = [];
$elements[] = $html('html-headings','Judul HTML', <<<'MD'
Judul membantu pembaca memahami susunan sebuah halaman. Pada jurnal belajar, **Jurnal Belajarku** menjadi judul utama, sedangkan **Catatan Hari Ini** menjadi judul bagian di bawahnya.

HTML menyediakan enam tingkat judul, dari `<h1>` sampai `<h6>`. Gunakan `<h1>` untuk judul utama halaman, `<h2>` untuk bagian utama, dan `<h3>` untuk subbagian di dalamnya. Pilih tingkat berdasarkan hubungan isi, bukan ukuran huruf yang kamu inginkan; tampilan bisa diatur dengan CSS nanti.

```html
<h1>Buku Ide</h1>
<h2>Ide Aplikasi</h2>
<h3>Pengingat Membaca</h3>
<h2>Ide Cerita</h2>
```

Pada contoh itu, Pengingat Membaca merupakan bagian dari Ide Aplikasi. Ide Cerita berada setingkat dengan Ide Aplikasi. Kita gunakan pola serupa untuk jurnalmu.
MD, $journal, [
    $task('Di dalam `<body>`, tambahkan `<h2>` berisi `Catatan Hari Ini`. Pertahankan judul utama, lalu tekan Jalankan.','Judul bagian memakai h2. Letakkan setelah isi yang sudah ada dan sebelum penutup body.','<h2>Catatan Hari Ini</h2>',[$rule('headings-body','body',['label'=>'Ada body yang ditulis eksplisit.']),$rule('headings-main','h1',['parent'=>'body','text'=>'Jurnal Belajarku','label'=>'Judul utama Jurnal Belajarku tetap di dalam body.']),$rule('headings-section','h2',['parent'=>'body','text'=>'Catatan Hari Ini','label'=>'Ada judul bagian Catatan Hari Ini.'])]),
    $task('Di bawah Catatan Hari Ini, tambahkan `<h3>` berisi `Yang Sudah Kupahami`, lalu jalankan kembali.','Subbagian memakai tingkat judul berikutnya, yaitu h3.','<h3>Yang Sudah Kupahami</h3>',[$rule('headings-subsection','h3',['parent'=>'body','text'=>'Yang Sudah Kupahami','label'=>'Ada subjudul Yang Sudah Kupahami di dalam body.'])]),
    $task('Tambahkan bagian baru dengan `<h2>` berisi `Rencana Berikutnya`, lalu jalankan.','Rencana Berikutnya setingkat dengan Catatan Hari Ini, jadi gunakan h2 lagi.','<h2>Rencana Berikutnya</h2>',[$rule('headings-plan','h2',['parent'=>'body','text'=>'Rencana Berikutnya','label'=>'Ada judul bagian Rencana Berikutnya.'])]),
],'<body><h1>Jurnal Belajarku</h1><h2>Catatan Hari Ini</h2><h3>Yang Sudah Kupahami</h3><h2>Rencana Berikutnya</h2></body>');
$elements[] = $html('html-groups','Mengelompokkan Isi', <<<'MD'
Ketika isi bertambah, kita perlu mengelompokkannya. `<div>` adalah wadah umum untuk beberapa elemen. Wadah ini tidak otomatis memberi arti khusus seperti artikel atau navigasi, tetapi membantu kita menyatukan bagian yang berkaitan.

```html
<div>
  <h2>Catatan Membaca</h2>
  <p>Aku selesai membaca satu bab.</p>
</div>
```

Judul dan paragraf pada contoh menjadi anak langsung dari div. Membungkusnya tidak otomatis menambahkan warna atau kotak yang terlihat; perubahan seperti itu merupakan pekerjaan CSS. Nanti, kita juga akan mengenal wadah yang memiliki makna khusus.
MD, "<body>\n  <h1>Jurnal Belajarku</h1>\n  <div>\n\n  </div>\n</body>", [
    $task('Isi `<div>` yang tersedia dengan `<h2>Catatan Membaca</h2>` dan satu `<p>` tentang bacaanmu (minimal 10 karakter). Jalankan kodenya.','Kedua elemen harus berada sebelum penutup div, bukan setelahnya.',"<div>\n  <h2>Catatan Membaca</h2>\n  <p>Aku membaca kisah petualangan hari ini.</p>\n</div>",[$rule('groups-div','div',['parent'=>'body','label'=>'Div berada di dalam body.']),$rule('groups-title','h2',['parent'=>'div','text'=>'Catatan Membaca','label'=>'Judul Catatan Membaca menjadi anak div.']),$rule('groups-copy','p',['parent'=>'div','min_length'=>10,'label'=>'Paragraf minimal 10 karakter menjadi anak div.'])]),
],'<body><div><h2>Catatan Membaca</h2><p>Aku membaca kisah petualangan hari ini.</p></div></body>');
$elements[] = $html('html-attributes','Atribut HTML', <<<'MD'
Tag menjelaskan jenis elemen. **Atribut** memberi informasi tambahan tentang elemen itu dan ditulis pada tag pembuka, biasanya dalam bentuk `nama="nilai"`.

```html
<div id="catatan" class="kartu">
  <p>Catatan hari ini.</p>
</div>
```

`id` memberi identitas unik dalam satu halaman. `class` mengelompokkan elemen dan boleh dipakai berulang. Keduanya tidak otomatis mengubah tampilan; nanti CSS atau tautan dapat memanfaatkannya. Gunakan tanda kutip agar nilai atribut terbaca jelas, dan jangan mengulang ID yang sama pada elemen lain.
MD, "<body>\n  <div>\n    <p>Catatan hari ini.</p>\n  </div>\n</body>",[
    $task('Pada tag pembuka `<div>`, tambahkan `id="catatan"`, lalu jalankan.','Atribut ditulis sebelum tanda > pada tag pembuka, tanpa mengubah tag penutup.','<div id="catatan">',[$rule('attributes-id','div',['attributes'=>['id'=>'catatan'],'label'=>'Div memiliki id catatan.'])]),
    $task('Pada `<div>` yang sama, tambahkan `class="kartu"`. Pertahankan ID-nya, lalu jalankan.','Pisahkan atribut dengan spasi. Keduanya berada dalam satu tag pembuka.','<div id="catatan" class="kartu">',[$rule('attributes-class','div',['attributes'=>['id'=>'catatan','class'=>'kartu'],'label'=>'Div yang ber-ID catatan juga memiliki class kartu.'])]),
],'<body><div id="catatan" class="kartu"><p>Catatan hari ini.</p></div></body>');
$elements[] = $html('html-paragraphs','Paragraf dan Potongan Teks', <<<'MD'
Satu paragraf ditandai dengan `<p>`. Buat paragraf baru ketika gagasannya berganti; menekan Enter di kode saja biasanya tidak membuat paragraf baru pada hasil browser.

Untuk menandai potongan teks di dalam paragraf, kita dapat menggunakan `<span>`. Span merupakan wadah umum di dalam baris dan tidak memberi penekanan khusus dengan sendirinya.

```html
<p>Topik hari ini: <span>HTML</span>.</p>
<p>Besok aku ingin mencoba topik lain.</p>
```

Teks di dalam span tetap menjadi bagian dari paragraf. Tampilan span baru berubah jika diberi aturan CSS. Coba susun dua gagasan terpisah di jurnalmu.
MD, '<body><h1>Jurnal Belajarku</h1></body>',[
    $task('Tambahkan sedikitnya dua `<p>` langsung di dalam body. Isi masing-masing minimal 10 karakter, lalu jalankan.','Gunakan dua pasangan tag p; jangan mengandalkan baris kosong di editor.',"<p>Aku memahami fungsi paragraf.</p>\n<p>Aku ingin mencoba membuat catatan sendiri.</p>",[$rule('paragraphs-two','p',['parent'=>'body','min_length'=>10,'min_count'=>2,'label'=>'Ada dua paragraf berisi minimal 10 karakter di dalam body.'])]),
    $task('Di dalam salah satu paragraf tersebut, tambahkan `<span>HTML</span>`, lalu jalankan.','Span berada di antara pembuka dan penutup p.','<p>Hari ini aku belajar <span>HTML</span>.</p>',[$rule('paragraphs-span','span',['parent'=>'p','text'=>'HTML','label'=>'Potongan teks HTML berada dalam span di dalam paragraf.'])]),
],'<body><p>Hari ini aku belajar <span>HTML</span>.</p><p>Aku ingin membuat catatan sendiri.</p></body>');
$elements[] = $html('html-emphasis','Memberi Penekanan', <<<'MD'
Kadang ada bagian kalimat yang penting atau perlu ditekankan. `<strong>` menandai **kepentingan yang kuat**, sedangkan `<em>` menandai **penekanan saat membaca**. Browser biasanya menampilkannya sebagai huruf tebal dan miring, tetapi maknanya lebih dari sekadar gaya.

```html
<p><strong>Simpan cadangan</strong> sebelum mengubah berkas penting.</p>
<p>Aku ingin memahami, <em>bukan menghafal</em>.</p>
```

Gunakan elemen ini sesuai maksud kalimat. Jika hanya ingin mengganti tampilan tanpa makna penekanan, atur dengan CSS nanti.
MD, '<body><p>Belajar dengan teliti membantu aku memahami HTML.</p></body>',[
    $task('Di dalam paragraf, buat `<strong>` berisi `teliti` dan `<em>` berisi `memahami`. Kata lain boleh kamu sesuaikan. Jalankan hasilnya.','Bungkus kata yang diminta, bukan seluruh paragraf.','<p>Belajar dengan <strong>teliti</strong> membantu aku <em>memahami</em> HTML.</p>',[$rule('emphasis-strong','strong',['parent'=>'p','text'=>'teliti','label'=>'Kata teliti ditandai strong di dalam paragraf.']),$rule('emphasis-em','em',['parent'=>'p','text'=>'memahami','label'=>'Kata memahami ditandai em di dalam paragraf.'])]),
],'<body><p>Belajar dengan <strong>teliti</strong> membantu aku <em>memahami</em> HTML.</p></body>');
$elements[] = $html('html-line-breaks','Pergantian Baris', <<<'MD'
Alamat, lirik pendek, atau baris puisi terkadang membutuhkan pergantian baris tanpa memulai paragraf baru. Gunakan `<br>` untuk keperluan itu.

```html
<p>Ruang Belajar Kekoding<br>Jalan Imajinasi 12</p>
```

Br termasuk **elemen kosong (void element)**: tidak memiliki isi dan tidak memakai tag penutup `</br>`. Jangan memakai banyak br untuk mengatur jarak antarkomponen; jarak tampilan diatur dengan CSS. Untuk dua gagasan yang berbeda, tetap gunakan dua paragraf.
MD, '<body><p>Catatan pagiCatatan sore</p></body>',[
    $task('Sisipkan `<br>` di dalam `<p>` yang tersedia untuk memisahkan Catatan pagi dan Catatan sore, lalu jalankan.','Letakkan br di antara kedua frasa.','<p>Catatan pagi<br>Catatan sore</p>',[$rule('breaks-br','br',['parent'=>'p','label'=>'Ada br di dalam paragraf.']),$rule('breaks-copy','p',['contains'=>'Catatan','label'=>'Paragraf catatan tetap tersedia.'])]),
],'<body><p>Catatan pagi<br>Catatan sore</p></body>');
$elements[] = $html('html-unordered-list','Daftar Tanpa Urutan', <<<'MD'
Daftar memudahkan pembaca memindai beberapa hal yang berkaitan. Jika urutannya tidak penting, seperti alat belajar atau topik favorit, gunakan `<ul>` (**unordered list**). Setiap butir ditulis dengan `<li>`.

```html
<ul>
  <li>Buku catatan</li>
  <li>Laptop</li>
</ul>
```

Li berada di dalam ul, bukan menjadi paragraf terpisah. Simbol butir muncul dari browser, jadi tidak perlu mengetik tanda minus sendiri. Kita pakai daftar untuk mencatat perlengkapan belajar.
MD, '<body><h1>Perlengkapan Belajarku</h1></body>',[
    $task('Tambahkan `<ul>` di dalam body dengan sedikitnya tiga `<li>`. Isi setiap butir dengan nama perlengkapan (minimal 2 karakter), lalu jalankan.','Buka ul sekali, tulis tiga pasangan li, lalu tutup ul.',"<ul>\n  <li>Buku</li>\n  <li>Laptop</li>\n  <li>Pensil</li>\n</ul>",[$rule('unordered-wrapper','ul',['parent'=>'body','label'=>'Daftar ul berada di dalam body.']),$rule('unordered-items','li',['parent'=>'ul','min_count'=>3,'min_length'=>2,'label'=>'Ada tiga butir berisi teks dalam ul.'])]),
],'<body><ul><li>Buku</li><li>Laptop</li><li>Pensil</li></ul></body>');
$elements[] = $html('html-ordered-list','Daftar Berurutan', <<<'MD'
Untuk resep, peringkat, atau urutan kegiatan, urutan butir mempunyai arti. Gunakan `<ol>` (**ordered list**) dengan `<li>` di dalamnya. Browser akan memberi nomor secara otomatis.

```html
<ol>
  <li>Baca instruksi.</li>
  <li>Coba tulis kode.</li>
  <li>Periksa hasilnya.</li>
</ol>
```

Perbedaannya dengan ul terletak pada makna urutan, bukan sekadar pilihan bentuk simbol. Jika butir ditukar dan maknanya berubah, ol biasanya lebih sesuai. Sekarang tulis rutinitas belajarmu.
MD, '<body><h1>Rutinitas Belajarku</h1></body>',[
    $task('Buat `<ol>` langsung di dalam body dengan sedikitnya tiga `<li>` berisi kegiatan belajar (masing-masing minimal 3 karakter). Jalankan kodenya.','Kamu tidak perlu menulis angka pada teks butir.',"<ol>\n  <li>Siapkan catatan.</li>\n  <li>Latihan HTML.</li>\n  <li>Tinjau hasilnya.</li>\n</ol>",[$rule('ordered-wrapper','ol',['parent'=>'body','label'=>'Daftar ol berada di dalam body.']),$rule('ordered-items','li',['parent'=>'ol','min_count'=>3,'min_length'=>3,'label'=>'Ada tiga butir berisi teks dalam ol.'])]),
],'<body><ol><li>Siapkan catatan.</li><li>Latihan HTML.</li><li>Tinjau hasilnya.</li></ol></body>');
$elements[] = $html('html-images','Menambahkan Gambar', <<<'MD'
Elemen `<img>` menyisipkan gambar. Atribut `src` menunjuk berkasnya, sedangkan `alt` menyediakan pengganti teks jika gambar tidak dapat dilihat. Img tidak memiliki tag penutup.

```html
<img src="gambar/kegiatan.svg" alt="Ilustrasi laptop di meja belajar" width="640" height="480">
```

Ukuran width dan height membantu browser menyiapkan ruang dengan perbandingan yang tepat. Untuk latihan ini, berkas contoh `gambar/kegiatan.svg` sudah tersedia di pratinjau. Aset latihan tersebut berupa ilustrasi sederhana; kamu tidak perlu mengunggah gambar.
MD, '<body><h1>Meja Belajarku</h1></body>',[
    $task('Tambahkan `<img>` dengan `src="gambar/kegiatan.svg"` dan `alt="Ilustrasi laptop di meja belajar"`, lalu jalankan.','Kedua atribut berada pada satu tag img. Tidak perlu menulis penutup img.','<img src="gambar/kegiatan.svg" alt="Ilustrasi laptop di meja belajar">',[$rule('images-source','img',['parent'=>'body','attributes'=>['src'=>'gambar/kegiatan.svg','alt'=>'Ilustrasi laptop di meja belajar'],'label'=>'Gambar contoh dan teks alternatifnya tersedia di body.'])]),
    $task('Pada gambar yang sama, tambahkan `width="640"` dan `height="480"`, lalu jalankan kembali.','Angka menyatakan dimensi bawaan gambar dalam piksel; tulis tanpa satuan px.','<img src="gambar/kegiatan.svg" alt="Ilustrasi laptop di meja belajar" width="640" height="480">',[$rule('images-dimensions','img',['attributes'=>['src'=>'gambar/kegiatan.svg','alt'=>'Ilustrasi laptop di meja belajar','width'=>'640','height'=>'480'],'label'=>'Gambar memiliki dimensi 640 × 480 serta alt yang sesuai.'])]),
],'<body><img src="gambar/kegiatan.svg" alt="Ilustrasi laptop di meja belajar" width="640" height="480"></body>');
$elements[] = $choice('html-image-alternatives','Teks Alternatif Gambar', <<<'MD'
Alt ditulis berdasarkan **fungsi gambar dalam konteks halaman**, bukan sekadar nama berkas. Untuk ilustrasi meja belajar, teks singkat yang menjelaskan isi gambar bisa cukup. Untuk grafik hasil belajar, informasi pentingnya perlu dijelaskan juga.

Jika gambar hanya hiasan dan tidak membawa informasi, gunakan `alt=""` agar teknologi bantu dapat melewatinya. Menghapus atribut alt bukan cara yang sama. Hindari awalan berulang seperti “gambar dari” ketika tidak dibutuhkan.

Bayangkan jurnalmu memuat grafik yang menunjukkan jumlah buku yang selesai dibaca setiap bulan.
MD,'Pilihan mana paling membantu pembaca yang tidak dapat melihat grafik itu?',[
    'Menggunakan nama berkas grafik-final-v2.png sebagai alt.',
    'Memberi alt singkat tentang grafik dan menuliskan jumlah buku per bulan sebagai teks di dekatnya.',
    'Selalu memberi alt kosong karena semua grafik adalah hiasan.',
],1,'Pembaca perlu mendapatkan informasi grafik, bukan nama berkasnya.','Tepat. Alt memberi konteks singkat; rincian data kompleks tetap perlu tersedia sebagai teks.');
$elements[] = $choice('html-video','Video dan Alternatif Teks', <<<'MD'
HTML juga memiliki `<video>`. Atribut `controls` menampilkan tombol pemutar. Sumber dapat ditulis dengan `<source>`, sedangkan `<track>` dapat menyediakan takarir. Video memiliki tag penutup.

```html
<video controls preload="metadata">
  <source src="media/catatan.mp4" type="video/mp4">
  <track kind="captions" src="media/catatan-id.vtt" srclang="id" label="Indonesia" default>
  Browsermu tidak mendukung video HTML.
</video>
<p>Ringkasan: cara menyiapkan ruang belajar yang nyaman.</p>
```

Pemutaran membutuhkan berkas media yang benar-benar tersedia. Contoh ini menjelaskan susunan kode; kita tidak menyediakan video untuk diputar di latihan ini. Takarir membantu mengikuti suara, dan transkrip memberi alternatif isi dalam bentuk teks. Hindari memaksa video bersuara diputar otomatis.
MD,'Untuk video berisi penjelasan lisan, tambahan mana yang paling membantu akses terhadap isinya?',[
    'Putar otomatis dan sembunyikan tombol pemutar.',
    'Ganti nama berkas menjadi video-penting.mp4.',
    'Sediakan kontrol pemutar, takarir yang sesuai, dan transkrip atau alternatif teks yang relevan.',
],2,'Pikirkan pembaca yang tidak dapat mendengar audio atau tidak dapat memutar video.','Benar. Kontrol memberi kendali pada pengguna, sedangkan takarir dan alternatif teks membantu mengakses isi.');
$elements[] = $choice('html-elements-review','Tinjauan Elemen HTML', <<<'MD'
Sekarang kamu sudah mengenal judul, paragraf, wadah, atribut, penekanan, daftar, dan media. Pertanyaan utama saat menyusun HTML adalah **“bagian ini berarti apa?”**

- Judul menandai susunan topik.
- Paragraf menyatukan sebuah gagasan.
- Daftar menyatakan hubungan antarbutir.
- Atribut memberi informasi tambahan.
- Media memerlukan alternatif yang sesuai.

Jurnalmu akan memiliki bagian Target Belajar. Tiga targetnya boleh dilakukan dalam urutan apa pun.
MD,'Susunan mana paling sesuai untuk bagian Target Belajar?',[
    'H2 untuk nama bagian, lalu ul dengan tiga li untuk targetnya.',
    'Tiga br untuk membuat jarak, lalu satu paragraf berisi angka manual.',
    'H1 untuk setiap target agar semuanya tampak besar.',
],0,'Bagian halaman membutuhkan judul, sedangkan kumpulan target tanpa urutan membutuhkan daftar yang sesuai.','Tepat. Pilihan elemen mengikuti makna isi. Berikutnya, kita susun kerangka dokumen dan navigasinya.');

$document = [];
$skeleton = "<!doctype html>\n<html lang=\"id\">\n  <head>\n    <meta charset=\"utf-8\">\n    <title>Jurnal Belajarku</title>\n  </head>\n  <body>\n    <h1>Jurnal Belajarku</h1>\n  </body>\n</html>";
$document[] = $html('document-skeleton','Kerangka Dokumen', <<<'MD'
Potongan HTML bisa ditampilkan browser, tetapi dokumen lengkap membantu kita memisahkan pengaturan halaman dari isinya.

```html
<!doctype html>
<html>
  <head>
    <title>Buku Ide</title>
  </head>
  <body>
    <h1>Buku Ide</h1>
  </body>
</html>
```

`<!doctype html>` adalah deklarasi tipe dokumen HTML modern, bukan elemen yang perlu ditutup. `<html>` membungkus dokumen. `<head>` menampung metadata, sedangkan `<body>` menampung isi halaman. Browser dapat memperbaiki sebagian struktur yang hilang; kita tetap menuliskannya dengan jelas.
MD,'',[
    $task('Dari editor kosong, tulis `<!doctype html>` di awal, lalu pasangan `<html>` yang berisi `<head>` dan `<body>`. Jalankan kodenya.','Head dan body berada sejajar di dalam html. Doctype ditulis sebelum html.',"<!doctype html>\n<html>\n  <head>\n  </head>\n  <body>\n  </body>\n</html>",[['id'=>'document-doctype','kind'=>'doctype','label'=>'Dokumen dimulai dengan doctype HTML.'],$rule('document-html','html',['label'=>'Tag html ditulis eksplisit.']),$rule('document-head','head',['parent'=>'html','label'=>'Head ditulis di dalam html.']),$rule('document-body','body',['parent'=>'html','label'=>'Body ditulis di dalam html.'])]),
], '<!doctype html><html><head></head><body></body></html>');
$document[] = $html('document-language','Bahasa dan Pengodean', <<<'MD'
Dokumen perlu menjelaskan bahasa utamanya. Atribut `lang="id"` pada html menyatakan bahwa isi utamanya berbahasa Indonesia. Informasi ini membantu teknologi bantu memilih pelafalan yang sesuai.

```html
<html lang="id">
  <head>
    <meta charset="utf-8">
  </head>
  <body></body>
</html>
```

Meta charset menetapkan pengodean karakter. UTF-8 mendukung beragam karakter, termasuk tanda baca dan aksara dari banyak bahasa. Tempatkan deklarasi charset di awal head. Meta merupakan elemen kosong, sehingga tidak memakai penutup.
MD,'<!doctype html><html><head></head><body><h1>Jurnal Belajarku</h1></body></html>',[
    $task('Tambahkan `lang="id"` pada tag pembuka `<html>`, lalu jalankan.','Atribut bahasa berada pada html, bukan pada doctype.','<html lang="id">',[$rule('language-id','html',['attributes'=>['lang'=>'id'],'label'=>'Bahasa dokumen adalah Indonesia.'])]),
    $task('Di dalam `<head>`, tambahkan `<meta charset="utf-8">`, lalu jalankan kembali.','Meta charset tidak ditulis dalam body.','<head><meta charset="utf-8"></head>',[$rule('language-charset','meta',['parent'=>'head','attributes'=>['charset'=>'utf-8'],'label'=>'Head memiliki deklarasi charset UTF-8.'])]),
],$skeleton);
$document[] = $html('document-title','Judul Tab dan Isi Halaman', <<<'MD'
Judul pada tab browser berbeda dari judul yang dibaca di isi halaman. `<title>` berada di head dan memberi nama dokumen; `<h1>` berada di body dan menjadi judul utama isi.

```html
<head>
  <title>Catatan Membaca | Jurnal Nara</title>
</head>
<body>
  <h1>Catatan Membaca</h1>
</body>
```

Nama title dapat dipakai browser pada tab atau bookmark. H1 tidak menggantikan fungsi title. Dalam pratinjau tertanam ini, perubahan title tidak mengganti tab aplikasi Kekoding; kita memeriksa struktur dokumennya.
MD,'<!doctype html><html lang="id"><head><meta charset="utf-8"></head><body></body></html>',[
    $task('Di dalam `<head>`, buat `<title>` berisi `Jurnal Belajarku | Kekoding`, lalu jalankan.','Title merupakan anak head.','<title>Jurnal Belajarku | Kekoding</title>',[$rule('title-tab','title',['parent'=>'head','text'=>'Jurnal Belajarku | Kekoding','label'=>'Head memiliki title Jurnal Belajarku | Kekoding.'])]),
    $task('Di dalam `<body>`, buat `<h1>` berisi `Jurnal Belajarku`, lalu jalankan kembali.','Isi h1 terlihat pada halaman; letakkan di body.','<h1>Jurnal Belajarku</h1>',[$rule('title-page','h1',['parent'=>'body','text'=>'Jurnal Belajarku','label'=>'Body memiliki judul utama Jurnal Belajarku.'])]),
],str_replace('<title>Jurnal Belajarku</title>','<title>Jurnal Belajarku | Kekoding</title>',$skeleton));
$document[] = $choice('document-viewport','Halaman pada Perangkat Kecil', <<<'MD'
Halaman dapat dibuka melalui ponsel maupun komputer. Metadata viewport memberi tahu browser seluler agar menggunakan lebar perangkat sebagai acuan tampilan.

```html
<meta name="viewport" content="width=device-width, initial-scale=1">
```

Tag ini berada di head. Ia membantu dasar tampilan pada perangkat kecil, tetapi tidak otomatis membuat semua gambar, tabel, atau tata letak menjadi responsif. Lebar komponen dan aturan CSS tetap perlu dirancang dengan baik.
MD,'Apa fungsi metadata viewport pada contoh?',[
    'Mengubah semua isi menjadi aplikasi ponsel secara otomatis.',
    'Membantu browser seluler memakai lebar perangkat dan skala awal yang sesuai.',
    'Menggantikan kebutuhan menulis body.',
],1,'Viewport mengatur acuan area tampilan, bukan seluruh desain halaman.','Benar. Metadata ini membantu dasar tampilan seluler; tata letaknya tetap perlu diperhatikan.');
$document[] = $html('document-links','Tautan ke Sumber Belajar', <<<'MD'
Hypertext menghubungkan satu informasi dengan informasi lain. Elemen `<a>` membuat tautan, sedangkan `href` menyatakan tujuannya.

```html
<a href="https://developer.mozilla.org/">Baca dokumentasi web di MDN</a>
```

URL lengkap seperti contoh disebut alamat absolut. Teks tautan sebaiknya menjelaskan tujuan agar pembaca dapat memutuskan apakah ingin membukanya. Hindari teks yang hanya berbunyi “klik di sini”.

Di ruang latihan Kekoding, navigasi keluar dari pratinjau dinonaktifkan. Kodenya tetap diperiksa; browser ini tidak akan membuka situs tujuan dari panel hasil.
MD,$journal,[
    $task('Tambahkan tautan dengan `href="https://developer.mozilla.org/"` dan teks `Baca dokumentasi web di MDN`, lalu jalankan.','Alamat tujuan ditulis pada href; teks yang terlihat berada di antara tag a.','<a href="https://developer.mozilla.org/">Baca dokumentasi web di MDN</a>',[$rule('links-mdn','a',['attributes'=>['href'=>'https://developer.mozilla.org/'],'text'=>'Baca dokumentasi web di MDN','label'=>'Tautan MDN memiliki URL dan teks yang menjelaskan tujuannya.'])]),
],'<body><a href="https://developer.mozilla.org/">Baca dokumentasi web di MDN</a></body>');
$document[] = $html('document-new-tab','Tautan pada Tab Baru', <<<'MD'
Tautan biasa membuka tujuan di konteks yang sama. Jika ada alasan membuka tab baru, gunakan `target="_blank"` dan beri tahu pengguna melalui teks tautan. Biarkan pengguna memilih bila tab baru tidak diperlukan.

```html
<a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN (tab baru)</a>
```

`rel="noopener"` mencegah konteks baru mengakses halaman pembuka melalui window.opener. Banyak browser modern juga menerapkan perlindungan ini secara bawaan pada _blank; menuliskannya membuat maksud kode tetap jelas. Pratinjau latihan tetap menonaktifkan pembukaan tab baru.
MD,'<body><a href="https://developer.mozilla.org/">MDN</a></body>',[
    $task('Ubah tautan MDN agar memiliki `target="_blank"`, `rel="noopener"`, dan teks `MDN (tab baru)`. Jalankan kodenya.','Tambahkan kedua atribut pada tag pembuka a, lalu perbarui teksnya.','<a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN (tab baru)</a>',[$rule('links-new-tab','a',['attributes'=>['href'=>'https://developer.mozilla.org/','target'=>'_blank','rel'=>'noopener'],'text'=>'MDN (tab baru)','label'=>'Tautan menyatakan tab baru dan memakai noopener.'])]),
],'<body><a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN (tab baru)</a></body>');
$document[] = $choice('document-relative-links','Alamat Relatif', <<<'MD'
Selain URL lengkap, href dapat menunjuk berkas relatif terhadap alamat halaman saat ini.

```html
<a href="tentang.html">Tentang jurnal ini</a>
<a href="catatan/minggu-1.html">Catatan minggu pertama</a>
<a href="../index.html">Kembali ke beranda</a>
```

`tentang.html` menunjuk berkas di folder yang sama, `catatan/` masuk ke subfolder, sedangkan `../` naik satu folder. Berkas tujuan harus benar-benar tersedia pada situs.

Latihan ini memakai satu berkas editor, jadi kita menalar alamatnya tanpa membuat halaman kedua. Bayangkan alamat saat ini `https://contoh.test/jurnal/index.html`.
MD,'Ke mana href="tentang.html" mengarah dari alamat tersebut?',[
    'https://contoh.test/tentang.html',
    'https://contoh.test/jurnal/index.html/tentang.html',
    'https://contoh.test/jurnal/tentang.html',
],2,'Alamat relatif dihitung dari folder halaman saat ini, yaitu /jurnal/.','Tepat. Nama berkas tanpa awalan berpindah di dalam folder yang sama.');
$document[] = $html('document-fragments','Tautan dalam Satu Halaman', <<<'MD'
Halaman panjang dapat menyediakan tautan menuju bagian tertentu. Gunakan fragmen `#` di href dan ID yang cocok pada elemen tujuan.

```html
<a href="#target">Lihat target belajar</a>
<h2 id="target">Target Belajar</h2>
```

`#target` mengacu pada elemen yang ber-ID target di dokumen yang sama. Hurufnya perlu cocok dan ID harus unik. Gunakan nama singkat tanpa spasi agar mudah ditulis. Berbeda dari URL luar, tautan fragmen dapat dicoba langsung di pratinjau ini.
MD,'<body><h1>Jurnal Belajarku</h1><a>Lihat target belajar</a><h2>Target Belajar</h2><p>Aku ingin menguasai dasar HTML.</p></body>',[
    $task('Beri `id="target"` pada `<h2>` Target Belajar, lalu jalankan.','ID ditulis pada tag pembuka judul tujuan.','<h2 id="target">Target Belajar</h2>',[$rule('fragment-target','h2',['text'=>'Target Belajar','attributes'=>['id'=>'target'],'label'=>'Judul Target Belajar memiliki id target.'])]),
    $task('Beri `href="#target"` pada tautan Lihat target belajar. Jalankan kembali, lalu coba tautannya.','Tambahkan tanda pagar sebelum nilai ID tujuan.','<a href="#target">Lihat target belajar</a>',[$rule('fragment-link','a',['text'=>'Lihat target belajar','attributes'=>['href'=>'#target'],'label'=>'Tautan menunjuk fragmen #target.'])]),
],'<body><a href="#target">Lihat target belajar</a><h2 id="target">Target Belajar</h2></body>');
$document[] = $choice('document-whitespace','Spasi dan Baris Baru', <<<'MD'
Di sebagian besar teks HTML biasa, rangkaian spasi dan baris baru diringkas menjadi satu spasi saat ditampilkan. Mengetik beberapa baris kosong di editor tidak otomatis menambah jarak yang terlihat.

```html
<p>Aku     belajar
HTML.</p>
```

Hasilnya biasanya terbaca “Aku belajar HTML.” Gunakan p untuk paragraf, br untuk pergantian baris yang memang bermakna, dan CSS untuk jarak tampilan. Perilaku spasi dapat berbeda pada elemen seperti pre atau ketika CSS white-space diubah.
MD,'Kamu ingin memisahkan dua gagasan menjadi dua paragraf. Pilihan apa yang tepat?',[
    'Tulis dua pasangan tag p.',
    'Tambahkan sepuluh spasi di antara kedua gagasan.',
    'Tekan Enter berkali-kali di dalam satu paragraf.',
],0,'Susunan isi sebaiknya dinyatakan lewat elemen HTML yang tepat.','Benar. Dua paragraf ditandai dengan dua elemen p, bukan jumlah spasi di kode.');
$document[] = $choice('document-indentation','Indentasi yang Mudah Dibaca', <<<'MD'
Indentasi membuat hubungan induk dan anak terlihat di editor. Dalam kelas ini, kita memakai dua spasi untuk setiap tingkat bersarang.

```html
<body>
  <div>
    <h2>Catatan Hari Ini</h2>
    <p>Aku berlatih HTML.</p>
  </div>
</body>
```

H2 dan p masuk lebih jauh karena keduanya anak div. Penutup div sejajar dengan pembukanya. Indentasi membantu manusia membaca kode; ia tidak mengubah hubungan elemen yang ditentukan tag. Tombol Tab di editor Kekoding menambah indentasi, sedangkan Shift+Tab menguranginya.
MD,'Pada contoh tersebut, elemen mana yang merupakan saudara (siblings)?',[
    'Body dan p.',
    'H2 dan p, karena memiliki induk div yang sama.',
    'Div dan h2, karena ditulis berdekatan.',
],1,'Elemen saudara mempunyai induk langsung yang sama.','Tepat. Indentasi memperjelas hubungan yang sudah ditentukan oleh susunan tag.');
$document[] = $choice('document-comments','Komentar dalam Kode', <<<'MD'
Komentar memberi catatan bagi orang yang membaca sumber HTML. Tulis di antara `<!--` dan `-->`.

```html
<!-- Bagian target belajar -->
<h2>Target Belajar</h2>
```

Komentar tidak tampil sebagai isi halaman, tetapi tetap dikirim bersama sumber dokumen dan bisa dibaca melalui alat browser. Jangan menyimpan kata sandi, token, atau data pribadi dalam komentar. Gunakan catatan singkat yang menjelaskan alasan atau bagian yang penting, bukan mengulang setiap tag.
MD,'Pernyataan mana yang benar tentang komentar HTML?',[
    'Komentar aman untuk menyimpan kata sandi karena tidak tampak di halaman.',
    'Komentar mengubah h2 menjadi h1.',
    'Komentar tidak tampil sebagai isi halaman, tetapi tetap dapat dibaca pada sumber dokumen.',
],2,'Tidak terlihat pada tampilan halaman berbeda dari tidak dapat diakses.','Benar. Komentar membantu pembaca kode, bukan menyembunyikan informasi rahasia.');
$document[] = $choice('document-review','Meninjau Dokumen', <<<'MD'
Sebelum menyusun proyek, periksa tiga hal:

1. **Kerangka:** doctype, html, head, dan body ditulis dengan jelas.
2. **Informasi dokumen:** bahasa, charset, dan title sesuai isinya.
3. **Navigasi:** teks tautan menjelaskan tujuan, alamatnya benar, dan fragmen menunjuk ID yang tersedia.

Browser sering menampilkan dokumen meskipun markup-nya bermasalah. Tampilan yang terlihat baik belum membuktikan susunan kode benar. Saat bekerja di luar latihan ini, alat pemeriksa HTML juga dapat membantu menemukan masalah.
MD,'Judul terlihat pada halaman, tetapi nama tab masih belum tepat. Bagian mana yang perlu diperiksa?',[
    'Elemen title di dalam head.',
    'Jumlah spasi sebelum h1.',
    'ID pada daftar ul.',
],0,'Pisahkan judul dokumen di tab dari judul isi di body.','Tepat. Kamu siap menggabungkan struktur dokumen, isi, dan tautan dalam proyek mini.');

$projectSolution = <<<'HTML'
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <title>Jurnal Belajar Nara</title>
  </head>
  <body>
    <h1>Jurnal Belajar Nara</h1>
    <p>Aku sedang belajar menyusun halaman web yang mudah dibaca.</p>
    <a href="#target">Lihat target belajarku</a>
    <div id="target">
      <h2>Target Belajar</h2>
      <ul>
        <li>Memahami elemen HTML.</li>
        <li>Membuat halaman sendiri.</li>
      </ul>
    </div>
    <img src="gambar/kegiatan.svg" alt="Ilustrasi laptop di meja belajar" width="640" height="480">
  </body>
</html>
HTML;
$project = ['editor_files'=>['html'],'starter_html'=>'','summary'=>'Kamu telah membuat dokumen jurnal belajar dengan struktur, daftar target, gambar, dan navigasi dalam halaman.','steps'=>[
    $html('project-learning-journal','Proyek Mini: Jurnal Belajarku', <<<'MD'
Saatnya membuat halaman jurnal versimu sendiri. Kamu akan menggabungkan kerangka dokumen, pengenalan singkat, daftar target, gambar, dan tautan dalam satu halaman.

Pilih nama jurnal dan isi paragrafmu sendiri. Pemeriksaan menilai struktur serta syarat yang tertulis, sehingga kamu tidak harus menyalin contoh persis. Mulailah dari editor kosong dan jalankan kodenya setiap kali satu instruksi selesai.

Gunakan indentasi yang konsisten. Setelah semua syarat terpenuhi, baca hasilnya sekali lagi: apakah judulnya jelas, targetnya mudah dipindai, teks gambar sesuai, dan tautan menunjuk bagian yang benar?
MD, '',[
        $task('Buat dokumen lengkap: `<!doctype html>`, `<html lang="id">`, `<head>` berisi `<meta charset="utf-8">` dan `<title>` pilihanmu (minimal 3 karakter), serta `<body>`. Jalankan.','Tuliskan kerangka terlebih dahulu; isi jurnal bisa ditambahkan setelahnya.',$skeleton,[['id'=>'project-doctype','kind'=>'doctype','label'=>'Dokumen diawali doctype HTML.'],$rule('project-html','html',['attributes'=>['lang'=>'id'],'label'=>'Html memakai bahasa Indonesia.']),$rule('project-head','head',['parent'=>'html','label'=>'Head berada di dalam html.']),$rule('project-body','body',['parent'=>'html','label'=>'Body berada di dalam html.']),$rule('project-charset','meta',['parent'=>'head','attributes'=>['charset'=>'utf-8'],'label'=>'Head memiliki charset UTF-8.']),$rule('project-title','title',['parent'=>'head','min_length'=>3,'label'=>'Title berisi minimal 3 karakter.'])]),
        $task('Di dalam `<body>`, buat `<h1>` untuk nama jurnal (minimal 3 karakter) dan `<p>` untuk perkenalanmu (minimal 20 karakter). Jalankan lagi.','Beri pembaca gambaran tentang jurnalmu. Teksnya bebas, asalkan cukup jelas.',"<h1>Jurnal Belajar Nara</h1>\n<p>Aku sedang belajar menyusun halaman web yang mudah dibaca.</p>",[$rule('project-heading','h1',['parent'=>'body','min_length'=>3,'label'=>'Body memiliki judul utama.']),$rule('project-intro','p',['parent'=>'body','min_length'=>20,'label'=>'Body memiliki perkenalan minimal 20 karakter.'])]),
        $task('Tambahkan `<div>` dengan `id="target"`. Di dalamnya, buat `<h2>` berisi `Target Belajar` dan `<ul>` dengan sedikitnya dua `<li>` (masing-masing minimal 5 karakter). Jalankan.','H2 dan ul berada dalam div target. Setiap li berada di dalam ul.',"<div id=\"target\">\n  <h2>Target Belajar</h2>\n  <ul>\n    <li>Memahami elemen HTML.</li>\n    <li>Membuat halaman sendiri.</li>\n  </ul>\n</div>",[$rule('project-target','div',['parent'=>'body','attributes'=>['id'=>'target'],'label'=>'Div target berada di body.']),$rule('project-section','h2',['parent'=>'div','text'=>'Target Belajar','label'=>'Div memuat judul Target Belajar.']),$rule('project-list','ul',['parent'=>'div','label'=>'Div memuat daftar ul.']),$rule('project-items','li',['parent'=>'ul','min_count'=>2,'min_length'=>5,'label'=>'Daftar memuat setidaknya dua target.'])]),
        $task('Tambahkan `<img>` dengan `src="gambar/kegiatan.svg"`, `alt` terisi yang menjelaskan ilustrasi laptop, `width="640"`, dan `height="480"`. Tambahkan juga `<a href="#target">` dengan teks yang menjelaskan tujuannya (minimal 5 karakter). Jalankan dan tinjau hasilnya.','Gambar contoh sudah tersedia. Tautan fragmen menunjuk div target yang kamu buat sebelumnya.',"<img src=\"gambar/kegiatan.svg\" alt=\"Ilustrasi laptop di meja belajar\" width=\"640\" height=\"480\">\n<a href=\"#target\">Lihat target belajarku</a>",[$rule('project-image','img',['parent'=>'body','attributes'=>['src'=>'gambar/kegiatan.svg','width'=>'640','height'=>'480'],'nonempty_attributes'=>['alt'],'label'=>'Gambar contoh berdimensi 640 × 480 memiliki alt yang terisi.']),$rule('project-link','a',['attributes'=>['href'=>'#target'],'min_length'=>5,'label'=>'Tautan berisi teks dan menunjuk #target.'])]),
    ],$projectSolution),
]];

$quiz = fn ($prompt,$options,$correct,$explanation) => compact('prompt','options','correct','explanation');
return [
    'elements'=>$elements,
    'document'=>['editor_files'=>['html'],'starter_html'=>'','summary'=>'Kamu memahami kerangka dokumen HTML, metadata, alamat tautan, serta cara menulis kode yang mudah dibaca.','steps'=>$document],
    'project'=>$project,
    'quizzes'=>[
        'pengenalan-html'=>['title'=>'Kuis: Elemen dan Isi Halaman','description'=>'Uji pemahamanmu tentang elemen, atribut, daftar, dan alternatif media. Delapan soal; nilai lulus 75%.','pass_percentage'=>75,'questions'=>[
            $quiz('Apa fungsi utama HTML?',['Memberi struktur dan makna pada isi halaman.','Menentukan semua warna halaman.','Menyimpan akun pengguna.'],0,'HTML menyusun struktur dan makna konten; tampilan diatur dengan CSS.'),
            $quiz('Di dalam `<div><p>Catatan</p></div>`, apa hubungan p dengan div?',['P adalah induk div.','P adalah anak langsung div.','P berada di luar div.'],1,'P berada langsung di antara tag pembuka dan penutup div.'),
            $quiz('Sebuah bagian h2 memiliki subbagian. Judul apa yang sesuai untuk subbagian tersebut?',['H1 agar lebih besar.','P tanpa penanda judul.','H3 agar hierarkinya jelas.'],2,'H3 menyatakan tingkat di bawah h2; pilih tingkat berdasarkan struktur isi.'),
            $quiz('Atribut apa yang memberi identitas unik pada elemen dalam satu dokumen?',['Class.','Id.','Src.'],1,'ID harus unik dalam dokumen; class dapat dipakai oleh beberapa elemen.'),
            $quiz('Untuk tiga kegiatan yang harus dilakukan berurutan, susunan mana yang sesuai?',['Ol dengan tiga li.','Ul tanpa li.','Satu p dengan banyak spasi.'],0,'Ol menyatakan daftar yang urutannya bermakna.'),
            $quiz('Apa makna strong dalam sebuah kalimat?',['Selalu menambah paragraf baru.','Menandai teks yang sangat penting.','Menentukan alamat tautan.'],1,'Strong menyatakan kepentingan kuat, meskipun tampilan tebal dapat diubah oleh CSS.'),
            $quiz('Bagaimana menandai gambar yang murni dekoratif?',['Hapus atribut src.','Isi alt dengan nama berkas yang panjang.','Gunakan alt kosong: `alt=""`.'],2,'Alt kosong memungkinkan teknologi bantu melewati gambar dekoratif.'),
            $quiz('Mana yang benar tentang br?',['Br adalah elemen kosong untuk pergantian baris yang bermakna.','Br harus ditutup dengan </br>.','Br menggantikan semua paragraf.'],0,'Br tidak mempunyai isi atau tag penutup dan bukan pengatur jarak antarkomponen.'),
        ]],
        'dokumen-dan-navigasi'=>['title'=>'Kuis: Dokumen dan Navigasi','description'=>'Uji kerangka dokumen, metadata, tautan, dan keterbacaan kode. Delapan soal; nilai lulus 75%.','pass_percentage'=>75,'questions'=>[
            $quiz('Di mana elemen title diletakkan?',['Di dalam body.','Di dalam head.','Setelah penutup html.'],1,'Title merupakan metadata dalam head, berbeda dari h1 pada body.'),
            $quiz('Apa fungsi deklarasi doctype HTML?',['Menentukan judul tab.','Menampilkan gambar.','Mendeklarasikan dokumen HTML modern kepada browser.'],2,'Doctype membantu browser menggunakan mode standar untuk dokumen HTML modern.'),
            $quiz('Apa makna `lang="id"` pada html?',['Bahasa utama dokumen adalah Indonesia.','ID halaman adalah html.','Halaman hanya boleh dibuka dari Indonesia.'],0,'Lang menyatakan bahasa isi dan membantu teknologi bantu memilih pelafalan.'),
            $quiz('Dari /catatan/index.html, href="tentang.html" menuju ke mana?',['/tentang.html','/catatan/tentang.html','/catatan/index.html/tentang.html'],1,'Alamat relatif tersebut berada dalam folder yang sama dengan dokumen saat ini.'),
            $quiz('Tautan href="#target" memerlukan apa?',['Berkas target.png.','Class target pada semua elemen.','Elemen dengan id="target" dalam dokumen.'],2,'Fragmen merujuk ID yang cocok pada halaman yang sama.'),
            $quiz('Apa yang sebaiknya disediakan saat tautan sengaja membuka tab baru?',['Informasi pada teks tautan, target _blank, dan rel noopener.','Hanya huruf kapital pada teks.','Tag penutup target.'],0,'Pengguna diberi tahu tentang tab baru dan noopener membatasi akses ke halaman pembuka.'),
            $quiz('Apa manfaat indentasi?',['Menentukan jumlah akun yang bisa masuk.','Memudahkan manusia membaca hubungan antar-elemen.','Menggantikan tag penutup.'],1,'Hubungan elemen ditentukan tag; indentasi membuatnya lebih mudah dilihat.'),
            $quiz('Apakah komentar HTML tepat untuk menyimpan token rahasia?',['Ya, karena tidak tampil dalam body.','Ya, jika diberi banyak spasi.','Tidak, komentar tetap dapat dibaca pada sumber dokumen.'],2,'Sumber HTML dikirim ke browser, termasuk komentarnya. Jangan letakkan rahasia di sana.'),
        ]],
    ],
    'solutions'=>$solutions,
];
})();
