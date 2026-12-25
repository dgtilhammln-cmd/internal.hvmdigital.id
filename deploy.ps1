# deploy.ps1 — HVM Digital Laravel 13 Deploy Script
# Jalankan: .\deploy.ps1

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $scriptDir

Write-Host ""
Write-Host "  =============================================" -ForegroundColor Cyan
Write-Host "     HVM Digital | Laravel 13 Deploy Script"     -ForegroundColor Cyan
Write-Host "  =============================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "[1/4] Menambahkan perubahan ke Git..." -ForegroundColor Yellow
git add -A

$commitMsg = Read-Host "Masukkan pesan commit (kosongkan = 'update laravel 13')"
if ([string]::IsNullOrWhiteSpace($commitMsg)) { $commitMsg = "update laravel 13" }

Write-Host "[2/4] Commit: $commitMsg" -ForegroundColor Yellow
git commit -m $commitMsg

Write-Host "[3/4] Push ke GitHub (master)..." -ForegroundColor Yellow
git push -u origin master
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Push ke GitHub gagal. Jika baru pertama kali replace repo lama, jalankan: git push -u origin master --force" -ForegroundColor Red
    Read-Host "Tekan Enter untuk keluar"
    exit 1
}

Write-Host "[4/4] Deploy & Optimize di Hostinger via SSH..." -ForegroundColor Yellow
$remoteCmd = 'cd domains/internal.hvmdigital.id/public_html && git fetch origin && git reset --hard origin/master && PHP_BIN=$(command -v php83 || command -v php84 || ls /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php 2>/dev/null | head -n1 || command -v php) && COMP_BIN=$(command -v composer) && $PHP_BIN $COMP_BIN install --no-dev --optimize-autoloader --no-interaction && $PHP_BIN artisan config:clear && $PHP_BIN artisan migrate --force && $PHP_BIN artisan optimize'
ssh -p 65002 u664715641@46.202.186.86 $remoteCmd
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Deploy ke Hostinger gagal. Cek output error di atas (pastikan PHP >= 8.3 aktif di hPanel)." -ForegroundColor Red
    Read-Host "Tekan Enter untuk keluar"
    exit 1
}

Write-Host ""
Write-Host "  SELESAI - Laravel 13 berhasil di-deploy ke internal.hvmdigital.id" -ForegroundColor Green
Write-Host ""
Read-Host "Tekan Enter untuk keluar"
