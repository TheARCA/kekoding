// Run through build-release.ps1. Never changes the local .env or database.
const fs = require('node:fs'), path = require('node:path');
const root = path.resolve(__dirname, '..'), destination = path.resolve(process.argv[2] || '');
const allowed = path.join(root, 'transfer', 'releases') + path.sep;
if (!destination.startsWith(allowed) || fs.existsSync(destination)) throw Error('Use a new directory inside transfer/releases.');
fs.mkdirSync(destination, {recursive: true});
const backend = path.join(destination, 'kekoding', 'backend'), publicDir = path.join(destination, 'public_html');
fs.mkdirSync(backend, {recursive: true});
for (const name of ['app','config','database','resources','routes','runner','vendor','artisan','composer.json','composer.lock']) {
  fs.cpSync(path.join(root,'backend',name), path.join(backend,name), {recursive: true});
}
fs.mkdirSync(path.join(backend,'resources','views'),{recursive:true});
fs.mkdirSync(path.join(backend,'bootstrap','cache'),{recursive:true});
fs.copyFileSync(path.join(root,'backend','bootstrap','app.php'),path.join(backend,'bootstrap','app.php'));
fs.copyFileSync(path.join(root,'backend','bootstrap','providers.php'),path.join(backend,'bootstrap','providers.php'));
for (const sub of ['app/private','app/public','framework/cache/data','framework/sessions','framework/views','logs']) fs.mkdirSync(path.join(backend,'storage',sub),{recursive:true});
const media=path.join(root,'backend','storage','app','private','media');
if(fs.existsSync(media)) fs.cpSync(media,path.join(backend,'storage','app','private','media'),{recursive:true});
fs.cpSync(path.join(root,'frontend','dist'),publicDir,{recursive:true});
fs.cpSync(path.join(root,'deploy','rumahweb','public_html'),publicDir,{recursive:true});
// Retain only the already-authorized application/AI/SMTP secrets, in the PRIVATE backend env.
const local=fs.readFileSync(path.join(root,'backend','.env'),'utf8');
let env=fs.readFileSync(path.join(root,'deploy','rumahweb','backend.env.example'),'utf8');
for(const key of ['APP_KEY','GEMINI_API_KEYS','GEMINI_MODEL','MAIL_MAILER','MAIL_SCHEME','MAIL_HOST','MAIL_PORT','MAIL_USERNAME','MAIL_PASSWORD','MAIL_FROM_ADDRESS','MAIL_FROM_NAME','MAIL_EHLO_DOMAIN','MAIL_TIMEOUT_SECONDS','GOOGLE_LOGIN_ENABLED','GOOGLE_CLIENT_ID','GOOGLE_CLIENT_SECRET','GITHUB_LOGIN_ENABLED','GITHUB_CLIENT_ID','GITHUB_CLIENT_SECRET']) {
 const line=local.match(new RegExp('^'+key+'=.*$','m'))?.[0];
 if(line) env=env.replace(new RegExp('^'+key+'=.*$','m'),()=>line);
}
if (process.env.KEKODING_DEPLOY_HOME) {
 if (!/^\/home\/[a-zA-Z0-9_-]+$/.test(process.env.KEKODING_DEPLOY_HOME)) throw Error('Invalid cPanel home path.');
 env=env.replace(/^SPA_INDEX_PATH=.*$/m,'SPA_INDEX_PATH='+process.env.KEKODING_DEPLOY_HOME+'/public_html/index.html');
}
fs.writeFileSync(path.join(backend,'.env'),env,{mode:0o600});
fs.mkdirSync(path.join(destination,'private-data'),{recursive:true});
fs.copyFileSync(path.join(root,'.phase1-setup','composer.phar'),path.join(destination,'composer.phar'));
fs.copyFileSync(path.join(root,'deploy','cpanel-deploy.php'),path.join(destination,'deploy.php'));
for(const [source,target] of [['docs/DEPLOY_RUMAHWEB.md','DEPLOY_RUMAHWEB.md'],['docs/RELEASE_READINESS.md','RELEASE_READINESS.md'],['docs/RELEASE_OPERATIONS.md','RELEASE_OPERATIONS.md'],['docs/RELEASE_VERIFICATION.md','RELEASE_VERIFICATION.md'],['docs/LOGIN_OTP.md','LOGIN_OTP.md'],['docs/REGISTRATION_VERIFICATION.md','REGISTRATION_VERIFICATION.md'],['docs/EMAIL_TEMPLATES.md','EMAIL_TEMPLATES.md'],['docs/HTML_ELEMENTS_CURRICULUM.md','HTML_ELEMENTS_CURRICULUM.md']]) fs.copyFileSync(path.join(root,source),path.join(destination,target));
fs.cpSync(path.join(root,'docs','postman'),path.join(destination,'postman'),{recursive:true});
fs.writeFileSync(path.join(destination,'BACA_DULU.txt'),'Ekstrak ZIP di HOME akun cPanel, BUKAN di public_html.\nFolder kekoding/backend dan private-data wajib di luar web root.\nPaket berisi kunci aplikasi/AI dalam .env privat. Jangan dibagikan atau diunggah ke repositori.\nBaca DEPLOY_RUMAHWEB.md. Lengkapi database, SMTP, reCAPTCHA, email bantuan, dan periksa hasil preflight sebelum membuka situs.\n');
console.log('Release staging created (secret values omitted).');
