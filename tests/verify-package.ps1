param(
    [Parameter(Mandatory = $true, Position = 0)]
    [string]$ArchivePath
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$archive = (Resolve-Path -LiteralPath $ArchivePath).Path
$workRoot = Join-Path ([System.IO.Path]::GetTempPath()) ('language-prefix-seo-test-' + [guid]::NewGuid().ToString('N'))

try {
    New-Item -ItemType Directory -Path $workRoot | Out-Null
    Expand-Archive -LiteralPath $archive -DestinationPath $workRoot
    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $zip = [System.IO.Compression.ZipFile]::OpenRead($archive)

    try {
        if ($zip.Entries[0].FullName -ne 'install.xml') { throw 'install.xml must be the first ZIP entry.' }
        if (@($zip.Entries | Where-Object { $_.FullName.Contains('\') }).Count) { throw 'ZIP entry names must use forward slashes.' }
    }
    finally {
        $zip.Dispose()
    }

    $required = @(
        'install.xml',
        'upload/admin/controller/extension/module/language_prefix_seo.php',
        'upload/admin/view/template/extension/module/language_prefix_seo.twig',
        'upload/catalog/controller/startup/language_prefix_seo.php'
    )

    foreach ($relative in $required) {
        if (-not (Test-Path -LiteralPath (Join-Path $workRoot $relative))) { throw "Missing package file: $relative" }
    }

    [xml]$modification = Get-Content -LiteralPath (Join-Path $workRoot 'install.xml') -Raw
    if ($modification.modification.code -ne 'language-prefix-seo') { throw 'Unexpected installer code.' }

    $allText = (Get-ChildItem -Path $workRoot -Recurse -File | ForEach-Object { Get-Content -LiteralPath $_.FullName -Raw }) -join "`n"

    foreach ($requiredText in @('startup/language_url', 'startup/language_prefix_seo', 'module_language_prefix_seo_detected', "response->redirect")) {
        if (-not $allText.Contains($requiredText)) { throw "Required implementation marker is missing: $requiredText" }
    }

    foreach ($forbidden in @('shell_exec(', 'passthru(', 'base64_decode(', 'eval(', 'CURLOPT_SSL_VERIFYPEER, false')) {
        if ($allText.Contains($forbidden)) { throw "Forbidden construct found: $forbidden" }
    }

    Write-Host 'Package verification passed.'
}
finally {
    if (Test-Path -LiteralPath $workRoot) {
        Remove-Item -LiteralPath $workRoot -Recurse -Force
    }
}
