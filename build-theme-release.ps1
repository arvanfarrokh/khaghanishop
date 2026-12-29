$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem

$root = $PSScriptRoot
$version = [regex]::Match((Get-Content -Raw -LiteralPath (Join-Path $root 'style.css')), '(?m)^Version:\s*([0-9]+\.[0-9]+\.[0-9]+)\s*$').Groups[1].Value
if (!$version) { throw 'No theme version found in style.css.' }
$output = Join-Path $root "khaghani-shop-$version.zip"

$files = @(Get-ChildItem -LiteralPath $root -File | Where-Object {
    $_.Extension -eq '.php' -or $_.Name -in 'style.css', 'screenshot.png', 'LICENSE-SETUP.md', 'BLOG-IMPLEMENTATION.md'
})
foreach ($directory in 'assets', 'inc', 'template-parts', 'templates', 'woocommerce') {
    $files += Get-ChildItem -LiteralPath (Join-Path $root $directory) -File -Recurse | Where-Object {
        $_.Extension -in '.php', '.css', '.js', '.png', '.ttf', '.woff2', '.txt' -and
            $_.Name -notmatch 'private|license-owner|test-license|license-tool'
    }
}

$archive = [IO.Compression.ZipFile]::Open($output, 'Create')
try {
    foreach ($file in $files) {
        $entry = $file.FullName.Substring($root.Length + 1).Replace('\', '/')
        [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $file.FullName, "khaghani-shop/$entry") | Out-Null
    }
    $marker = $archive.CreateEntry('khaghani-shop/inc/production-release')
    $writer = New-Object IO.StreamWriter($marker.Open())
    try { $writer.WriteLine('production') } finally { $writer.Dispose() }
} finally { $archive.Dispose() }
Write-Output $output
