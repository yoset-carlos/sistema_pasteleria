[CmdletBinding()]
param(
    [string]$OutputDirectory = (Join-Path (Split-Path -Parent $PSScriptRoot) 'releases')
)

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$releaseStamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$releaseName = "sistemap-release-$releaseStamp"
$outputPath = [System.IO.Path]::GetFullPath($OutputDirectory)
$stagePath = Join-Path $outputPath $releaseName
$archivePath = Join-Path $outputPath "$releaseName.zip"

if (Test-Path -LiteralPath $stagePath) {
    throw "El directorio de preparación ya existe: $stagePath"
}
New-Item -ItemType Directory -Path $stagePath -Force | Out-Null

# Solo el código necesario para ejecutar la aplicación. Las migraciones se
# ejecutan manualmente desde el origen controlado, nunca desde el ZIP publicado.
$includedPaths = @('app', 'public', 'assets', '.htaccess')
$blockedRelativePaths = @(
    'app\config\secrets.local.php',
    'app\config\.totp.key'
)
$blockedExtensions = @('.bak', '.db', '.env', '.key', '.log', '.pem', '.pfx', '.p12', '.sql', '.sqlite', '.zip')
$blockedNames = @('app.zip', 'debug_actualizar.txt', 'error_log')
$excluded = [System.Collections.Generic.List[string]]::new()

foreach ($included in $includedPaths) {
    $sourcePath = Join-Path $projectRoot $included
    if (-not (Test-Path -LiteralPath $sourcePath)) { continue }

    if ((Get-Item -LiteralPath $sourcePath).PSIsContainer) {
        $files = Get-ChildItem -LiteralPath $sourcePath -Recurse -Force -File
    } else {
        $files = @(Get-Item -LiteralPath $sourcePath)
    }

    foreach ($file in $files) {
        $relativePath = $file.FullName.Substring($projectRoot.Length).TrimStart('\', '/') -replace '/', '\'
        $relativeLower = $relativePath.ToLowerInvariant()
        $isBlocked = $blockedRelativePaths -contains $relativeLower
        $isBlocked = $isBlocked -or $relativeLower.StartsWith('app\runtime\')
        $isBlocked = $isBlocked -or $blockedNames -contains $file.Name.ToLowerInvariant()
        $isBlocked = $isBlocked -or $file.Name.ToLowerInvariant().StartsWith('.env')
        $isBlocked = $isBlocked -or $blockedExtensions -contains $file.Extension.ToLowerInvariant()
        if ($isBlocked) {
            $excluded.Add($relativePath)
            continue
        }

        $destinationPath = Join-Path $stagePath $relativePath
        $destinationDirectory = Split-Path -Parent $destinationPath
        New-Item -ItemType Directory -Path $destinationDirectory -Force | Out-Null
        Copy-Item -LiteralPath $file.FullName -Destination $destinationPath -Force
    }
}

$manifestPath = Join-Path $stagePath 'release-manifest.sha256'
$manifestLines = Get-ChildItem -LiteralPath $stagePath -Recurse -File |
    Where-Object { $_.FullName -ne $manifestPath } |
    Sort-Object FullName |
    ForEach-Object {
        $relative = $_.FullName.Substring($stagePath.Length).TrimStart('\', '/') -replace '\\', '/'
        "{0}  {1}" -f (Get-FileHash -LiteralPath $_.FullName -Algorithm SHA256).Hash, $relative
    }
[System.IO.File]::WriteAllLines($manifestPath, $manifestLines)

Compress-Archive -Path (Join-Path $stagePath '*') -DestinationPath $archivePath -CompressionLevel Optimal

Write-Output "Paquete: $archivePath"
Write-Output "Carpeta para inspección: $stagePath"
Write-Output "Archivos excluidos: $($excluded.Count)"
