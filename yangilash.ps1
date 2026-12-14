# Serverda: yangi fayllar ochilgandan keyin admin parolini o'rnatadi.
# Faqat shu loyiha papkasini o'zgartiradi. IIS sozlamasi faqat o'qiladi (PHP 8.3+ ni topish uchun).
#   powershell -ExecutionPolicy Bypass -File .\yangilash.ps1 -Parol 'PAROL'
param(
    [Parameter(Mandatory = $true)][string]$Parol,
    [string]$Php = ''
)
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
function Stop-Update([string]$t) { Write-Host "XATO: $t" -ForegroundColor Red; exit 1 }
function Test-Php([string]$exe) {
    if (-not (Test-Path -LiteralPath $exe)) { return $false }
    try { $v = & $exe -r 'echo PHP_VERSION_ID;' 2>$null } catch { return $false }
    return ("$v" -match '^\d+$' -and [int]"$v" -ge 80300)
}

if ($root.StartsWith('\\')) { Stop-Update 'Tarmoq yo''lidan emas, serverning o''zida (masalan D:\SITES\rks) ishga tushiring.' }
if ($Parol.Length -lt 8) { Stop-Update 'Parol kamida 8 belgi bo''lsin.' }
if (-not (Test-Path "$root\database\database.sqlite")) { Stop-Update "$root\database\database.sqlite topilmadi." }

if ($Php) {
    if (-not (Test-Php $Php)) { Stop-Update "$Php topilmadi yoki 8.3 dan eski." }
} else {
    $list = @()
    try {
        Import-Module WebAdministration
        $list += Get-WebConfiguration -PSPath 'MACHINE/WEBROOT/APPHOST' -Filter 'system.webServer/fastCgi/application' |
            ForEach-Object { Join-Path (Split-Path ([Environment]::ExpandEnvironmentVariables($_.fullPath))) 'php.exe' }
    } catch { Write-Warning "IIS sozlamasi o'qilmadi: $($_.Exception.Message)" }
    $list += Get-Command php -All -ErrorAction SilentlyContinue | ForEach-Object { $_.Source }
    $Php = $list | Select-Object -Unique | Where-Object { Test-Php $_ } | Select-Object -First 1
    if (-not $Php) { Stop-Update 'PHP 8.3+ topilmadi. Yo''lini ko''rsating: -Php C:\...\php.exe' }
}
Write-Host "PHP: $Php"

$bak = "$root\database\database.sqlite.bak-$(Get-Date -Format yyyyMMdd-HHmmss)"
Copy-Item "$root\database\database.sqlite" $bak
Write-Host "Baza nusxasi: $bak"

# Eski manzillar keshi va bekor qilingan ro'yxatdan o'tish formasi
foreach ($f in 'bootstrap\cache\routes-v7.php', 'app\Http\Controllers\RoyxatController.php', 'resources\views\royxat.blade.php', 'storage\app\private\royxat-kodi.txt') {
    if (Test-Path "$root\$f") { Remove-Item "$root\$f" }
}

Push-Location $root
$env:RKS_YANGI_PAROL = $Parol
try {
    & $Php artisan rks:foydalanuvchi admin --no-interaction --no-ansi
    if ($LASTEXITCODE -ne 0) { Stop-Update 'Admin paroli o''rnatilmadi (yuqoridagi xatoga qarang).' }
} finally {
    Remove-Item Env:\RKS_YANGI_PAROL
    Pop-Location
}
Write-Host 'Tayyor. Saytga login "admin" bilan kiring.' -ForegroundColor Green
