<?php
// CLI-only update; extract to /home/keka9787/performance-update.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$patch = realpath(__DIR__);
$home = dirname($patch);
if ($home !== '/home/keka9787' || basename($patch) !== 'performance-update') {
    fwrite(STDERR, "Extract this update to /home/keka9787/performance-update first.\n"); exit(1);
}
$backend = $home.'/kekoding/backend';
$down = $backend.'/storage/framework/down';
try {
    if (!is_file($backend.'/vendor/autoload.php') || !is_file($home.'/public_html/index.php')) throw new RuntimeException('Existing installation missing.');
    $entries = json_decode(file_get_contents($patch.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($entries) || !$entries) throw new RuntimeException('Empty update manifest.');
    foreach ($entries as $entry) {
        $path = $entry['path'];
        if (str_contains($path, '..') || str_contains($path, '\\') || !preg_match('~^(?:public_html/(?:assets/[A-Za-z0-9_.-]+|index\.html)|kekoding/backend/app/Http/Controllers/SpaController\.php)$~', $path)) throw new RuntimeException('Unexpected update path.');
        if (!hash_equals($entry['sha256'], hash_file('sha256', $patch.'/files/'.$path))) throw new RuntimeException('Update checksum mismatch.');
        $target = $home.'/'.$path;
        if (is_link($target)) throw new RuntimeException('Review symbolic link before updating.');
        if (is_file($target)) {
            $contents = file_get_contents($target);
            if ($path === 'public_html/index.html') $contents = preg_replace('~<!-- kekoding-google-comic-start -->.*?<!-- kekoding-google-comic-end -->\s*~s', '', $contents);
            $current = hash('sha256', $contents);
            if ($current !== $entry['sha256'] && !in_array($current, $entry['previous'], true)) throw new RuntimeException('Server file changed; preserved: '.$path);
        } elseif ($entry['previous'] !== []) throw new RuntimeException('Expected server file missing: '.$path);
    }
    $htaccess = $home.'/public_html/.htaccess';
    if (!is_file($htaccess) || is_link($htaccess)) throw new RuntimeException('Existing .htaccess missing or linked.');
    $headers = <<<'APACHE'
# BEGIN Kekoding performance cache
<IfModule mod_headers.c>
    <FilesMatch "-[A-Za-z0-9_-]{8,}\.(?:js|css)$">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </FilesMatch>
</IfModule>
# END Kekoding performance cache
APACHE;
    $existing = file_get_contents($htaccess);
    $updatedHeaders = preg_replace('~\n?# BEGIN Kekoding performance cache\R.*?# END Kekoding performance cache\R?~s', '', $existing);
    $updatedHeaders = rtrim($updatedHeaders)."\n\n".$headers."\n";
    if (is_file($down) && !(json_decode(file_get_contents($down), true)['kekoding_performance_update'] ?? false)) throw new RuntimeException('Site is already in maintenance; review before continuing.');
    $backup = $home.'/.kekoding-backups/performance-'.gmdate('Ymd-His');
    if (!mkdir($backup, 0700, true) || !copy($htaccess, $backup.'/.htaccess')) throw new RuntimeException('Private backup failed.');
    $atomicWrite = function (string $target, string $contents): void {
        $temporary = $target.'.performance-update-tmp';
        if (file_put_contents($temporary, $contents, LOCK_EX) === false || !rename($temporary, $target)) throw new RuntimeException('Cannot replace '.$target);
    };
    $atomicWrite($down, json_encode(['time' => time(), 'retry' => 60, 'refresh' => 15, 'kekoding_performance_update' => true], JSON_THROW_ON_ERROR));
    foreach ($entries as $entry) {
        $path = $entry['path']; $target = $home.'/'.$path;
        if (is_file($target) && hash_file('sha256', $target) === $entry['sha256']) continue;
        if (is_file($target)) {
            if (!is_dir(dirname($backup.'/'.$path))) mkdir(dirname($backup.'/'.$path), 0700, true);
            if (!copy($target, $backup.'/'.$path)) throw new RuntimeException('File backup failed.');
        }
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0755, true);
        $atomicWrite($target, file_get_contents($patch.'/files/'.$path));
        if (function_exists('opcache_invalidate')) opcache_invalidate($target, true);
    }
    // Append only our cache block; keep cPanel's PHP handler and existing rules.
    $atomicWrite($htaccess, $updatedHeaders);
    require $backend.'/vendor/autoload.php';
    $app = require $backend.'/bootstrap/app.php'; $app->usePublicPath($home.'/public_html');
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    foreach (['app:check-environment' => ['--production' => true, '--database' => true], 'up' => []] as $command => $arguments) {
        $status = $kernel->call($command, $arguments); echo $kernel->output();
        if ($status !== 0) throw new RuntimeException($command.' failed; site remains in maintenance.');
    }
    echo "Performance update complete. No database migration or private configuration changes. Retest PageSpeed on the live domain.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Update stopped: '.$error->getMessage().PHP_EOL); exit(1);
}
