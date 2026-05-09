@echo off
title Web Builder - Start
cd /d "%~dp0"

echo.
echo  ============================
echo   Web Builder
echo  ============================
echo.

docker info >nul 2>&1
if errorlevel 1 (
    echo  [ERROR] Docker Desktop is not running.
    echo  Start Docker Desktop, then run this file again.
    echo.
    pause
    exit /b 1
)

if not exist ".env" (
    echo  Creating .env from .env.example
    copy ".env.example" ".env" >nul
)

if not exist "config\db.php" (
    echo  Creating config\db.php from config\db.example.php
    copy "config\db.example.php" "config\db.php" >nul
)

echo  Installing PHP dependencies...
docker compose run --rm composer install --no-interaction --prefer-dist
if errorlevel 1 (
    echo.
    echo  [ERROR] Composer install failed. See above for details.
    pause
    exit /b 1
)

echo.
echo  Starting Docker services...
docker compose up -d
if errorlevel 1 (
    echo.
    echo  [ERROR] docker compose failed. See above for details.
    pause
    exit /b 1
)
echo.

echo  Waiting for VvvebCMS to be ready...
set /a attempts=0
:wait_loop
set /a attempts+=1
if %attempts% gtr 30 (
    echo  [ERROR] VvvebCMS did not start in 60 seconds.
    echo  Try: docker compose logs php
    pause
    exit /b 1
)
timeout /t 2 /nobreak >nul
curl -sf http://127.0.0.1:8080/ >nul 2>&1
if errorlevel 1 goto wait_loop
echo         VvvebCMS ready  (~%attempts%x2 seconds)
echo.

echo  Clearing page cache...
for /r "%~dp0public\page-cache" %%f in (*.html) do del /q "%%f" 2>nul
echo.

echo  Opening site and admin...
start "" "http://127.0.0.1:8080/"
timeout /t 1 /nobreak >nul
start "" "http://127.0.0.1:8080/admin/"

echo.
echo  ============================
echo.
echo   Site:        http://127.0.0.1:8080/
echo   Admin:       http://127.0.0.1:8080/admin/
echo   Installer:   http://127.0.0.1:8080/install/
echo   phpMyAdmin:  http://127.0.0.1:8081/
echo.
echo  ============================
echo.
echo  Press any key to STOP all services and exit.
pause >nul

echo.
echo  Stopping Docker containers...
docker compose down

echo.
echo  All stopped.
timeout /t 2 /nobreak >nul
