// Incremental production update. No local environment, credentials, data, or dependencies.
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const root = path.resolve(__dirname, '..');
const releaseRoot = path.join(root, 'transfer/releases');
const destination = path.join(releaseRoot, 'library-update');
if (fs.existsSync(destination)) throw Error('Use a new, reviewed staging directory.');
const hash = bytes => crypto.createHash('sha256').update(bytes).digest('hex');
const walk = directory => fs.readdirSync(directory, {withFileTypes:true}).flatMap(entry => {
  const filename = path.join(directory, entry.name);
  return entry.isDirectory() ? walk(filename) : [filename];
});
const baseline = new Map(), prior = new Map();
function remember(name, bytes) {
  if (!prior.has(name)) prior.set(name, new Set());
  prior.get(name).add(hash(bytes));
  baseline.set(name, bytes);
}
const initial = path.join(releaseRoot, 'google-login-staging');
const originalPublic = path.join(releaseRoot, 'kekoding-20261212-171855/public_html');
for (const filename of walk(originalPublic)) {
  const name = 'public_html/'+path.relative(originalPublic,filename).replaceAll('\\','/');
  if (name !== 'public_html/index.php' && !name.endsWith('/.htaccess')) remember(name,fs.readFileSync(filename));
}
for (const section of ['app','config','database/migrations','resources','routes','bootstrap']) {
  for (const filename of walk(path.join(initial, 'kekoding/backend', section))) {
    const name = path.relative(initial, filename).replaceAll('\\','/');
    if (!name.includes('/bootstrap/cache/')) remember(name, fs.readFileSync(filename));
  }
}
for (const release of ['google-login','github-login','performance-update']) {
  const staging = path.join(releaseRoot, release);
  for (const entry of JSON.parse(fs.readFileSync(path.join(staging, 'manifest.json'), 'utf8').replace(/^\uFEFF/,''))) {
    if (!prior.has(entry.path)) prior.set(entry.path, new Set());
    for (const previous of entry.previous) prior.get(entry.path).add(previous);
    const filename = path.join(staging,'files',entry.path);
    if (fs.existsSync(filename)) remember(entry.path, fs.readFileSync(filename));
  }
}
const lockHash = hash(fs.readFileSync(path.join(root,'backend/composer.lock')));
if (lockHash !== hash(fs.readFileSync(path.join(initial,'kekoding/backend/composer.lock')))) throw Error('Dependency changes require a separate release.');
const entries = [];
function stage(name, source) {
  const bytes = fs.readFileSync(source), current = hash(bytes);
  if (baseline.has(name) && hash(baseline.get(name)) === current) return;
  const target = path.join(destination,'files',name);
  fs.mkdirSync(path.dirname(target),{recursive:true}); fs.writeFileSync(target,bytes);
  entries.push({path:name,sha256:current,bytes:bytes.length,previous:[...(prior.get(name)||[])],allow_absent:!baseline.has(name)});
}
for (const section of ['app','config','database/migrations','resources','routes','bootstrap']) {
  for (const filename of walk(path.join(root,'backend',section))) {
    const relative = path.relative(path.join(root,'backend'),filename).replaceAll('\\','/');
    if (!relative.startsWith('bootstrap/cache/')) stage('kekoding/backend/'+relative,filename);
  }
}
if (entries.some(entry=>entry.path.includes('/database/'))) throw Error('This update must not include schema changes.');
for (const filename of walk(path.join(root,'frontend/dist'))) {
  stage('public_html/'+path.relative(path.join(root,'frontend/dist'),filename).replaceAll('\\','/'),filename);
}
fs.mkdirSync(destination,{recursive:true});
fs.copyFileSync(path.join(root,'deploy/library-update.php'),path.join(destination,'apply.php'));
fs.writeFileSync(path.join(destination,'manifest.json'),JSON.stringify({version:1,release:'library-20261213',composer_lock_sha256:lockHash,entries},null,2)+'\n');
fs.writeFileSync(path.join(destination,'BACA_DULU.txt'),`PEMBARUAN HOSTING KEKODING — 13 DESEMBER 2026

1. Unggah ZIP ke HOME cPanel /home/keka9787, bukan public_html.
2. Extract di /home/keka9787. Harus terbentuk /home/keka9787/library-update/apply.php.
   Server yang belum mendapat pembaruan GitHub/performa perlu memasang paket
   github-login dan performance-update terlebih dahulu, setelah backup database:
   php github-login/apply.php
   php performance-update/apply.php
3. Buka Terminal cPanel dan jalankan:
   php library-update/apply.php inspect
4. Jika semua pemeriksaan lolos, jalankan:
   php library-update/apply.php apply
5. Periksa https://kekoding.my.id, /resources, /roadmaps, /login, dan fitur setelah masuk.

Jangan unggah ZIP kelompok atau .env lokal ke hosting.
Paket ini tidak berisi secret, database, vendor, node_modules, atau akun contoh.
Konfigurasi produksi dipertahankan; hanya enam batas AI yang diperbarui.
Tidak ada migrasi, seeder, perubahan data konten, akun, progres, atau media.
Cadangan privat: /home/keka9787/.kekoding-backups/library-<waktu>.
Jika apply gagal, pemulihan berkas otomatis dijalankan. Ikuti pesan terminal.
Untuk membatalkan apply yang berhasil, gunakan path cadangan yang dicetak:
   php library-update/apply.php rollback /home/keka9787/.kekoding-backups/library-<waktu>

AI: 2 permintaan/menit/akun, 8/menit/situs, 20/24 jam/akun, 100/24 jam/situs,
jeda 15 detik dan maksimum 2 proses bersamaan. Ini membatasi permintaan,
bukan menjamin kuota atau biaya provider. Penilaian JavaScript server tetap
nonaktif di shared hosting; runner memerlukan lingkungan terisolasi terpisah.
`);
console.log(JSON.stringify({directory:destination,files:entries.length,bytes:entries.reduce((sum,e)=>sum+e.bytes,0),backend:entries.filter(e=>e.path.startsWith('kekoding')).map(e=>e.path)},null,2));
