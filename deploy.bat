@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo.
echo  =============================================
echo     HVM Digital ^| Laravel 13 Deploy Script
echo  =============================================
echo.

echo [1/4] Menambahkan perubahan ke Git...
git add -A

set /p "commitMsg=Masukkan pesan commit (kosongkan = update laravel 13): "
if "%commitMsg%"=="" set "commitMsg=update laravel 13"

echo.
echo [2/4] Commit: %commitMsg%
git commit -m "%commitMsg%"

echo.
echo [3/4] Push ke GitHub (master)...
git push -u origin master
if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Push ke GitHub gagal. Jika baru pertama kali replace repo lama, jalankan: git push -u origin master --force
    pause
    exit /b 1
)

echo.
echo [4/4] Deploy ^& Optimize di Hostinger via SSH...
ssh -p 65002 u664715641@46.202.186.86 "cd domains/internal.hvmdigital.id/public_html && git fetch origin && git reset --hard origin/master && PHP_BIN=$(command -v php83 || command -v php84 || ls /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php 2>/dev/null | head -n1 || command -v php) && COMP_BIN=$(command -v composer) && $PHP_BIN $COMP_BIN install --no-dev --optimize-autoloader --no-interaction && $PHP_BIN artisan migrate --force && $PHP_BIN artisan optimize"
if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Deploy ke Hostinger gagal. Cek output error di atas (pastikan PHP ^>= 8.3 aktif di hPanel).
    pause
    exit /b 1
)

echo.
echo  SELESAI - Laravel 13 berhasil di-deploy ke internal.hvmdigital.id
echo.
pause
