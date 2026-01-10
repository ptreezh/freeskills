@echo off
setlocal enabledelayedexpansion

echo ========================================
echo FreeAgentSkills - Quick Start
echo ========================================
echo.

REM Check for PHP
where php >nul 2>&1
if %errorlevel% == 0 (
    echo [✓] PHP found at:
    where php
    php --version
    echo.
    echo Starting PHP server on port 8090...
    echo.
    cd /d "%~dp0"
    php -S localhost:8090 -t public public/router.php
) else (
    echo [✗] PHP not found in PATH
    echo.
    echo To start the server, choose one option:
    echo.
    echo [1] Install PHP:
    echo     Download from: https://windows.php.net/download/
    echo     Extract and add to PATH
    echo.
    echo [2] Use Docker:
    echo     Make sure Docker Desktop is running
    echo     Run: docker-compose up -d
    echo.
    echo [3] Use PHP built-in server (if PHP is installed but not in PATH):
    echo     Update PATH to include PHP directory
    echo     Or use full path: C:\path\to\php\php.exe
    echo.
    echo Current PATH:
    echo %PATH%
    echo.
)

pause
