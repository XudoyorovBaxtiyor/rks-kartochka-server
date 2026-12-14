# RKS kartochkalar: Windows IIS ga o'rnatish.
#
# PowerShell ni ADMINISTRATOR sifatida oching, loyiha papkasida:
#   powershell -ExecutionPolicy Bypass -File .\iis-ornatish.ps1 -PhpDir C:\php -Port 80
#
# Qayta ishga tushirish xavfsiz: mavjud .env, kalit, token va baza saqlanadi.
# -FaqatIlova : faqat ilovani tayyorlaydi (.env, baza, kesh), IIS ga tegmaydi.
param(
    [string]$PhpDir = 'C:\php',
    [string]$SiteName = 'rks-kartochka',
    [int]$Port = 80,
    [string]$Url = '',
    [switch]$FaqatIlova
)

$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$php = Join-Path $PhpDir 'php.exe'
$cgi = Join-Path $PhpDir 'php-cgi.exe'

function Write-Step([string]$t) { Write-Host "==> $t" -ForegroundColor Cyan }
function Stop-Setup([string]$t) { Write-Host "XATO: $t" -ForegroundColor Red; exit 1 }
function Invoke-Artisan {
    & $php artisan @args --no-ansi
    if ($LASTEXITCODE -ne 0) { Stop-Setup "php artisan $args bajarilmadi (kod $LASTEXITCODE)" }
}
function Get-EnvValue([string]$name) {
    $m = [regex]::Match([IO.File]::ReadAllText("$root\.env"), "(?m)^$name=([^\r\n]*)")
    if ($m.Success) { return $m.Groups[1].Value.Trim().Trim('"') }
    return ''
}

# ---------------------------------------------------------------- tekshiruv
Write-Step 'Tekshiruv'
if (-not (Test-Path $php)) { Stop-Setup "$php topilmadi. PHP 8.3+ ni o'rnating va -PhpDir ni ko'rsating." }
$ver = & $php -r 'echo PHP_VERSION_ID;'
if ($LASTEXITCODE -ne 0 -or -not $ver) { Stop-Setup "PHP ishga tushmadi. Visual C++ Redistributable (x64) o'rnatilganini tekshiring." }
if ([int]$ver -lt 80300) { Stop-Setup "PHP 8.3 yoki yangiroq kerak (hozir: $ver)." }
$mods = & $php -m
$need = 'pdo_sqlite', 'mbstring', 'openssl', 'fileinfo', 'curl', 'tokenizer', 'ctype', 'dom'
$miss = $need | Where-Object { $mods -notcontains $_ }
if ($miss) { Stop-Setup "PHP kengaytmalari yoqilmagan: $($miss -join ', '). $PhpDir\php.ini da yoqing." }
if (-not (Test-Path "$root\vendor\autoload.php")) { Stop-Setup 'vendor papkasi yo''q. Arxivni to''liq oching.' }

if (-not $FaqatIlova) {
    $me = [Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    if (-not $me.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) { Stop-Setup 'PowerShell ni administrator sifatida oching.' }
    if (-not (Test-Path $cgi)) { Stop-Setup "$cgi topilmadi." }
    if (-not (Get-Module -ListAvailable WebAdministration)) { Stop-Setup "IIS yoki uning 'Management Scripts and Tools' qismi o'rnatilmagan." }
    Import-Module WebAdministration
    if (-not (Get-WebGlobalModule -Name FastCgiModule)) { Stop-Setup "IIS da CGI qismi o'rnatilmagan (Web Server > Application Development > CGI)." }
    if (-not (Get-WebGlobalModule -Name RewriteModule)) { Stop-Setup "URL Rewrite moduli yo'q: https://www.iis.net/downloads/microsoft/url-rewrite" }

    # Port boshqa saytda band bo'lsa to'xtaymiz, begona saytga tegmaymiz
    foreach ($s in Get-ChildItem IIS:\Sites) {
        if ($s.Name -eq $SiteName) { continue }
        foreach ($b in $s.Bindings.Collection) {
            if ($b.protocol -eq 'http' -and $b.bindingInformation -match ":${Port}:$") {
                Stop-Setup "$Port-port '$($s.Name)' saytida band. Boshqa port bering, masalan: -Port 8000"
            }
        }
    }
    $busy = Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue | Where-Object { $_.OwningProcess -ne 4 }
    if ($busy) { Stop-Setup "$Port-portni boshqa dastur band qilgan (PID $($busy[0].OwningProcess)). -Port bilan boshqasini bering." }
}

if (-not $Url) {
    $ip = Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -and $_.IPv4Address } |
        Select-Object -First 1 | ForEach-Object { @($_.IPv4Address)[0].IPAddress }
    if (-not $ip) { $ip = 'localhost' }
    $Url = "http://$ip"
    if ($Port -ne 80) { $Url += ":$Port" }
}

# ---------------------------------------------------------------- ilova
Write-Step 'Ilova sozlanmoqda (.env, baza)'
Push-Location $root
try {
    if (-not (Test-Path .env)) { Copy-Item .env.example .env }
    Invoke-Artisan config:clear

    $txt = [IO.File]::ReadAllText("$root\.env")
    $txt = [regex]::Replace($txt, '(?m)^APP_URL=[^\r\n]*', "APP_URL=$Url")
    [IO.File]::WriteAllText("$root\.env", $txt, (New-Object Text.UTF8Encoding $false))

    if (-not (Get-EnvValue 'APP_KEY')) { Invoke-Artisan key:generate --force }
    if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null }
    Invoke-Artisan migrate --force --seed
    if (-not (Get-EnvValue 'RKS_API_TOKEN')) { Invoke-Artisan rks:token }

    Invoke-Artisan config:cache
    Invoke-Artisan route:cache
    Invoke-Artisan view:cache
} finally { Pop-Location }

if ($FaqatIlova) { Write-Step "Ilova tayyor (IIS ga tegilmadi). APP_URL=$Url"; exit 0 }

# ---------------------------------------------------------------- IIS
Write-Step 'IIS sozlanmoqda'
$apphost = 'MACHINE/WEBROOT/APPHOST'

if (-not (Get-WebConfiguration -PSPath $apphost -Filter "system.webServer/fastCgi/application[@fullPath='$cgi' and @arguments='']")) {
    Add-WebConfigurationProperty -PSPath $apphost -Filter 'system.webServer/fastCgi' -Name '.' -Value @{ fullPath = $cgi }
}

if (-not (Test-Path "IIS:\AppPools\$SiteName")) { New-WebAppPool -Name $SiteName | Out-Null }
Set-ItemProperty "IIS:\AppPools\$SiteName" -Name managedRuntimeVersion -Value ''

if (-not (Get-ChildItem IIS:\Sites | Where-Object { $_.Name -eq $SiteName })) {
    New-Website -Name $SiteName -PhysicalPath "$root\public" -ApplicationPool $SiteName -Port $Port | Out-Null
} else {
    Set-ItemProperty "IIS:\Sites\$SiteName" -Name physicalPath -Value "$root\public"
    Set-ItemProperty "IIS:\Sites\$SiteName" -Name applicationPool -Value $SiteName
    if (-not (Get-WebBinding -Name $SiteName -Protocol http -Port $Port)) {
        New-WebBinding -Name $SiteName -Protocol http -Port $Port
    }
}

# handlers bo'limi web.config da qulflangan bo'ladi, shuning uchun applicationHost.config ga yoziladi
$h = "system.webServer/handlers/add[@name='PHP-RKS']"
if (Get-WebConfiguration -PSPath $apphost -Location $SiteName -Filter $h) {
    Set-WebConfigurationProperty -PSPath $apphost -Location $SiteName -Filter $h -Name scriptProcessor -Value $cgi
} else {
    Add-WebConfigurationProperty -PSPath $apphost -Location $SiteName -Filter 'system.webServer/handlers' -Name '.' -AtIndex 0 -Value @{
        name = 'PHP-RKS'; path = '*.php'; verb = '*'; modules = 'FastCgiModule'; scriptProcessor = $cgi; resourceType = 'Either'
    }
}
# Anonim so'rovlar ham sayt puli nomidan ishlasin: ruxsat faqat bitta hisobga beriladi
Set-WebConfigurationProperty -PSPath $apphost -Location $SiteName -Filter 'system.webServer/security/authentication/anonymousAuthentication' -Name userName -Value ''

Write-Step 'Papka ruxsatlari'
$acc = "IIS AppPool\$SiteName"
$grants = @(@($root, 'RX'), @($PhpDir, 'RX'), @("$root\storage", 'M'), @("$root\bootstrap\cache", 'M'), @("$root\database", 'M'))
foreach ($g in $grants) {
    & icacls.exe $g[0] /grant "${acc}:(OI)(CI)$($g[1])" /Q | Out-Null
    if ($LASTEXITCODE -ne 0) { Stop-Setup "Ruxsat berilmadi: $($g[0])" }
}

Write-Step 'Firewall'
try {
    $rule = "RKS kartochkalar (TCP $Port)"
    if (-not (Get-NetFirewallRule -DisplayName $rule -ErrorAction SilentlyContinue)) {
        New-NetFirewallRule -DisplayName $rule -Direction Inbound -Protocol TCP -LocalPort $Port -Action Allow -Profile Domain, Private | Out-Null
    }
} catch {
    Write-Warning "Windows Firewall qoidasi qo'shilmadi. Boshqa himoya dasturi bo'lsa, TCP $Port ni o'sha yerda oching."
}

Restart-WebAppPool -Name $SiteName
Start-Website -Name $SiteName

# ---------------------------------------------------------------- sinov
Write-Step 'Sinov'
Start-Sleep -Seconds 2
$bad = 0
# API tokensiz 401 qaytarishi kerak
$checks = @(@('/up', 200), @('/', 200), @('/login', 200), @('/api/v1/jadval', 401))
foreach ($c in $checks) {
    try { $code = [int](Invoke-WebRequest "http://localhost:$Port$($c[0])" -UseBasicParsing -TimeoutSec 60).StatusCode }
    catch { $code = 0; if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode } }
    if ($code -eq $c[1]) { Write-Host "  OK   $($c[0]) -> $code" -ForegroundColor Green }
    else { $bad++; Write-Host "  XATO $($c[0]) -> $code (kutilgan $($c[1]))" -ForegroundColor Red }
}
if ($bad) { Stop-Setup "Sayt to'liq ishlamadi. Jurnal: $root\storage\logs" }

Write-Host ''
Write-Host "Tayyor: $Url" -ForegroundColor Green
Write-Host 'Endi admin foydalanuvchisini yarating:'
Write-Host "  cd `"$root`""
Write-Host "  & `"$php`" artisan rks:foydalanuvchi admin --ism=`"Familiya Ism`""
Write-Host 'Kamera uchun token: .env dagi RKS_API_TOKEN'
