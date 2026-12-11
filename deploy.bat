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
ssh -p 65002 u664715641@46.202.186.86 "cd domains/internal.hvmdigital.id/public_html && git fetch origin && git reset --hard origin/master && composer install --no-dev --optimize-autoloader --no-interaction && php artisan migrate --force && php artisan optimize"
if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Deploy ke Hostinger gagal. Cek password/SSH key.
    pause
    exit /b 1
)

echo.
echo  SELESAI - Laravel 13 berhasil di-deploy ke internal.hvmdigital.id
echo.
pause
