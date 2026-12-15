<?php

// CLI only. Extract the release into a NEW private /home/USER/launch directory.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$release=realpath(__DIR__); $home=dirname($release); $mode=$argv[1]??'inspect';
if (!preg_match('~^/home/[a-zA-Z0-9_-]+$~',$home) || basename($release)==='public_html'
    || !is_file($release.'/manifest.json') || !is_file($release.'/public_html/index.php')) {
    fwrite(STDERR,"Extract the complete release into a new private directory directly inside your cPanel home.\n"); exit(1);
}
$backend=$home.'/kekoding/backend'; $public=$home.'/public_html'; $marker=$home.'/kekoding/.release-id'; $id=hash_file('sha256',$release.'/manifest.json');
$copy=function(string $source,string $target) use (&$copy):void {
    if(is_link($source))throw new RuntimeException('Review symlink before copying: '.basename($source));
    if(is_dir($source)){
        if(!is_dir($target) && !mkdir($target,0755,true))throw new RuntimeException('Cannot create destination directory.');
        foreach(new DirectoryIterator($source) as $entry)if(!$entry->isDot())$copy($entry->getPathname(),$target.'/'.$entry->getFilename());
    } elseif(!copy($source,$target))throw new RuntimeException('Cannot copy release file.');
};
try {
    if($mode==='inspect'){
        echo 'PHP '.PHP_VERSION.PHP_EOL;
        foreach(['curl','fileinfo','mbstring','openssl','pdo_mysql','dom','xml','xmlwriter'] as $extension)echo $extension.': '.(extension_loaded($extension)?'ok':'MISSING').PHP_EOL;
        echo 'Public directory: '.(is_dir($public)?'available':'missing').PHP_EOL;
        echo 'Existing private backend: '.(is_dir($backend)?'present':'none').PHP_EOL;
        exit;
    }
    if($mode==='prepare'){
        if(is_dir($home.'/kekoding')){
            if(is_file($marker) && hash_equals(trim(file_get_contents($marker)),$id)){echo "This release is already prepared; private settings were preserved.\n";exit;}
            throw new RuntimeException('A private installation already exists. Review it before updating; no files were overwritten.');
        }
        $backup=$home.'/.kekoding-backups/'.gmdate('Ymd-His');
        if(!is_dir($public) || !is_dir($release.'/kekoding/backend'))throw new RuntimeException('Required release directories are missing.');
        if(!mkdir($backup,0700,true))throw new RuntimeException('Cannot create private backup.');
        $copy($public,$backup.'/public_html');
        $existing=is_file($public.'/.htaccess')?file_get_contents($public.'/.htaccess'):'';
        $copy($release.'/kekoding',$home.'/kekoding');
        if(!is_file($backend.'/storage/framework/down'))throw new RuntimeException('Release must start in maintenance mode.');
        chmod($backend.'/.env',0600);
        $copy($release.'/public_html',$public);
        if(preg_match('/# php -- BEGIN cPanel-generated handler.*?# php -- END cPanel-generated handler[^\r\n]*/s',$existing,$handler))file_put_contents($public.'/.htaccess',"\n".$handler[0]."\n",FILE_APPEND|LOCK_EX);
        file_put_contents($marker,$id,LOCK_EX);
        echo "Prepared with the previous public directory backed up privately. Site remains in maintenance mode.\n";
        echo "Complete the private backend .env, then run this command with install.\n";exit;
    }
    if($mode!=='install')throw new RuntimeException('Use inspect, prepare, or install.');
    if(!is_file($marker) || !hash_equals(trim(file_get_contents($marker)),$id))throw new RuntimeException('Prepare this exact release first.');
    require $backend.'/vendor/autoload.php';
    $app=require $backend.'/bootstrap/app.php';$app->usePublicPath($public);
    $kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);$kernel->bootstrap();
    if(!$app->environment('production'))throw new RuntimeException('Production configuration is required.');
    $run=function(string $command,array $arguments=[])use($kernel){
        $status=$kernel->call($command,$arguments);echo $kernel->output();
        if($status!==0)throw new RuntimeException($command.' failed; maintenance remains active.');
    };
    $run('config:clear');
    $run('app:check-environment',['--production'=>true]);
    $run('migrate',['--force'=>true]);
    if(!Illuminate\Support\Facades\DB::table('courses')->exists())$run('app:content-snapshot',['file'=>$release.'/private-data/content.json','--import'=>true]);
    $run('app:check-environment',['--production'=>true,'--database'=>true]);
    $run('config:cache');$run('view:cache');$run('up');
    echo "Installation complete. Verify HTTPS, email delivery, CAPTCHA, and the learning flow on the live domain.\n";
} catch(Throwable $error){fwrite(STDERR,'Deployment stopped: '.$error->getMessage().PHP_EOL);exit(1);}
