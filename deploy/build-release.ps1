param([string]$Php = 'C:\xampp\php\php.exe', [string]$HostingHome = '')
$ErrorActionPreference = 'Stop'
$releaseRoot = Split-Path -Parent $PSScriptRoot
$releaseParent = Join-Path $releaseRoot 'transfer/releases'
$releaseId = 'kekoding-' + (Get-Date -Format 'yyyyMMdd-HHmmss')
$releasePath = Join-Path $releaseParent $releaseId
$releaseOriginalApi = $env:VITE_API_BASE_URL
$releaseOriginalHome = $env:KEKODING_DEPLOY_HOME
$env:VITE_API_BASE_URL = '/api/v1'
$env:KEKODING_DEPLOY_HOME = $HostingHome
$composerPhpArgs = @()
if ((& $Php -r 'echo extension_loaded("zip") ? "yes" : "no";') -ne 'yes') {
    $zipExtension = Join-Path (Split-Path -Parent $Php) 'ext/php_zip.dll'
    if (Test-Path -LiteralPath $zipExtension) { $composerPhpArgs = @('-d', ('extension=' + $zipExtension)) }
}
if (-not $releasePath.StartsWith([IO.Path]::GetFullPath($releaseParent) + [IO.Path]::DirectorySeparatorChar)) { throw 'Invalid release destination' }
Push-Location $releaseRoot
try {
    & npm.cmd run build --prefix frontend
    if ($LASTEXITCODE -ne 0) { throw 'Frontend build failed' }
    & node deploy/stage-release.cjs $releasePath
    if ($LASTEXITCODE -ne 0) { throw 'Release staging failed' }
    $stagedBackend = Join-Path $releasePath 'kekoding/backend'
    & $Php @composerPhpArgs .phase1-setup/composer.phar install --working-dir=$stagedBackend --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts
    if ($LASTEXITCODE -ne 0) { throw 'Production dependency install failed' }
    & $Php (Join-Path $stagedBackend 'artisan') package:discover --ansi
    if ($LASTEXITCODE -ne 0) { throw 'Package discovery failed' }
    & $Php (Join-Path $stagedBackend 'artisan') down --retry=60 --refresh=15
    if ($LASTEXITCODE -ne 0) { throw 'Initial maintenance mode failed' }
    & $Php backend/artisan app:content-snapshot (Join-Path $releasePath 'private-data/content.json')
    if ($LASTEXITCODE -ne 0) { throw 'Content snapshot failed' }
    $manifest = Get-ChildItem -LiteralPath $releasePath -File -Recurse -Force | ForEach-Object {
        [PSCustomObject]@{ path = $_.FullName.Substring($releasePath.Length + 1).Replace('\','/'); bytes = $_.Length; sha256 = (Get-FileHash -LiteralPath $_.FullName -Algorithm SHA256).Hash.ToLowerInvariant() }
    }
    $manifest | ConvertTo-Json -Depth 3 | Set-Content -LiteralPath (Join-Path $releasePath 'manifest.json') -Encoding utf8
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $archivePath = $releasePath + '.zip'
    [IO.Compression.ZipFile]::CreateFromDirectory($releasePath, $archivePath, [IO.Compression.CompressionLevel]::Optimal, $false)
    Write-Output ('Upload package: ' + $archivePath)
    Write-Output 'Local source, secrets, accounts, and progress were preserved. No hosting changes were made.'
} finally {
    $env:VITE_API_BASE_URL = $releaseOriginalApi
    $env:KEKODING_DEPLOY_HOME = $releaseOriginalHome
    Pop-Location
}
