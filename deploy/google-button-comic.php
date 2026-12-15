<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$folder=realpath(__DIR__);$home=dirname($folder);
if($home!=='/home/keka9787'||basename($folder)!=='google-button-comic'){fwrite(STDERR,"Extract to /home/keka9787/google-button-comic first.\n");exit(1);}
try{
    $index=$home.'/public_html/index.html';
    if(!is_file($index)||is_link($index))throw new RuntimeException('Existing frontend is missing or uses a symbolic link.');
    $manifest=json_decode(file_get_contents($folder.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
    $css=file_get_contents($folder.'/google-button.css');
    if(!hash_equals($manifest['sha256']??'',hash('sha256',$css))||stripos($css,'</style')!==false)throw new RuntimeException('Style checksum is invalid.');
    $html=file_get_contents($index);
    if(substr_count($html,'</head>')!==1||!str_contains($html,'id="root"')||!str_contains($html,'/assets/index-'))throw new RuntimeException('Unexpected frontend shell; no changes made.');
    $start='<!-- kekoding-google-comic-start -->';$end='<!-- kekoding-google-comic-end -->';
    if(str_contains($html,$start)||str_contains($html,$end)){
        if(substr_count($html,$start)!==1||substr_count($html,$end)!==1)throw new RuntimeException('Review existing style markers.');
        $html=preg_replace('~'.preg_quote($start,'~').'.*?'.preg_quote($end,'~').'\s*~s','',$html,1);
    }
    $updated=str_replace('</head>',$start."\n<style id=\"kekoding-google-comic\">\n".$css."</style>\n".$end."\n</head>",$html);
    if($updated===file_get_contents($index)){echo "Comic Google button is already installed.\n";exit;}
    $backup=$home.'/.kekoding-backups/google-button-comic-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    if(!mkdir($backup,0700,true)||!copy($index,$backup.'/index.html'))throw new RuntimeException('Private backup failed.');
    if(file_put_contents($index.'.google-comic-tmp',$updated,LOCK_EX)===false||!rename($index.'.google-comic-tmp',$index))throw new RuntimeException('Cannot update frontend shell.');
    echo "Comic Google button installed. Refresh the login page with Ctrl+Shift+R.\n";
}catch(Throwable $error){fwrite(STDERR,'Update stopped: '.$error->getMessage().PHP_EOL);exit(1);}
