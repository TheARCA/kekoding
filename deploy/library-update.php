<?php
// CLI only; keep this entire directory outside public_html.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$patch = str_replace('\\', '/', realpath(__DIR__));
$home = dirname($patch);
$backend = $home.'/kekoding/backend';
$command = $argv[1] ?? 'inspect';
if ($home !== '/home/keka9787' || basename($patch) !== 'library-update') {
    fwrite(STDERR, "Extract to /home/keka9787/library-update, outside public_html.\n"); exit(1);
}
if (!in_array($command, ['inspect', 'apply', 'rollback'], true)) {
    fwrite(STDERR, "Usage: php library-update/apply.php inspect|apply|rollback [backup-path]\n"); exit(1);
}
$lock = fopen($home.'/.kekoding-update.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another update is running.\n"); exit(1);
}
$down = $backend.'/storage/framework/down';
$backup = null;
$mutated = false;
$limits = [
    'AI_REQUESTS_PER_USER_PER_MINUTE' => 2,
    'AI_REQUESTS_PER_PROJECT_PER_MINUTE' => 8,
    'AI_REQUESTS_PER_USER_PER_DAY' => 20,
    'AI_REQUESTS_PER_PROJECT_PER_DAY' => 100,
    'AI_REQUEST_COOLDOWN_SECONDS' => 15,
    'AI_MAX_CONCURRENT_REQUESTS' => 2,
];
function atomicWrite(string $target, string $bytes, int $mode = 0644): void {
    $temporary = $target.'.library-update-tmp';
    if (file_exists($temporary) || is_link($temporary)) throw new RuntimeException('Temporary update file already exists: '.$target);
    if (file_put_contents($temporary, $bytes, LOCK_EX) === false) throw new RuntimeException('Cannot stage: '.$target);
    chmod($temporary, $mode);
    if (!rename($temporary, $target)) throw new RuntimeException('Cannot replace: '.$target);
    if (function_exists('opcache_invalidate')) opcache_invalidate($target, true);
}
function targetPath(string $relative): string {
    global $home;
    if (str_contains($relative, '..') || str_contains($relative, '\\') ||
        !preg_match('~\A(?:public_html/(?:index\.html|favicon\.svg|assets/[A-Za-z0-9_.-]+|(?:fonts|images)/[A-Za-z0-9_./-]+)|kekoding/backend/(?:app|config|resources|routes|bootstrap)/[A-Za-z0-9_./-]+\.php)\z~', $relative) ||
        str_contains($relative, '/bootstrap/cache/')) throw new RuntimeException('Unexpected update path.');
    $target = $home.'/'.$relative;
    for ($parent = $target; $parent !== $home; $parent = dirname($parent)) {
        if (is_link($parent)) throw new RuntimeException('Symbolic link requires review: '.$relative);
    }
    return $target;
}
function bootKernel(): mixed {
    global $backend, $home;
    require_once $backend.'/vendor/autoload.php';
    $app = require $backend.'/bootstrap/app.php';
    $app->usePublicPath($home.'/public_html');
    return $app->make(Illuminate\Contracts\Console\Kernel::class);
}
function runCommand(mixed $kernel, string $command, array $arguments = []): void {
    $status = $kernel->call($command, $arguments);
    echo $kernel->output();
    if ($status !== 0) throw new RuntimeException($command.' failed.');
}
function restoreBackup(string $directory, bool $manual): void {
    global $home, $backend, $down;
    $resolved = realpath($directory);
    if ($resolved) $resolved = str_replace('\\', '/', $resolved);
    if (!$resolved || dirname($resolved) !== $home.'/.kekoding-backups' ||
        !preg_match('/\Alibrary-[0-9]{8}-[0-9]{6}-[a-f0-9]{6}\z/', basename($resolved)) || is_link($directory)) throw new RuntimeException('Invalid backup path.');
    $record = json_decode(file_get_contents($resolved.'/rollback.json'), true, 512, JSON_THROW_ON_ERROR);
    if (($record['release'] ?? '') !== 'library-20261213') throw new RuntimeException('Wrong backup release.');
    foreach ($record['files'] as $entry) {
        $target = targetPath($entry['path']);
        if ($entry['existed'] && (!is_file($resolved.'/files/'.$entry['path']) ||
            !hash_equals($entry['original_sha256'], hash_file('sha256', $resolved.'/files/'.$entry['path'])))) throw new RuntimeException('Backup checksum mismatch.');
        if ($manual && (!is_file($target) || !hash_equals($entry['applied_sha256'], hash_file('sha256', $target)))) throw new RuntimeException('Server changed after update; preserved: '.$entry['path']);
    }
    if (!hash_equals($record['env_original_sha256'], hash_file('sha256', $resolved.'/.env'))) throw new RuntimeException('Environment backup checksum mismatch.');
    if ($manual && !hash_equals($record['env_applied_sha256'], hash_file('sha256', $backend.'/.env'))) throw new RuntimeException('Environment changed after update; preserved.');
    if (is_file($down) && !(json_decode(file_get_contents($down), true)['kekoding_library_update'] ?? false)) throw new RuntimeException('Unrelated maintenance state; preserved.');
    atomicWrite($down, json_encode(['time'=>time(),'retry'=>60,'refresh'=>15,'kekoding_library_update'=>true], JSON_THROW_ON_ERROR));
    foreach (array_reverse($record['files']) as $entry) {
        $target = targetPath($entry['path']);
        if ($entry['existed']) atomicWrite($target, file_get_contents($resolved.'/files/'.$entry['path']));
        elseif (is_file($target) && !unlink($target)) throw new RuntimeException('Cannot remove newly added file.');
    }
    atomicWrite($backend.'/.env', file_get_contents($resolved.'/.env'), 0600);
    foreach (glob($backend.'/bootstrap/cache/*.php') as $cache) {
        if (is_link($cache)) throw new RuntimeException('Linked cache file; preserved.');
        if (!unlink($cache)) throw new RuntimeException('Cannot clear update cache.');
        if (function_exists('opcache_invalidate')) opcache_invalidate($cache, true);
    }
    foreach (glob($resolved.'/cache/*.php') as $cache) atomicWrite($backend.'/bootstrap/cache/'.basename($cache), file_get_contents($cache));
    if (!unlink($down)) throw new RuntimeException('Files restored; maintenance must be cleared manually.');
    echo "Previous source and private configuration restored. Database and user data were not changed.\n";
}
try {
    if ($command === 'rollback') {
        restoreBackup($argv[2] ?? '', true); exit(0);
    }
    if (PHP_VERSION_ID < 80200 || !is_file($backend.'/vendor/autoload.php') || !is_file($backend.'/.env') ||
        !is_file($home.'/public_html/index.php')) throw new RuntimeException('Existing PHP/Laravel installation missing.');
    if (is_file($down)) throw new RuntimeException('Site already in maintenance; preserved.');
    foreach ([$backend, $backend.'/.env', $backend.'/bootstrap/cache', $backend.'/storage/framework', $home.'/public_html'] as $directory) {
        if (is_link($directory) || !is_writable($directory)) throw new RuntimeException('Expected writable, unlinked application path.');
    }
    $manifest = json_decode(file_get_contents($patch.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    if (($manifest['version'] ?? 0) !== 1 || ($manifest['release'] ?? '') !== 'library-20261213' || empty($manifest['entries'])) throw new RuntimeException('Invalid manifest.');
    if (!hash_equals($manifest['composer_lock_sha256'], hash_file('sha256', $backend.'/composer.lock')) ||
        !is_file($backend.'/vendor/laravel/socialite/src/Two/GithubProvider.php')) throw new RuntimeException('Install the existing Google/GitHub dependency update first.');
    foreach (['app/Services/GithubSignIn.php','app/Services/GithubOAuthProvider.php','app/Http/Controllers/Api/GithubAuthController.php','database/migrations/2026_12_12_000053_add_github_identity_to_users.php'] as $prerequisite) {
        if (!is_file($backend.'/'.$prerequisite)) throw new RuntimeException('Install github-login/apply.php before this update. Missing prerequisite: '.$prerequisite);
    }
    $seen = [];
    foreach ($manifest['entries'] as $entry) {
        $relative = $entry['path']; $target = targetPath($relative);
        if (isset($seen[$relative])) throw new RuntimeException('Duplicate update entry.');
        $seen[$relative] = true;
        if (!is_file($patch.'/files/'.$relative) || !hash_equals($entry['sha256'], hash_file('sha256', $patch.'/files/'.$relative))) throw new RuntimeException('Package checksum mismatch: '.$relative);
        if (is_file($target)) {
            $bytes = file_get_contents($target);
            if ($relative === 'public_html/index.html') $bytes = preg_replace('~<!-- kekoding-google-comic-start -->.*?<!-- kekoding-google-comic-end -->\s*~s', '', $bytes);
            $actual = hash('sha256', $bytes);
            if ($actual !== $entry['sha256'] && !in_array($actual, $entry['previous'], true)) throw new RuntimeException('Server file changed; preserved: '.$relative.' ('.$actual.')');
        } elseif (!$entry['allow_absent']) throw new RuntimeException('Expected server file missing: '.$relative);
    }
    $cache = $backend.'/bootstrap/cache/config.php';
    if (!is_file($cache) || is_link($cache)) throw new RuntimeException('Expected production configuration cache missing; inspect server first.');
    $configuration = require $cache;
    if (($configuration['app']['env'] ?? '') !== 'production' || ($configuration['app']['debug'] ?? true) ||
        ($configuration['app']['url'] ?? '') !== 'https://kekoding.my.id' || ($configuration['challenge_runner']['enabled'] ?? true) ||
        !in_array($configuration['cache']['default'] ?? '', ['file','database','redis'], true)) throw new RuntimeException('Production environment/runner/cache configuration requires review.');
    if ($command === 'inspect') {
        $kernel = bootKernel();
        runCommand($kernel, 'app:check-environment', ['--production'=>true,'--database'=>true]);
        $kernel->bootstrap();
        $installed = Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->all();
        foreach (glob($backend.'/database/migrations/*.php') as $migration) {
            if (!in_array(pathinfo($migration, PATHINFO_FILENAME), $installed, true)) throw new RuntimeException('Pending migration exists; inspect before this source-only update.');
        }
        echo 'INSPECT PASSED: '.count($manifest['entries'])." verified files; no migration, seed, local .env, or dependency replacement.\n";
        echo "AI limits: 2/account/minute, 8/site/minute, 20/account/24h, 100/site/24h, 15s gap, 2 concurrent.\n";
        echo "Production JavaScript runner remains disabled.\n";
        exit(0);
    }
    $backupRoot = $home.'/.kekoding-backups';
    if (is_link($backupRoot)) throw new RuntimeException('Linked backup root; preserved.');
    $backup = $backupRoot.'/library-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    if (!mkdir($backup.'/files',0700,true) || !mkdir($backup.'/cache',0700)) throw new RuntimeException('Cannot create private backup.');
    chmod($backupRoot,0700); chmod($backup,0700);
    $env = file_get_contents($backend.'/.env'); $updatedEnv = $env;
    foreach ($limits as $key => $value) {
        $pattern = '/^'.preg_quote($key,'/').'=.*$/m'; $line = $key.'='.$value;
        $updatedEnv = preg_match($pattern,$updatedEnv) ? preg_replace_callback($pattern,fn()=>$line,$updatedEnv) : rtrim($updatedEnv)."\n".$line."\n";
    }
    atomicWrite($backup.'/.env',$env,0600);
    $record = ['release'=>'library-20261213','env_original_sha256'=>hash('sha256',$env),'env_applied_sha256'=>hash('sha256',$updatedEnv),'files'=>[]];
    foreach ($manifest['entries'] as $entry) {
        $target = targetPath($entry['path']); $existed = is_file($target);
        if ($existed) {
            $saved = $backup.'/files/'.$entry['path'];
            if (!is_dir(dirname($saved)) && !mkdir(dirname($saved),0700,true)) throw new RuntimeException('Cannot create backup directory.');
            if (!copy($target,$saved)) throw new RuntimeException('Cannot back up source.');
        }
        $record['files'][] = ['path'=>$entry['path'],'existed'=>$existed,'original_sha256'=>$existed?hash_file('sha256',$target):null,'applied_sha256'=>$entry['sha256']];
    }
    foreach (glob($backend.'/bootstrap/cache/*.php') as $existingCache) {
        if (is_link($existingCache) || !copy($existingCache,$backup.'/cache/'.basename($existingCache))) throw new RuntimeException('Cannot back up caches.');
    }
    atomicWrite($backup.'/rollback.json',json_encode($record,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),0600);
    $mutated = true;
    atomicWrite($down,json_encode(['time'=>time(),'retry'=>60,'refresh'=>15,'kekoding_library_update'=>true],JSON_THROW_ON_ERROR));
    foreach ($manifest['entries'] as $entry) {
        $target = targetPath($entry['path']);
        if (!is_dir(dirname($target)) && !mkdir(dirname($target),0755,true)) throw new RuntimeException('Cannot create target directory.');
        atomicWrite($target,file_get_contents($patch.'/files/'.$entry['path']));
    }
    atomicWrite($backend.'/.env',$updatedEnv,0600);
    foreach (glob($backend.'/bootstrap/cache/*.php') as $existingCache) {
        if (!unlink($existingCache)) throw new RuntimeException('Cannot clear old configuration.');
        if (function_exists('opcache_invalidate')) opcache_invalidate($existingCache,true);
    }
    $kernel = bootKernel();
    runCommand($kernel,'package:discover');
    runCommand($kernel,'app:check-environment',['--production'=>true,'--database'=>true]);
    runCommand($kernel,'config:cache');
    $verified = require $cache;
    foreach (['requests_per_user_per_minute'=>2,'requests_per_project_per_minute'=>8,'requests_per_user_per_day'=>20,'requests_per_project_per_day'=>100,'request_cooldown_seconds'=>15,'max_concurrent_requests'=>2] as $key=>$value) {
        if (($verified['gemini'][$key] ?? null) !== $value) throw new RuntimeException('AI configuration cache mismatch: '.$key);
    }
    if (($verified['challenge_runner']['enabled'] ?? true) !== false) throw new RuntimeException('Shared hosting runner must remain disabled.');
    runCommand($kernel,'view:cache');
    $kernel->bootstrap();
    $router = app('router');
    $route = $router->getRoutes()->match(Illuminate\Http\Request::create('/api/v1/me/ai-limits','GET'));
    if ($route->uri() !== 'api/v1/me/ai-limits' || !in_array('auth:sanctum',$route->gatherMiddleware(),true)) throw new RuntimeException('Protected AI limits route unavailable.');
    foreach ($manifest['entries'] as $entry) {
        if (!hash_equals($entry['sha256'],hash_file('sha256',targetPath($entry['path'])))) throw new RuntimeException('Installed checksum mismatch.');
    }
    runCommand($kernel,'up');
    $mutated = false;
    echo "UPDATE COMPLETE: library-20261213. Existing accounts, progress, media, OAuth, SMTP, CAPTCHA and database configuration preserved.\n";
    echo "Private backup: ".$backup."\n";
    echo "Retest live public pages and signed-in AI tools. Provider API calls have not been made by this installer.\n";
} catch (Throwable $error) {
    fwrite(STDERR,'Update stopped: '.$error->getMessage().PHP_EOL);
    if ($mutated && $backup) {
        try { restoreBackup($backup,false); }
        catch (Throwable $rollbackError) { fwrite(STDERR,'Automatic recovery stopped: '.$rollbackError->getMessage()."\nKeep site in maintenance and restore from ".$backup."\n"); }
    }
    exit(1);
} finally {
    flock($lock,LOCK_UN); fclose($lock);
}
