param(
    [ValidateSet('Siapkan','Admin','Buka','Uji')]
    [string] $Aksi = 'Buka',
    [ValidateRange(1024,65535)]
    [int] $Port = 8711
)
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
if ($Port -in 8438,8439) { throw 'Gunakan port lain.' }
$env:WANARA_RUANG = 'lokal'
$env:WANARA_PORT = [string]$Port
$env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'demo/ini'
switch ($Aksi) {
    Siapkan { php demo/siapkan.php }
    Admin { php artisan wanara:admin }
    Buka {
        if (-not (Test-Path -LiteralPath 'storage/beta/lokal/siap')) { throw 'Jalankan Siapkan dahulu.' }
        Write-Host "Simulasi di http://127.0.0.1:$Port | hentikan dengan Ctrl+C"
        php -S "127.0.0.1:$Port" -t public demo/router.php 2>$null
    }
    Uji { node tests/demo.mjs }
}
exit $LASTEXITCODE
