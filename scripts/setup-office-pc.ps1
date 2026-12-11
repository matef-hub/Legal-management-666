# تجهيز التطبيق على جهاز ويندوز في المكتب (يحتاج PHP و Composer في PATH، مثلاً من Laragon)
# التشغيل من PowerShell:  powershell -ExecutionPolicy Bypass -File scripts\setup-office-pc.ps1
param([int]$Port = 8000)

$ErrorActionPreference = "Stop"
$AppDir = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
Set-Location $AppDir

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host "PHP مش موجود في PATH. ثبّت Laragon أو ضيف مسار php.exe." -ForegroundColor Red
    exit 1
}

if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    Write-Host "Composer مش موجود في PATH." -ForegroundColor Red
    exit 1
}

Write-Host "== تثبيت حزم PHP =="
composer install --no-dev --optimize-autoloader

if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate --force

if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null }
php artisan migrate --force

Write-Host "== تحسين الأداء =="
php artisan config:cache
php artisan route:cache
php artisan view:cache

Write-Host "== فتح البورت في الفايروول =="
netsh advfirewall firewall add rule name="Legal $Port" dir=in action=allow protocol=TCP localport=$Port | Out-Null

$ip = (Get-NetIPAddress -AddressFamily IPv4 |
    Where-Object { $_.IPAddress -notlike "127.*" -and $_.IPAddress -notlike "169.254.*" } |
    Select-Object -First 1).IPAddress

Write-Host ""
Write-Host "تم التجهيز." -ForegroundColor Green
Write-Host "1) أنشئ مدير:  php artisan office:user admin@office.local --name=\"المدير\" --role=admin"
Write-Host "2) شغّل:       php artisan serve --host=0.0.0.0 --port=$Port"
Write-Host "3) من الشبكة:  http://$ip`:$Port"
Write-Host "4) نسخة احتياطية يومية: Task Scheduler يشغّل scripts\backup.sh (Git Bash) أو انسخ database و storage\app"
