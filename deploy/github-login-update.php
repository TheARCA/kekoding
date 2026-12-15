<?php
// Upload/extract into /home/keka9787/github-login. Never place in public_html.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$patch=realpath(__DIR__); $home=dirname($patch);
if($home!=='/home/keka9787'||basename($patch)!=='github-login'){fwrite(STDERR,"Extract this update to /home/keka9787/github-login first.\n");exit(1);}
$backend=$home.'/kekoding/backend'; $down=$backend.'/storage/framework/down';
try {
    if(!is_file($backend.'/vendor/laravel/socialite/src/Two/GithubProvider.php'))throw new RuntimeException('Install the Google login update first.');
    if(!is_file($backend.'/.env')||!is_file($home.'/public_html/index.php'))throw new RuntimeException('Existing installation missing.');
    $entries=json_decode(file_get_contents($patch.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
    $credentials=json_decode(file_get_contents($patch.'/private-github.json'),true,512,JSON_THROW_ON_ERROR);
    if(!is_string($credentials['client_id']??null)||!preg_match('/\A(?:Ov[A-Za-z0-9]+|[a-f0-9]{20})\z/',$credentials['client_id'])
        ||!is_string($credentials['client_secret']??null)||$credentials['client_secret']===''
        ||($credentials['redirect_uri']??'')!=='https://kekoding.my.id/auth/github/callback')throw new RuntimeException('GitHub OAuth credentials/callback are invalid.');
    foreach($entries as $entry){
        $p=$entry['path'];
        if(str_contains($p,'..')||str_contains($p,'\\')||!preg_match('~^(?:public_html/(?:assets/[A-Za-z0-9_.-]+|index\.html)|kekoding/backend/(?:app/(?:Services/Github(?:SignIn|OAuthProvider)\.php|Http/Controllers/Api/GithubAuthController\.php|Models/User\.php|Http/Resources/UserResource\.php|Providers/AppServiceProvider\.php|Http/(?:Controllers/SpaController|Middleware/SecurityHeaders)\.php|Console/Commands/CheckEnvironment\.php)|routes/(?:api|web)\.php|config/services\.php|database/migrations/2026_12_12_000053_add_github_identity_to_users\.php))$~',$p))throw new RuntimeException('Unexpected update path.');
        if(!hash_equals($entry['sha256'],hash_file('sha256',$patch.'/files/'.$p)))throw new RuntimeException('Update checksum mismatch.');
        if(is_link($home.'/'.$p))throw new RuntimeException('Review symbolic link before updating.');
        if(is_file($home.'/'.$p)){
            $currentContents=file_get_contents($home.'/'.$p);
            if($p==='public_html/index.html')$currentContents=preg_replace('~<!-- kekoding-google-comic-start -->.*?<!-- kekoding-google-comic-end -->\s*~s','',$currentContents);
            $current=hash('sha256',$currentContents);
            if($current!==$entry['sha256']&&!in_array($current,$entry['previous'],true))throw new RuntimeException('Server file changed; preserved: '.$p);
        }elseif($entry['previous']!==[])throw new RuntimeException('Expected server file missing: '.$p);
    }
    if(is_file($down)&&!(json_decode(file_get_contents($down),true)['kekoding_github_update']??false))throw new RuntimeException('Site is already in maintenance; review before continuing.');
    $backup=$home.'/.kekoding-backups/github-login-'.gmdate('Ymd-His');
    if(!mkdir($backup,0700,true)||!copy($backend.'/.env',$backup.'/.env'))throw new RuntimeException('Private backup failed.');
    chmod($backup.'/.env',0600);
    file_put_contents($down,json_encode(['time'=>time(),'retry'=>60,'refresh'=>15,'kekoding_github_update'=>true]),LOCK_EX);
    foreach($entries as $entry){
        $p=$entry['path'];$target=$home.'/'.$p;
        if(is_file($target)&&hash_file('sha256',$target)===$entry['sha256'])continue;
        if(is_file($target)){
            if(!is_dir(dirname($backup.'/'.$p)))mkdir(dirname($backup.'/'.$p),0700,true);
            if(!copy($target,$backup.'/'.$p))throw new RuntimeException('File backup failed.');
        }
        if(!is_dir(dirname($target)))mkdir(dirname($target),0755,true);
        $temporary=$target.'.github-update-tmp';
        if(!copy($patch.'/files/'.$p,$temporary)||!rename($temporary,$target))throw new RuntimeException('Cannot replace '.$p);
        if(function_exists('opcache_invalidate'))opcache_invalidate($target,true);
    }
    $env=file_get_contents($backend.'/.env');
    foreach(['GITHUB_LOGIN_ENABLED'=>'true','GITHUB_CLIENT_ID'=>$credentials['client_id'],'GITHUB_CLIENT_SECRET'=>$credentials['client_secret'],
        'GITHUB_REDIRECT_URI'=>'https://kekoding.my.id/auth/github/callback'] as $key=>$value){
        if(strpbrk($value,"\r\n")!==false)throw new RuntimeException('Invalid credential value.');
        $line=$key.'="'.str_replace(['\\','"','$'],['\\\\','\\"','\\$'],$value).'"';
        $env=preg_match('/^'.preg_quote($key,'/').'=/m',$env)?preg_replace_callback('/^'.preg_quote($key,'/').'=.*$/m',fn()=>$line,$env):rtrim($env).PHP_EOL.$line.PHP_EOL;
    }
    file_put_contents($backend.'/.env.github-update-tmp',$env,LOCK_EX);chmod($backend.'/.env.github-update-tmp',0600);
    if(!rename($backend.'/.env.github-update-tmp',$backend.'/.env'))throw new RuntimeException('Private configuration update failed.');
    require $backend.'/vendor/autoload.php';
    $app=require $backend.'/bootstrap/app.php';$app->usePublicPath($home.'/public_html');
    $kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);
    $run=function($command,$arguments=[])use($kernel){$status=$kernel->call($command,$arguments);echo $kernel->output();if($status!==0)throw new RuntimeException($command.' failed; site remains in maintenance.');};
    $run('config:clear');$run('route:clear');$run('package:discover');$run('migrate',['--force'=>true]);
    config(['services.github'=>['enabled'=>true,'client_id'=>$credentials['client_id'],'client_secret'=>$credentials['client_secret'],
        'redirect'=>'https://kekoding.my.id/auth/github/callback']]);
    $run('app:check-environment',['--production'=>true,'--database'=>true]);
    $run('config:cache');
    $cached=require $backend.'/bootstrap/cache/config.php';
    if(!($cached['services']['github']['enabled']??false)||($cached['services']['github']['client_id']??null)!==$credentials['client_id'])throw new RuntimeException('GitHub configuration cache is not ready.');
    $run('view:cache');$run('up');
    echo "GitHub login update complete. Existing accounts, progress, database credentials and mail settings preserved. Test GitHub login on the live domain.\n";
}catch(Throwable $error){fwrite(STDERR,'Update stopped: '.$error->getMessage().PHP_EOL);exit(1);}
